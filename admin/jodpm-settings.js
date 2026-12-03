/**
 * Settings page (Settings > Outdated Post Message): live preview and shortcode copy.
 * No build step: plain ES5, progressive enhancement over the server-rendered page.
 */
( function ( l10n ) {
	var DAY = 1;
	var WEEK = 7 * DAY;
	var MONTH = 30 * DAY; // Same approximations as human_time_diff().
	var YEAR = 365 * DAY;

	var locale = document.documentElement.lang || undefined;

	/**
	 * Mirrors human_time_diff() for a number of days, localised with Intl.
	 * Returns null when the browser cannot format units (the server value is kept).
	 */
	function humanDuration( days ) {
		var unit;
		var count;

		if ( days < WEEK ) {
			unit = 'day';
			count = days;
		} else if ( days < MONTH ) {
			unit = 'week';
			count = Math.round( days / WEEK );
		} else if ( days < YEAR ) {
			unit = 'month';
			count = Math.round( days / MONTH );
		} else {
			unit = 'year';
			count = Math.round( days / YEAR );
		}

		try {
			return new Intl.NumberFormat( locale, { style: 'unit', unit: unit, unitDisplay: 'long' } ).format( Math.max( 1, count ) );
		} catch ( e ) {
			return null;
		}
	}

	function initPreview() {
		var output = document.getElementById( 'jodpm-preview-text' );
		var message = document.getElementById( 'juiz_odpm_message' );
		var delay = document.getElementById( 'juiz_odpm_delay' );

		if ( ! output || ! message || ! delay ) {
			return;
		}

		var elapsed = output.getAttribute( 'data-elapsed' );

		function render() {
			// textContent: the message is plain text, never markup.
			output.textContent = message.value.trim().split( '##' ).join( elapsed );
		}

		message.addEventListener( 'input', render );
		delay.addEventListener( 'input', function () {
			var days = parseInt( delay.value, 10 );
			var formatted = days > 0 ? humanDuration( days ) : null;
			if ( formatted ) {
				elapsed = formatted;
				render();
			}
		} );
	}

	function copyFallback( node ) {
		var selection = window.getSelection();
		var range = document.createRange();
		range.selectNodeContents( node );
		selection.removeAllRanges();
		selection.addRange( range );
		try {
			return document.execCommand( 'copy' );
		} catch ( e ) {
			return false;
		}
	}

	function initCopy() {
		var button = document.querySelector( '#juiz-odpm .jodpm-copy__button' );
		var status = document.querySelector( '#juiz-odpm .jodpm-copy__status' );

		if ( ! button || ! status ) {
			return;
		}

		var source = document.getElementById( button.getAttribute( 'data-copy-target' ) );
		if ( ! source ) {
			return;
		}

		var timer;

		function announce( text ) {
			window.clearTimeout( timer );
			status.textContent = text;
			timer = window.setTimeout( function () {
				status.textContent = '';
			}, 5000 );
		}

		button.hidden = false;
		button.addEventListener( 'click', function () {
			var text = source.textContent;

			if ( navigator.clipboard && window.isSecureContext ) {
				navigator.clipboard.writeText( text ).then(
					function () {
						announce( l10n.copied );
					},
					function () {
						announce( copyFallback( source ) ? l10n.copied : l10n.copyFailed );
					}
				);
				return;
			}

			announce( copyFallback( source ) ? l10n.copied : l10n.copyFailed );
		} );
	}

	initPreview();
	initCopy();
} )( window.jodpmSettings || { copied: '', copyFailed: '' } );
