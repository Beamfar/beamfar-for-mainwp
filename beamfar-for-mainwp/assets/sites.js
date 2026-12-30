/**
 * Beamfar for MainWP: the ticks of the list of sites, and the question before the key is removed.
 *
 * The page works without this script: its button is a link with every site of the list. The script lets a person leave sites out, by
 * writing the ticked names into that link. It sends nothing, stores nothing and loads nothing.
 *
 * @package Beamfar_For_MainWP
 * @license GPL-2.0-or-later
 */
( function () {
	'use strict';

	document.addEventListener( 'submit', function ( event ) {
		var question = event.submitter && event.submitter.getAttribute( 'data-beamfar-confirm' );
		if ( question && ! window.confirm( question ) ) {
			event.preventDefault();
		}
	} );

	var table = document.getElementById( 'beamfar-mainwp-sites' );
	var link = document.getElementById( 'beamfar-mainwp-open' );
	var every = document.getElementById( 'beamfar-mainwp-all' );
	var count = document.getElementById( 'beamfar-mainwp-count' );
	if ( ! table || ! link || ! every || ! count ) {
		return;
	}

	var boxes = Array.prototype.slice.call( table.querySelectorAll( 'tbody input' ) );
	var address = link.getAttribute( 'href' );
	var start = address.slice( 0, address.indexOf( '&sites=' ) + '&sites='.length );

	/** Write what is ticked into the link and into the words beside it. */
	function update() {
		var names = [];
		boxes.forEach( function ( box ) {
			if ( box.checked ) {
				names.push( box.value );
			}
		} );
		if ( names.length ) {
			link.setAttribute( 'href', start + names.join( ',' ) );
			link.removeAttribute( 'aria-disabled' );
		} else {
			link.removeAttribute( 'href' );
			link.setAttribute( 'aria-disabled', 'true' );
		}
		link.classList.toggle( 'disabled', ! names.length );
		every.checked = names.length === boxes.length;
		every.indeterminate = names.length > 0 && names.length < boxes.length;
		count.textContent = count.getAttribute( 'data-text' ).replace( '%1$s', names.length ).replace( '%2$s', boxes.length );
	}

	table.addEventListener( 'change', function ( event ) {
		if ( event.target === every ) {
			boxes.forEach( function ( box ) {
				box.checked = every.checked;
			} );
		}
		update();
	} );

	boxes.concat( every ).forEach( function ( box ) {
		box.disabled = false;
	} );
	update();

	// Back in the browser: it may bring back the ticks as they were left, after this script ran.
	window.addEventListener( 'pageshow', update );
}() );
