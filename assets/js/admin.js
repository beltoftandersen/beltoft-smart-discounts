/**
 * Beltoft Smart Discounts — Admin scripts.
 *
 * @package SmartDiscounts
 */

/* global jQuery */
(function ($) {
	'use strict';

	/**
	 * Show/hide form fields based on rule type selection.
	 */
	function toggleTypeFields() {
		var type = $( '#bsdisc-rule-type' ).val();

		/* Hide all conditional rows first */
		$( '.bsdisc-field-row' ).removeClass( 'bsdisc-visible' );

		/* Always visible: title, type, status, priority, stacking, schedule, usage */
		$( '.bsdisc-field-always' ).addClass( 'bsdisc-visible' );

		switch ( type ) {
			case 'percentage':
			case 'fixed':
				$( '.bsdisc-field-discount-value, .bsdisc-field-applies-to' ).addClass( 'bsdisc-visible' );
				break;

			case 'bulk_quantity':
				$( '.bsdisc-field-bulk-tiers, .bsdisc-field-applies-to' ).addClass( 'bsdisc-visible' );
				break;

			case 'cart_total':
				$( '.bsdisc-field-cart-tiers' ).addClass( 'bsdisc-visible' );
				break;

			case 'bogo':
				$( '.bsdisc-field-discount-value, .bsdisc-field-applies-to, .bsdisc-field-quantity-range' ).addClass( 'bsdisc-visible' );
				break;

			case 'bundle':
				$( '#bsdisc-applies-to' ).val( 'specific_products' );
				$( '.bsdisc-field-discount-value, .bsdisc-field-applies-to' ).addClass( 'bsdisc-visible' );
				break;

			case 'role':
				$( '.bsdisc-field-discount-value, .bsdisc-field-applies-to, .bsdisc-field-pro-role-condition' ).addClass( 'bsdisc-visible' );
				break;

			case 'first_order':
				$( '.bsdisc-field-discount-value' ).addClass( 'bsdisc-visible' );
				break;

			case 'cart_count':
				$( '.bsdisc-field-discount-value, .bsdisc-field-quantity-range' ).addClass( 'bsdisc-visible' );
				break;
		}

		/* Product / category / brand picker visibility */
		var appliesTo = $( '#bsdisc-applies-to' ).val();
		if ( type === 'bundle' || appliesTo === 'specific_products' ) {
			$( '.bsdisc-field-product-ids' ).addClass( 'bsdisc-visible' );
		}
		if ( appliesTo === 'specific_categories' ) {
			$( '.bsdisc-field-category-ids' ).addClass( 'bsdisc-visible' );
		}
		if ( appliesTo === 'specific_brands' ) {
			$( '.bsdisc-field-brand-ids' ).addClass( 'bsdisc-visible' );
		}
		if ( appliesTo === 'specific_products' || appliesTo === 'all_products' || appliesTo === 'specific_brands' ) {
			$( '.bsdisc-field-exclude-products' ).addClass( 'bsdisc-visible' );
		}
		$( '.bsdisc-field-pro-url-token' ).addClass( 'bsdisc-visible' );
	}

	/**
	 * Add a new tier row to a repeatable table.
	 *
	 * @param {string} tableSelector CSS selector for the tier table body.
	 * @param {string} prefix        Field name prefix (bulk or cart).
	 */
	function addTierRow( tableSelector, prefix ) {
		var $tbody = $( tableSelector );
		var row = '<tr>';
		row += '<td><input type="number" name="' + prefix + '_min[]" min="0" step="1" value="" /></td>';
		row += '<td><input type="number" name="' + prefix + '_max[]" min="0" step="1" value="" /></td>';

		if ( prefix === 'bulk' ) {
			row += '<td><select name="bulk_type[]"><option value="percentage">%</option><option value="fixed">$</option></select></td>';
		}

		row += '<td><input type="number" name="' + prefix + '_value[]" min="0" step="0.01" value="" /></td>';
		row += '<td><a href="#" class="bsdisc-remove-tier">&times;</a></td>';
		row += '</tr>';

		$tbody.append( row );
	}

	/* ── DOM ready ──────────────────────────── */
	$( function () {
		/* Only run form logic when the rule form is present */
		if ( ! $( '#bsdisc-rule-form' ).length ) {
			return;
		}

		/* Type change */
		$( '#bsdisc-rule-type, #bsdisc-applies-to' ).on( 'change', toggleTypeFields );
		toggleTypeFields();

		/* Add tier rows */
		$( '.bsdisc-add-bulk-tier' ).on( 'click', function ( e ) {
			e.preventDefault();
			addTierRow( '#bsdisc-bulk-tiers-body', 'bulk' );
		} );

		$( '.bsdisc-add-cart-tier' ).on( 'click', function ( e ) {
			e.preventDefault();
			addTierRow( '#bsdisc-cart-tiers-body', 'cart' );
		} );

		/* Remove tier rows */
		$( document ).on( 'click', '.bsdisc-remove-tier', function ( e ) {
			e.preventDefault();
			$( this ).closest( 'tr' ).remove();
		} );

		/* Serialize tiers to hidden JSON fields before submit */
		$( '#bsdisc-rule-form' ).on( 'submit', function () {
			/* Bulk tiers */
			var bulkTiers = [];
			$( '#bsdisc-bulk-tiers-body tr' ).each( function () {
				var $row = $( this );
				bulkTiers.push( {
					min:   parseInt( $row.find( 'input[name="bulk_min[]"]' ).val(), 10 ) || 0,
					max:   parseInt( $row.find( 'input[name="bulk_max[]"]' ).val(), 10 ) || 0,
					type:  $row.find( 'select[name="bulk_type[]"]' ).val() || 'percentage',
					value: parseFloat( $row.find( 'input[name="bulk_value[]"]' ).val() ) || 0
				} );
			} );
			$( '#bsdisc-bulk-tiers-json' ).val( JSON.stringify( bulkTiers ) );

			/* Cart tiers */
			var cartTiers = [];
			$( '#bsdisc-cart-tiers-body tr' ).each( function () {
				var $row = $( this );
				cartTiers.push( {
					min:   parseFloat( $row.find( 'input[name="cart_min[]"]' ).val() ) || 0,
					max:   parseFloat( $row.find( 'input[name="cart_max[]"]' ).val() ) || 0,
					value: parseFloat( $row.find( 'input[name="cart_value[]"]' ).val() ) || 0
				} );
			} );
			$( '#bsdisc-cart-tiers-json' ).val( JSON.stringify( cartTiers ) );
		} );
	} );
}( jQuery ));
