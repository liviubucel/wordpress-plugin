( function () {
	'use strict';

	var blocksCheckout = window.wc && window.wc.blocksCheckout;
	if ( ! blocksCheckout || typeof blocksCheckout.registerCheckoutFilters !== 'function' ) {
		return;
	}

	function getSubsData( arg ) {
		if ( arg && arg.zebrabyte_hs && arg.zebrabyte_hs.billing_period ) {
			return arg.zebrabyte_hs;
		}
		if ( arg && arg.extensions && arg.extensions.zebrabyte_hs && arg.extensions.zebrabyte_hs.billing_period ) {
			return arg.extensions.zebrabyte_hs;
		}
		return null;
	}

	function appendPeriod( price, subs ) {
		if ( ! subs ) return price;
		var period = 1 === subs.billing_interval
			? ' / ' + subs.billing_period
			: ' / ' + subs.billing_interval + ' ' + subs.billing_period + 's';
		return price + period;
	}

	blocksCheckout.registerCheckoutFilters( 'zebrabyte-hosting-suite', {
		saleBadgePriceFormat: function ( price, extensionsOrCartItem, contextOrArgs ) {
			var subs = getSubsData( extensionsOrCartItem );
			if ( ! subs && contextOrArgs && contextOrArgs.cartItem ) {
				subs = getSubsData( contextOrArgs.cartItem );
			}
			return appendPeriod( price, subs );
		},

		cartItemPrice: function ( price, extensionsOrCartItem, contextOrArgs ) {
			var subs = getSubsData( extensionsOrCartItem );
			if ( ! subs && contextOrArgs && contextOrArgs.cartItem ) {
				subs = getSubsData( contextOrArgs.cartItem );
			}
			return appendPeriod( price, subs );
		}
	} );
} )();
