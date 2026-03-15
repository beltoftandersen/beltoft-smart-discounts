<?php
/**
 * Rules list + create/edit form tab.
 *
 * @package BeltoftSmartDiscounts
 */

namespace BeltoftSmartDiscounts\Admin;

defined( 'ABSPATH' ) || exit;

use BeltoftSmartDiscounts\Rule\Repository;
use BeltoftSmartDiscounts\Discount\Engine;

class RulesTab {

	/**
	 * Validation error to show on the rule form.
	 *
	 * @var string
	 */
	private static $form_error = '';

	/**
	 * Sanitized form values to reuse when validation fails.
	 *
	 * @var array|null
	 */
	private static $form_values = null;

	/**
	 * Render the rules tab.
	 */
	public static function render() {
		self::handle_actions();

		$action = isset( $_GET['action'] ) ? sanitize_text_field( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( 'new' === $action || 'edit' === $action ) {
			self::render_form();
		} else {
			self::render_list();
		}
	}

	/**
	 * Handle POST submissions and delete action.
	 */
	private static function handle_actions() {
		/* ── Delete single rule ────────────────────────── */
		if ( isset( $_GET['action'], $_GET['rule_id'] ) && 'delete' === $_GET['action'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$rule_id = absint( $_GET['rule_id'] );
			if ( ! wp_verify_nonce( isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '', 'bsdisc_delete_rule_' . $rule_id ) ) {
				wp_die( esc_html__( 'Security check failed.', 'beltoft-smart-discounts' ) );
				}
				Repository::delete( $rule_id );
				do_action( 'bsdisc_after_delete_rule', $rule_id );
				Engine::flush_cache();
			$redirect_args = array_merge(
				array(
					'page'    => AdminPage::PAGE_SLUG,
					'tab'     => 'rules',
					'deleted' => '1',
				),
				self::current_list_state_args()
			);
			wp_safe_redirect( add_query_arg( $redirect_args, admin_url( 'admin.php' ) ) );
			exit;
		}

		/* ── Bulk delete ───────────────────────────────── */
		$bulk_action = '';
		if ( isset( $_POST['action'] ) && '-1' !== $_POST['action'] ) {
			$bulk_action = sanitize_text_field( wp_unslash( $_POST['action'] ) );
		} elseif ( isset( $_POST['action2'] ) && '-1' !== $_POST['action2'] ) {
			$bulk_action = sanitize_text_field( wp_unslash( $_POST['action2'] ) );
		}

		if ( 'delete' === $bulk_action && ! empty( $_POST['rule_ids'] ) ) {
			if ( ! wp_verify_nonce( isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '', 'bulk-rules' ) ) {
				wp_die( esc_html__( 'Security check failed.', 'beltoft-smart-discounts' ) );
			}
				$ids = array_map( 'absint', (array) $_POST['rule_ids'] );
				foreach ( $ids as $id ) {
					Repository::delete( $id );
					do_action( 'bsdisc_after_delete_rule', $id );
				}
			Engine::flush_cache();
			$redirect_args = array_merge(
				array(
					'page'    => AdminPage::PAGE_SLUG,
					'tab'     => 'rules',
					'deleted' => count( $ids ),
				),
				self::current_list_state_args()
			);
			wp_safe_redirect( add_query_arg( $redirect_args, admin_url( 'admin.php' ) ) );
			exit;
		}

		/* ── Save rule (create or update) ──────────────── */
		if ( isset( $_POST['bsdisc_save_rule'] ) ) {
			if ( ! wp_verify_nonce( isset( $_POST['bsdisc_rule_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['bsdisc_rule_nonce'] ) ) : '', 'bsdisc_save_rule' ) ) {
				wp_die( esc_html__( 'Security check failed.', 'beltoft-smart-discounts' ) );
			}

			$data = self::sanitize_rule_post();
			$error = self::validate_rule_data( $data );

			if ( '' !== $error ) {
				self::$form_error  = $error;
				self::$form_values = $data;
				return;
			}

			$rule_id = isset( $_POST['rule_id'] ) ? absint( $_POST['rule_id'] ) : 0;

				if ( $rule_id > 0 ) {
					Repository::update( $rule_id, $data );
				} else {
					$rule_id = Repository::insert( $data );
				}

				do_action( 'bsdisc_after_save_rule', $rule_id, $data );

				Engine::flush_cache();

			wp_safe_redirect(
				add_query_arg(
					array(
						'page'    => AdminPage::PAGE_SLUG,
						'tab'     => 'rules',
						'action'  => 'edit',
						'rule_id' => $rule_id,
						'saved'   => '1',
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}
	}

	/**
	 * Render the rules list.
	 */
	private static function render_list() {
		$new_url = add_query_arg(
			array(
				'page'   => AdminPage::PAGE_SLUG,
				'tab'    => 'rules',
				'action' => 'new',
			),
			admin_url( 'admin.php' )
		);

		if ( isset( $_GET['deleted'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>';
			esc_html_e( 'Rule(s) deleted.', 'beltoft-smart-discounts' );
			echo '</p></div>';
		}

		echo '<p><a href="' . esc_url( $new_url ) . '" class="page-title-action">';
		esc_html_e( 'Add New Rule', 'beltoft-smart-discounts' );
		echo '</a></p>';

		$table = new RulesListTable();
		$table->prepare_items();
		echo '<form method="post">';
		echo '<input type="hidden" name="page" value="' . esc_attr( AdminPage::PAGE_SLUG ) . '" />';
		echo '<input type="hidden" name="tab" value="rules" />';
		foreach ( self::current_list_state_args() as $key => $value ) {
			if ( 's' === $key ) {
				continue;
			}
			echo '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" />';
		}
		$table->search_box( __( 'Search Rules', 'beltoft-smart-discounts' ), 'bsdisc-rule-search' );
		$table->display();
		echo '</form>';
	}

	/**
	 * Preserve list state for redirects and POST submissions.
	 *
	 * @return array
	 */
	private static function current_list_state_args() {
		$state   = array();
		$allowed = array( 'orderby', 'order', 'paged', 'status', 's' );

		foreach ( $allowed as $key ) {
			if ( ! isset( $_REQUEST[ $key ] ) || '' === $_REQUEST[ $key ] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				continue;
			}

			$value = sanitize_text_field( wp_unslash( $_REQUEST[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

			if ( 'paged' === $key ) {
				$value = (string) max( 1, absint( $value ) );
			}

			if ( '' !== $value ) {
				$state[ $key ] = $value;
			}
		}

		return $state;
	}

	/**
	 * Render the create/edit form.
	 */
	private static function render_form() {
		$rule_id = isset( $_GET['rule_id'] ) ? absint( $_GET['rule_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$rule    = $rule_id ? Repository::get_rule( $rule_id ) : null;

		if ( isset( $_GET['saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>';
			esc_html_e( 'Rule saved.', 'beltoft-smart-discounts' );
			echo '</p></div>';
		}

		if ( '' !== self::$form_error ) {
			echo '<div class="notice notice-error"><p>' . esc_html( self::$form_error ) . '</p></div>';
		}

		$defaults = array(
			'title'                => '',
			'type'                 => 'percentage',
			'discount_value'       => '',
			'applies_to'           => 'all_products',
			'product_ids'          => array(),
			'category_ids'         => array(),
			'exclude_product_ids'  => array(),
			'bulk_tiers'           => array(),
			'cart_tiers'           => array(),
			'min_quantity'         => 0,
			'max_quantity'         => 0,
			'priority'             => 10,
			'stacking'             => 'stackable',
			'usage_limit'          => 0,
			'usage_limit_per_user' => 0,
			'schedule_start'       => '',
			'schedule_end'         => '',
			'status'               => 'active',
		);
		$rule = $rule ? wp_parse_args( $rule, $defaults ) : $defaults;

		if ( is_array( self::$form_values ) ) {
			$rule = wp_parse_args( self::$form_values, $rule );
		}

		if ( 'storewide' === $rule['type'] ) {
			$rule['type']       = 'percentage';
			$rule['applies_to'] = 'all_products';
		}
		if ( 'category' === $rule['type'] ) {
			$rule['type']       = 'percentage';
			$rule['applies_to'] = 'specific_categories';
		}

		$types = array(
			'percentage'    => __( 'Percentage Discount', 'beltoft-smart-discounts' ),
			'fixed'         => __( 'Fixed Amount Discount', 'beltoft-smart-discounts' ),
			'bulk_quantity' => __( 'Bulk / Quantity Tiers', 'beltoft-smart-discounts' ),
			'cart_total'    => __( 'Cart Total Discount', 'beltoft-smart-discounts' ),
		);

		/**
		 * Filter available rule types — Pro can add BOGO, Bundle, etc.
		 *
		 * @param array $types Type slug => label.
		 */
		$types = apply_filters( 'bsdisc_rule_types', $types );

		$back_url = add_query_arg(
			array(
				'page' => AdminPage::PAGE_SLUG,
				'tab'  => 'rules',
			),
			admin_url( 'admin.php' )
		);

		?>
		<p><a href="<?php echo esc_url( $back_url ); ?>">&laquo; <?php esc_html_e( 'Back to Rules', 'beltoft-smart-discounts' ); ?></a></p>

		<h2><?php echo $rule_id ? esc_html__( 'Edit Rule', 'beltoft-smart-discounts' ) : esc_html__( 'Add New Rule', 'beltoft-smart-discounts' ); ?></h2>

		<form method="post" id="bsdisc-rule-form" class="bsdisc-rule-form">
			<?php wp_nonce_field( 'bsdisc_save_rule', 'bsdisc_rule_nonce' ); ?>
			<input type="hidden" name="bsdisc_save_rule" value="1" />
			<?php if ( $rule_id ) : ?>
				<input type="hidden" name="rule_id" value="<?php echo esc_attr( $rule_id ); ?>" />
			<?php endif; ?>

			<input type="hidden" name="bulk_tiers" id="bsdisc-bulk-tiers-json" value="<?php echo esc_attr( wp_json_encode( $rule['bulk_tiers'] ) ); ?>" />
			<input type="hidden" name="cart_tiers" id="bsdisc-cart-tiers-json" value="<?php echo esc_attr( wp_json_encode( $rule['cart_tiers'] ) ); ?>" />

			<table class="form-table">
				<!-- Title -->
				<tr class="bsdisc-field-row bsdisc-field-always bsdisc-visible">
					<th><label for="bsdisc-rule-title"><?php esc_html_e( 'Title', 'beltoft-smart-discounts' ); ?></label></th>
					<td><input type="text" id="bsdisc-rule-title" name="title" value="<?php echo esc_attr( $rule['title'] ); ?>" class="regular-text" required /></td>
				</tr>

				<!-- Type -->
				<tr class="bsdisc-field-row bsdisc-field-always bsdisc-visible">
					<th><label for="bsdisc-rule-type"><?php esc_html_e( 'Discount Type', 'beltoft-smart-discounts' ); ?></label></th>
					<td>
						<select id="bsdisc-rule-type" name="type">
							<?php foreach ( $types as $val => $label ) : ?>
								<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $rule['type'], $val ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>

				<!-- Discount Value -->
					<tr class="bsdisc-field-row bsdisc-field-discount-value">
						<th><label for="bsdisc-discount-value"><?php esc_html_e( 'Discount Value', 'beltoft-smart-discounts' ); ?></label></th>
						<td>
							<input type="number" id="bsdisc-discount-value" name="discount_value" value="<?php echo esc_attr( $rule['discount_value'] ); ?>" step="0.01" min="0" class="small-text" />
							<p class="description"><?php esc_html_e( 'Percentage (%) or fixed amount ($) depending on type.', 'beltoft-smart-discounts' ); ?></p>
						</td>
					</tr>

					<!-- Quantity Range -->
					<tr class="bsdisc-field-row bsdisc-field-quantity-range">
						<th><label><?php esc_html_e( 'Quantity Range', 'beltoft-smart-discounts' ); ?></label></th>
						<td class="bsdisc-field-inline-group">
							<label><?php esc_html_e( 'Min Qty:', 'beltoft-smart-discounts' ); ?>
								<input type="number" name="min_quantity" value="<?php echo esc_attr( $rule['min_quantity'] ); ?>" min="0" step="1" class="small-text" />
							</label>
							<label><?php esc_html_e( 'Max Qty:', 'beltoft-smart-discounts' ); ?>
								<input type="number" name="max_quantity" value="<?php echo esc_attr( $rule['max_quantity'] ); ?>" min="0" step="1" class="small-text" />
							</label>
							<p class="description"><?php esc_html_e( 'Used by quantity-based rules. 0 for max means no upper limit.', 'beltoft-smart-discounts' ); ?></p>
						</td>
					</tr>

					<!-- Applies To -->
					<tr class="bsdisc-field-row bsdisc-field-applies-to">
					<th><label for="bsdisc-applies-to"><?php esc_html_e( 'Applies To', 'beltoft-smart-discounts' ); ?></label></th>
					<td>
						<?php
						$applies_to_options = apply_filters(
							'bsdisc_applies_to_options',
							array(
								'all_products'        => __( 'All Products', 'beltoft-smart-discounts' ),
								'specific_products'   => __( 'Specific Products', 'beltoft-smart-discounts' ),
								'specific_categories' => __( 'Specific Categories', 'beltoft-smart-discounts' ),
							)
						);
						?>
						<select id="bsdisc-applies-to" name="applies_to">
							<?php foreach ( $applies_to_options as $val => $label ) : ?>
								<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $rule['applies_to'], $val ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>

				<!-- Product Picker -->
				<tr class="bsdisc-field-row bsdisc-field-product-ids">
					<th><label><?php esc_html_e( 'Products', 'beltoft-smart-discounts' ); ?></label></th>
					<td>
						<select class="wc-product-search" name="product_ids[]" multiple="multiple" data-placeholder="<?php esc_attr_e( 'Search for products&hellip;', 'beltoft-smart-discounts' ); ?>" data-action="woocommerce_json_search_products_and_variations" style="width:400px;">
							<?php
							foreach ( $rule['product_ids'] as $pid ) {
								$product = wc_get_product( $pid );
								if ( $product ) {
									echo '<option value="' . esc_attr( $pid ) . '" selected="selected">' . esc_html( wp_strip_all_tags( $product->get_formatted_name() ) ) . '</option>';
								}
							}
							?>
						</select>
					</td>
				</tr>

				<!-- Category Picker -->
				<tr class="bsdisc-field-row bsdisc-field-category-ids">
					<th><label><?php esc_html_e( 'Categories', 'beltoft-smart-discounts' ); ?></label></th>
					<td>
						<select name="category_ids[]" multiple="multiple" style="width:400px;">
							<?php
							$categories = get_terms(
								array(
									'taxonomy'   => 'product_cat',
									'hide_empty' => false,
								)
							);
							if ( is_array( $categories ) ) {
								$rule_cat_ids = array_map( 'intval', $rule['category_ids'] );
								foreach ( $categories as $cat ) {
									printf(
										'<option value="%d"%s>%s</option>',
										(int) $cat->term_id,
										selected( in_array( $cat->term_id, $rule_cat_ids, true ), true, false ),
										esc_html( $cat->name )
									);
								}
							}
							?>
						</select>
					</td>
				</tr>

				<!-- Exclude Products -->
				<tr class="bsdisc-field-row bsdisc-field-exclude-products">
					<th><label><?php esc_html_e( 'Exclude Products', 'beltoft-smart-discounts' ); ?></label></th>
					<td>
						<select class="wc-product-search" name="exclude_product_ids[]" multiple="multiple" data-placeholder="<?php esc_attr_e( 'Search for products&hellip;', 'beltoft-smart-discounts' ); ?>" data-action="woocommerce_json_search_products_and_variations" style="width:400px;">
							<?php
							foreach ( $rule['exclude_product_ids'] as $pid ) {
								$product = wc_get_product( $pid );
								if ( $product ) {
									echo '<option value="' . esc_attr( $pid ) . '" selected="selected">' . esc_html( wp_strip_all_tags( $product->get_formatted_name() ) ) . '</option>';
								}
							}
							?>
						</select>
					</td>
				</tr>

				<!-- Bulk Tiers -->
				<tr class="bsdisc-field-row bsdisc-field-bulk-tiers">
					<th><?php esc_html_e( 'Quantity Tiers', 'beltoft-smart-discounts' ); ?></th>
					<td>
						<table class="bsdisc-tiers-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Min Qty', 'beltoft-smart-discounts' ); ?></th>
									<th><?php esc_html_e( 'Max Qty', 'beltoft-smart-discounts' ); ?></th>
									<th><?php esc_html_e( 'Type', 'beltoft-smart-discounts' ); ?></th>
									<th><?php esc_html_e( 'Value', 'beltoft-smart-discounts' ); ?></th>
									<th></th>
								</tr>
							</thead>
							<tbody id="bsdisc-bulk-tiers-body">
								<?php
								if ( ! empty( $rule['bulk_tiers'] ) ) {
									foreach ( $rule['bulk_tiers'] as $tier ) {
										?>
										<tr>
											<td><input type="number" name="bulk_min[]" min="0" step="1" value="<?php echo esc_attr( $tier['min'] ?? '' ); ?>" /></td>
											<td><input type="number" name="bulk_max[]" min="0" step="1" value="<?php echo esc_attr( $tier['max'] ?? '' ); ?>" /></td>
											<td>
												<select name="bulk_type[]">
													<option value="percentage" <?php selected( $tier['type'] ?? '', 'percentage' ); ?>>%</option>
													<option value="fixed" <?php selected( $tier['type'] ?? '', 'fixed' ); ?>>$</option>
												</select>
											</td>
											<td><input type="number" name="bulk_value[]" min="0" step="0.01" value="<?php echo esc_attr( $tier['value'] ?? '' ); ?>" /></td>
											<td><a href="#" class="bsdisc-remove-tier">&times;</a></td>
										</tr>
										<?php
									}
								}
								?>
							</tbody>
						</table>
						<button type="button" class="button bsdisc-add-bulk-tier bsdisc-add-tier"><?php esc_html_e( 'Add Tier', 'beltoft-smart-discounts' ); ?></button>
					</td>
				</tr>

				<!-- Cart Tiers -->
				<tr class="bsdisc-field-row bsdisc-field-cart-tiers">
					<th><?php esc_html_e( 'Cart Total Tiers', 'beltoft-smart-discounts' ); ?></th>
					<td>
						<table class="bsdisc-tiers-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Min Total ($)', 'beltoft-smart-discounts' ); ?></th>
									<th><?php esc_html_e( 'Max Total ($)', 'beltoft-smart-discounts' ); ?></th>
									<th><?php esc_html_e( 'Discount ($)', 'beltoft-smart-discounts' ); ?></th>
									<th></th>
								</tr>
							</thead>
							<tbody id="bsdisc-cart-tiers-body">
								<?php
								if ( ! empty( $rule['cart_tiers'] ) ) {
									foreach ( $rule['cart_tiers'] as $tier ) {
										?>
										<tr>
											<td><input type="number" name="cart_min[]" min="0" step="0.01" value="<?php echo esc_attr( $tier['min'] ?? '' ); ?>" /></td>
											<td><input type="number" name="cart_max[]" min="0" step="0.01" value="<?php echo esc_attr( $tier['max'] ?? '' ); ?>" /></td>
											<td><input type="number" name="cart_value[]" min="0" step="0.01" value="<?php echo esc_attr( $tier['value'] ?? '' ); ?>" /></td>
											<td><a href="#" class="bsdisc-remove-tier">&times;</a></td>
										</tr>
										<?php
									}
								}
								?>
							</tbody>
						</table>
						<button type="button" class="button bsdisc-add-cart-tier bsdisc-add-tier"><?php esc_html_e( 'Add Tier', 'beltoft-smart-discounts' ); ?></button>
					</td>
				</tr>

				<!-- Schedule -->
				<tr class="bsdisc-field-row bsdisc-field-always bsdisc-visible">
						<th><label><?php esc_html_e( 'Schedule', 'beltoft-smart-discounts' ); ?></label></th>
						<td class="bsdisc-field-inline-group">
								<label><?php esc_html_e( 'Start:', 'beltoft-smart-discounts' ); ?>
									<input type="datetime-local" name="schedule_start" value="<?php echo esc_attr( self::to_datetime_local_value( $rule['schedule_start'] ) ); ?>" />
								</label>
								<label><?php esc_html_e( 'End:', 'beltoft-smart-discounts' ); ?>
									<input type="datetime-local" name="schedule_end" value="<?php echo esc_attr( self::to_datetime_local_value( $rule['schedule_end'] ) ); ?>" />
								</label>
						<p class="description"><?php esc_html_e( 'Leave empty for no time restriction.', 'beltoft-smart-discounts' ); ?></p>
					</td>
				</tr>

				<!-- Usage Limits -->
				<tr class="bsdisc-field-row bsdisc-field-always bsdisc-visible">
					<th><label><?php esc_html_e( 'Usage Limits', 'beltoft-smart-discounts' ); ?></label></th>
					<td class="bsdisc-field-inline-group">
						<label><?php esc_html_e( 'Total limit:', 'beltoft-smart-discounts' ); ?>
							<input type="number" name="usage_limit" value="<?php echo esc_attr( $rule['usage_limit'] ); ?>" min="0" step="1" class="small-text" />
						</label>
						<label><?php esc_html_e( 'Per customer:', 'beltoft-smart-discounts' ); ?>
							<input type="number" name="usage_limit_per_user" value="<?php echo esc_attr( $rule['usage_limit_per_user'] ); ?>" min="0" step="1" class="small-text" />
						</label>
						<p class="description"><?php esc_html_e( '0 = unlimited.', 'beltoft-smart-discounts' ); ?></p>
						<p class="description"><?php esc_html_e( 'Per customer is tracked by account ID for logged-in customers, and by billing email for guests.', 'beltoft-smart-discounts' ); ?></p>
					</td>
				</tr>

				<!-- Priority -->
				<tr class="bsdisc-field-row bsdisc-field-always bsdisc-visible">
					<th><label for="bsdisc-priority"><?php esc_html_e( 'Priority', 'beltoft-smart-discounts' ); ?></label></th>
					<td>
						<input type="number" id="bsdisc-priority" name="priority" value="<?php echo esc_attr( $rule['priority'] ); ?>" min="1" step="1" class="small-text" />
						<p class="description"><?php esc_html_e( 'Lower number = higher priority.', 'beltoft-smart-discounts' ); ?></p>
					</td>
				</tr>

				<!-- Stacking -->
				<tr class="bsdisc-field-row bsdisc-field-always bsdisc-visible">
					<th><label for="bsdisc-stacking"><?php esc_html_e( 'Stacking', 'beltoft-smart-discounts' ); ?></label></th>
					<td>
						<select id="bsdisc-stacking" name="stacking">
							<option value="stackable" <?php selected( $rule['stacking'], 'stackable' ); ?>><?php esc_html_e( 'Stackable', 'beltoft-smart-discounts' ); ?></option>
							<option value="exclusive" <?php selected( $rule['stacking'], 'exclusive' ); ?>><?php esc_html_e( 'Exclusive (not combined)', 'beltoft-smart-discounts' ); ?></option>
						</select>
					</td>
				</tr>

				<!-- Status -->
				<tr class="bsdisc-field-row bsdisc-field-always bsdisc-visible">
					<th><label for="bsdisc-status"><?php esc_html_e( 'Status', 'beltoft-smart-discounts' ); ?></label></th>
					<td>
						<select id="bsdisc-status" name="status">
							<option value="active" <?php selected( $rule['status'], 'active' ); ?>><?php esc_html_e( 'Active', 'beltoft-smart-discounts' ); ?></option>
							<option value="inactive" <?php selected( $rule['status'], 'inactive' ); ?>><?php esc_html_e( 'Inactive', 'beltoft-smart-discounts' ); ?></option>
						</select>
					</td>
				</tr>
				</table>

				<?php do_action( 'bsdisc_rule_form_fields', $rule, $rule_id ); ?>

				<?php submit_button( $rule_id ? __( 'Update Rule', 'beltoft-smart-discounts' ) : __( 'Create Rule', 'beltoft-smart-discounts' ) ); ?>
			</form>
		<?php
		}

	/**
	 * Convert stored schedule datetime to a datetime-local input value.
	 *
	 * Avoids timezone drift by treating stored values as site-local datetimes.
	 *
	 * @param mixed $value Stored datetime value.
	 * @return string
	 */
	private static function to_datetime_local_value( $value ) {
		if ( empty( $value ) ) {
			return '';
		}

		$raw = trim( (string) $value );
		$raw = str_replace( ' ', 'T', $raw );

		if ( preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/', $raw ) ) {
			return substr( $raw, 0, 16 );
		}

		$timezone = wp_timezone();
		$dt       = date_create_immutable( (string) $value, $timezone );

		if ( false === $dt ) {
			return '';
		}

		return $dt->setTimezone( $timezone )->format( 'Y-m-d\TH:i' );
	}

	/**
	 * Sanitize POST data for a rule.
	 *
	 * @return array
	 */
	private static function sanitize_rule_post() {
		/* Nonce is already verified in handle_actions() before this method is called. */
		$type = isset( $_POST['type'] ) ? sanitize_text_field( wp_unslash( $_POST['type'] ) ) : 'percentage'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$type = 'storewide' === $type ? 'percentage' : $type;

		$applies_to = isset( $_POST['applies_to'] ) ? sanitize_text_field( wp_unslash( $_POST['applies_to'] ) ) : 'all_products'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( 'category' === $type ) {
			$applies_to = 'specific_categories';
		}

		$allowed_applies_to = apply_filters( 'bsdisc_allowed_applies_to', array( 'all_products', 'specific_products', 'specific_categories' ) );
		if ( ! in_array( $applies_to, $allowed_applies_to, true ) ) {
			$applies_to = 'all_products';
		}

		$discount_value_raw = isset( $_POST['discount_value'] ) ? sanitize_text_field( wp_unslash( $_POST['discount_value'] ) ) : '0'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$discount_value     = (float) $discount_value_raw;
		$product_ids_raw    = isset( $_POST['product_ids'] ) ? array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['product_ids'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$category_ids_raw   = isset( $_POST['category_ids'] ) ? array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['category_ids'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$exclude_ids_raw    = isset( $_POST['exclude_product_ids'] ) ? array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['exclude_product_ids'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$data = array(
			'title'                => isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in handle_actions
			'type'                 => $type,
			'discount_value'       => max( 0, $discount_value ),
			'applies_to'           => $applies_to,
			'priority'             => max( 1, isset( $_POST['priority'] ) ? absint( $_POST['priority'] ) : 10 ), // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'stacking'             => isset( $_POST['stacking'] ) && 'exclusive' === sanitize_text_field( wp_unslash( $_POST['stacking'] ) ) ? 'exclusive' : 'stackable', // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'status'               => isset( $_POST['status'] ) && 'inactive' === sanitize_text_field( wp_unslash( $_POST['status'] ) ) ? 'inactive' : 'active', // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'usage_limit'          => isset( $_POST['usage_limit'] ) ? absint( $_POST['usage_limit'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'usage_limit_per_user' => isset( $_POST['usage_limit_per_user'] ) ? absint( $_POST['usage_limit_per_user'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'min_quantity'         => isset( $_POST['min_quantity'] ) ? absint( $_POST['min_quantity'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'max_quantity'         => isset( $_POST['max_quantity'] ) ? absint( $_POST['max_quantity'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'product_ids'          => self::sanitize_id_list( $product_ids_raw ),
			'category_ids'         => self::sanitize_id_list( $category_ids_raw ),
			'exclude_product_ids'  => self::sanitize_id_list( $exclude_ids_raw ),
			'bulk_tiers'           => self::sanitize_bulk_tiers(),
			'cart_tiers'           => self::sanitize_cart_tiers(),
		);

		foreach ( array( 'schedule_start', 'schedule_end' ) as $schedule_key ) {
			$raw = isset( $_POST[ $schedule_key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $schedule_key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$data[ $schedule_key ] = '' !== $raw ? $raw : null;
		}

		return $data;
	}

	/**
	 * Validate sanitized rule data before save.
	 *
	 * @param array $data Sanitized rule data.
	 * @return string
	 */
	private static function validate_rule_data( $data ) {
		if ( 'specific_categories' === ( $data['applies_to'] ?? '' ) && empty( $data['category_ids'] ) ) {
			return __( 'Rules targeting specific categories require at least one selected category.', 'beltoft-smart-discounts' );
		}

		if ( 'bundle' === $data['type'] && empty( $data['product_ids'] ) ) {
			return __( 'Bundle rules require at least one selected product.', 'beltoft-smart-discounts' );
		}

		if ( in_array( $data['type'], array( 'bogo', 'cart_count' ), true ) && (int) $data['min_quantity'] < 1 ) {
			return __( 'BOGO and Cart Item Count rules require a minimum quantity of at least 1.', 'beltoft-smart-discounts' );
		}

		if ( 'role' === $data['type'] ) {
			$required_role = isset( $_POST['bsdisc_pro_user_role'] ) ? sanitize_key( wp_unslash( $_POST['bsdisc_pro_user_role'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( '' === $required_role ) {
				return __( 'User Role Discount rules require a selected role.', 'beltoft-smart-discounts' );
			}
		}

		return '';
	}

	/**
	 * Sanitize an ID list from form input.
	 *
	 * @param array $ids Raw IDs.
	 * @return array
	 */
	private static function sanitize_id_list( $ids ) {
		$ids = array_map( 'absint', $ids );
		$ids = array_filter(
			$ids,
			function ( $id ) {
				return $id > 0;
			}
		);
		return array_values( array_unique( $ids ) );
	}

	/**
	 * Sanitize posted bulk tiers JSON.
	 *
	 * @return array
	 */
	private static function sanitize_bulk_tiers() {
		if ( empty( $_POST['bulk_tiers'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return array();
		}

		$raw     = sanitize_text_field( wp_unslash( $_POST['bulk_tiers'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$decoded = json_decode( $raw, true );
		if ( ! is_array( $decoded ) ) {
			return array();
		}

		$tiers = array();
		foreach ( $decoded as $tier ) {
			if ( ! is_array( $tier ) ) {
				continue;
			}

			$min = max( 0, isset( $tier['min'] ) ? (int) $tier['min'] : 0 );
			$max = max( 0, isset( $tier['max'] ) ? (int) $tier['max'] : 0 );

			if ( $max > 0 && $max < $min ) {
				$max = $min;
			}

			$type = isset( $tier['type'] ) ? sanitize_key( (string) $tier['type'] ) : 'percentage';
			if ( ! in_array( $type, array( 'percentage', 'fixed' ), true ) ) {
				$type = 'percentage';
			}

			$value = max( 0, isset( $tier['value'] ) ? (float) $tier['value'] : 0 );

			$tiers[] = array(
				'min'   => $min,
				'max'   => $max,
				'type'  => $type,
				'value' => $value,
			);
		}

		return $tiers;
	}

	/**
	 * Sanitize posted cart tiers JSON.
	 *
	 * @return array
	 */
	private static function sanitize_cart_tiers() {
		if ( empty( $_POST['cart_tiers'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return array();
		}

		$raw     = sanitize_text_field( wp_unslash( $_POST['cart_tiers'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$decoded = json_decode( $raw, true );
		if ( ! is_array( $decoded ) ) {
			return array();
		}

		$tiers = array();
		foreach ( $decoded as $tier ) {
			if ( ! is_array( $tier ) ) {
				continue;
			}

			$min   = max( 0, isset( $tier['min'] ) ? (float) $tier['min'] : 0 );
			$max   = max( 0, isset( $tier['max'] ) ? (float) $tier['max'] : 0 );
			$value = max( 0, isset( $tier['value'] ) ? (float) $tier['value'] : 0 );

			if ( $max > 0 && $max < $min ) {
				$max = $min;
			}

			$tiers[] = array(
				'min'   => $min,
				'max'   => $max,
				'value' => $value,
			);
		}

		return $tiers;
	}
}
