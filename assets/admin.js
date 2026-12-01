/**
 * FallDirekt: Einstellungsseite. Vorschau der Schaltfläche beim Tippen aktualisieren, Felder sperren, solange die Darstellung
 * aus FallDirekt kommt, und Kopierknöpfe zeigen (ohne JavaScript bleiben sie verborgen, der Text lässt sich dann von Hand
 * kopieren). Lädt nichts nach und sendet nichts.
 */
( function () {
	'use strict';

	var texts = window.falldirektAdmin || { copied: 'Kopiert', defaultText: 'Fall schildern' };

	function field( name ) {
		return document.querySelector( '[data-fd-preview="' + name + '"]' );
	}

	function updatePreview() {
		var win = document.querySelector( '.fd-preview__window' );
		if ( ! win ) {
			return;
		}
		var enabled = field( 'enabled' );
		var text = field( 'text' );
		var hintEnabled = field( 'hint-enabled' );
		var hint = field( 'hint' );
		var side = document.querySelector( '[data-fd-preview="side"]:checked' );
		var bubble = win.querySelector( '.fd-preview__bubble' );
		var hintNode = win.querySelector( '.fd-preview__hint' );
		if ( enabled && enabled.checked ) {
			win.removeAttribute( 'data-off' );
		} else {
			win.setAttribute( 'data-off', '' );
		}
		win.setAttribute( 'data-side', side && side.value === 'left' ? 'left' : 'right' );
		if ( bubble && text ) {
			bubble.textContent = text.value.trim() || texts.defaultText;
		}
		if ( hintNode && hint && hintEnabled ) {
			hintNode.textContent = hint.value.trim();
			hintNode.hidden = ! hintEnabled.checked || ! hint.value.trim();
		}
	}

	// Mit „Aus FallDirekt übernehmen“ sind die Felder nur Anzeige: gesperrt (und damit nicht gesendet), mit Hinweis.
	function updateFollow() {
		var follow = document.querySelector( '[data-fd-follow]' );
		var on = !! ( follow && follow.checked );
		var fields = document.querySelectorAll( '[data-fd-followed]' );
		for ( var i = 0; i < fields.length; i++ ) {
			fields[ i ].disabled = on;
		}
		var notes = document.querySelectorAll( '[data-fd-follow-note]' );
		for ( var j = 0; j < notes.length; j++ ) {
			notes[ j ].hidden = ! on;
		}
	}

	function copy( button, value ) {
		var label = button.textContent;
		var done = function () {
			button.textContent = texts.copied;
			window.setTimeout( function () {
				button.textContent = label;
			}, 1600 );
		};
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( value ).then( done, function () {} );
		}
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		var follow = document.querySelector( '[data-fd-follow]' );
		if ( follow ) {
			follow.addEventListener( 'change', updateFollow );
		}
		updateFollow();

		var inputs = document.querySelectorAll( '[data-fd-preview]' );
		for ( var i = 0; i < inputs.length; i++ ) {
			inputs[ i ].addEventListener( 'input', updatePreview );
			inputs[ i ].addEventListener( 'change', updatePreview );
		}

		if ( ! navigator.clipboard ) {
			return;
		}
		var buttons = document.querySelectorAll( '.fd-copy' );
		for ( var j = 0; j < buttons.length; j++ ) {
			buttons[ j ].hidden = false;
			buttons[ j ].addEventListener( 'click', function ( event ) {
				var button = event.currentTarget;
				var from = button.getAttribute( 'data-fd-copy-from' );
				var source = from ? document.getElementById( from ) : null;
				copy( button, source ? source.value : button.getAttribute( 'data-fd-copy' ) || '' );
			} );
		}
	} );
}() );
