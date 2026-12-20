/**
 * DocxToWP footnote pop-ups (Free 1.5.8, Pro 1.6.8).
 *
 * Hover over a footnote number, or focus it with the keyboard, and the note
 * shows in a small pop-up next to it. On a touch screen the first tap opens the
 * pop-up and a second tap on the number jumps to the note, as before. Escape,
 * or a tap anywhere else, closes it.
 *
 * Reads the notes already on the page, in both formats DocxToWP writes:
 * core's Footnotes block (<li id="ID">) and the classic list (<li id="fn-1">).
 * Nothing is fetched. The same file ships in the free plugin and in Pro; the
 * flag below makes the second copy stop, so there is only ever one pop-up.
 */
( function () {
	'use strict';

	if ( window.docxtowpFootnotePopupsReady ) {
		return;
	}
	window.docxtowpFootnotePopupsReady = true;

	var labels = window.docxtowpFootnoteLabels || { note: 'Note %d' };
	var refs = document.querySelectorAll( 'sup.fn > a[href^="#"]' );
	if ( ! refs.length ) {
		return;
	}

	var popup = document.createElement( 'div' );
	popup.className = 'docxtowp-fn-popup';
	popup.id = 'docxtowp-fn-popup';
	popup.setAttribute( 'role', 'tooltip' );
	popup.hidden = true;
	document.body.appendChild( popup );

	var current = null;
	var showTimer = 0;
	var hideTimer = 0;
	// How the reader last pointed: 'mouse', 'touch', 'pen' or 'keyboard'.
	var lastInput = 'mouse';

	/** A link back to the reference (↩︎), which means nothing inside the pop-up. */
	function isBackLink( a ) {
		var href = a.getAttribute( 'href' ) || '';
		if ( /^#fnref-\d+$/.test( href ) ) {
			return true; // The classic list.
		}
		return /-link$/.test( href ) && /^\s*\u21a9/.test( a.textContent ); // Core's block.
	}

	/** A copy of the note a reference points to, or null when there is none. */
	function noteFor( link ) {
		var id = ( link.getAttribute( 'href' ) || '' ).slice( 1 );
		try {
			id = decodeURIComponent( id );
		} catch ( e ) {}

		var note = id ? document.getElementById( id ) : null;
		if ( ! note || note.tagName !== 'LI' ) {
			return null;
		}

		var copy = note.cloneNode( true );
		Array.prototype.slice.call( copy.querySelectorAll( 'a' ) ).forEach( function ( a ) {
			if ( isBackLink( a ) ) {
				a.parentNode.removeChild( a );
			}
		} );
		// Ids must stay unique on the page.
		copy.removeAttribute( 'id' );
		Array.prototype.slice.call( copy.querySelectorAll( '[id]' ) ).forEach( function ( el ) {
			el.removeAttribute( 'id' );
		} );

		return copy.textContent.trim() ? copy : null;
	}

	/** Below the number, or above it when there is no room below; never off screen. */
	function place( link ) {
		var gap = 8;
		var viewWidth = document.documentElement.clientWidth;
		var r = link.getBoundingClientRect();

		popup.style.maxWidth = Math.max( 160, Math.min( 360, viewWidth - gap * 2 ) ) + 'px';
		popup.style.left = '0px';
		popup.style.top = '0px';

		var w = popup.offsetWidth;
		var h = popup.offsetHeight;
		var left = Math.max( gap, Math.min( r.left + r.width / 2 - w / 2, viewWidth - w - gap ) );
		var top = r.bottom + gap;
		if ( top + h > window.innerHeight && r.top - gap - h > 0 ) {
			top = r.top - gap - h;
		}

		popup.style.left = left + window.pageXOffset + 'px';
		popup.style.top = top + window.pageYOffset + 'px';
	}

	function show( link ) {
		clearTimeout( showTimer );
		clearTimeout( hideTimer );
		if ( current === link && ! popup.hidden ) {
			return;
		}

		var copy = noteFor( link );
		if ( ! copy ) {
			return;
		}
		hide();

		var label = document.createElement( 'span' );
		label.className = 'docxtowp-fn-popup__label';
		label.textContent = labels.note.replace( '%d', link.textContent.trim() );

		var body = document.createElement( 'div' );
		body.className = 'docxtowp-fn-popup__body';
		while ( copy.firstChild ) {
			body.appendChild( copy.firstChild );
		}

		popup.appendChild( label );
		popup.appendChild( body );
		popup.hidden = false;
		place( link );

		current = link;
		link.setAttribute( 'aria-describedby', popup.id );
	}

	function hide() {
		clearTimeout( showTimer );
		clearTimeout( hideTimer );
		if ( current ) {
			current.removeAttribute( 'aria-describedby' );
		}
		current = null;
		popup.hidden = true;
		popup.textContent = '';
	}

	// Long enough to move the pointer from the number into the pop-up.
	function hideSoon() {
		clearTimeout( showTimer );
		clearTimeout( hideTimer );
		hideTimer = setTimeout( hide, 250 );
	}

	Array.prototype.slice.call( refs ).forEach( function ( link ) {
		link.addEventListener( 'mouseenter', function () {
			if ( lastInput === 'touch' || lastInput === 'pen' ) {
				return; // The tap below opens it.
			}
			clearTimeout( hideTimer );
			clearTimeout( showTimer );
			showTimer = setTimeout( function () {
				show( link );
			}, 150 );
		} );
		link.addEventListener( 'mouseleave', hideSoon );

		link.addEventListener( 'focus', function () {
			if ( lastInput === 'keyboard' ) {
				show( link );
			}
		} );
		link.addEventListener( 'blur', function ( e ) {
			if ( ! e.relatedTarget || ! popup.contains( e.relatedTarget ) ) {
				hideSoon();
			}
		} );

		link.addEventListener( 'click', function ( e ) {
			if ( lastInput === 'touch' || lastInput === 'pen' ) {
				if ( current !== link ) {
					// First tap: read the note here. A second tap jumps to it.
					e.preventDefault();
					show( link );
					return;
				}
			}
			hide();
		} );
	} );

	popup.addEventListener( 'mouseenter', function () {
		clearTimeout( hideTimer );
	} );
	popup.addEventListener( 'mouseleave', hideSoon );

	document.addEventListener(
		'pointerdown',
		function ( e ) {
			lastInput = e.pointerType || 'mouse';
			if ( current && ! popup.contains( e.target ) && e.target.closest && ! e.target.closest( 'sup.fn' ) ) {
				hide();
			}
		},
		true
	);
	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Escape' && current ) {
			hide();
			return;
		}
		if ( e.key === 'Tab' ) {
			lastInput = 'keyboard';
		}
	} );
	window.addEventListener( 'resize', hide );
} )();
