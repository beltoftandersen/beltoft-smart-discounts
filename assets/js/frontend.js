/**
 * Beltoft Smart Discounts — Frontend scripts.
 *
 * @package SmartDiscounts
 */

/* global jQuery */
(function ($) {
	'use strict';

	/**
	 * Highlight the active bulk tier row based on quantity input.
	 */
	function highlightActiveTier() {
		var $qty = $( '.quantity input.qty' );
		if ( ! $qty.length ) {
			return;
		}

		var qty = parseInt( $qty.val(), 10 ) || 1;

		$( '.bsdisc-bulk-table tbody tr' ).each( function () {
			var $row = $( this );
			var min  = parseInt( $row.data( 'min' ), 10 ) || 0;
			var max  = parseInt( $row.data( 'max' ), 10 ) || 0;

			if ( qty >= min && ( max === 0 || qty <= max ) ) {
				$row.addClass( 'bsdisc-tier-active' );
			} else {
				$row.removeClass( 'bsdisc-tier-active' );
			}
		} );
	}

	$( function () {
		$( document ).on( 'change input', '.quantity input.qty', highlightActiveTier );
		highlightActiveTier();
	} );
}( jQuery ));
