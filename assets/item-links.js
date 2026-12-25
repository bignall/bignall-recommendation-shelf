/**
 * The item editor: add, reorder and remove links in the Links tab, and let the tabs know when
 * the full description or the review changes in the visual editor.
 */
( function ( $ ) {
	'use strict';

	var tab = document.getElementById( 'wtb-item-links' );
	if ( ! tab ) {
		return;
	}
	var box     = document.getElementById( 'wtb-item' );
	var list    = tab.querySelector( '.wtb-links' );
	var addBtn  = tab.querySelector( '.wtb-links__add-button' );
	var picker  = tab.querySelector( '.wtb-links__picker' );
	var none    = tab.querySelector( '.wtb-links__none' );
	var badge   = document.querySelector( '#wtb-item-links-tab .wpf-tabs__badge' );

	function rows() {
		return list.querySelectorAll( '.wtb-link' );
	}

	function choice( source ) {
		return picker.querySelector( '.wtb-links__choice[data-source="' + CSS.escape( source ) + '"]' );
	}

	// Tell the tabs the fields changed (for the unsaved-changes dot), and update the count.
	function changed() {
		var count = rows().length;
		list.classList.toggle( 'is-empty', 0 === count );
		if ( badge ) {
			badge.textContent = count ? String( count ) : '';
		}
		if ( box ) {
			box.dispatchEvent( new CustomEvent( 'wpf-tabs:check' ) );
		}
	}

	function openPicker( open ) {
		picker.hidden = ! open;
		addBtn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		if ( open ) {
			var left = picker.querySelectorAll( '.wtb-links__choice:not([hidden])' );
			none.hidden = left.length > 0;
			( left[ 0 ] || picker.querySelector( '.wtb-links__cancel' ) ).focus();
		}
	}

	addBtn.addEventListener( 'click', function () {
		openPicker( picker.hidden );
	} );

	picker.addEventListener( 'click', function ( e ) {
		if ( e.target.closest( '.wtb-links__cancel' ) ) {
			openPicker( false );
			addBtn.focus();
			return;
		}
		var button = e.target.closest( '.wtb-links__choice' );
		if ( ! button ) {
			return;
		}
		var source   = button.getAttribute( 'data-source' );
		var template = tab.querySelector( '.wtb-links__template[data-source="' + CSS.escape( source ) + '"]' );
		if ( ! template ) {
			return;
		}
		list.appendChild( template.content.cloneNode( true ) );
		// The cloaked links are on the page once, not in every store's template.
		var select  = list.lastElementChild.querySelector( '.wtb-links__cloaked select' );
		var options = tab.querySelector( '.wtb-links__cloaked-options' );
		if ( select && options ) {
			select.appendChild( options.content.cloneNode( true ) );
		}
		button.hidden = true;
		openPicker( false );
		changed();
		var row = list.lastElementChild;
		var url = row && row.querySelector( '.wtb-link__url' );
		if ( url ) {
			url.focus();
		}
	} );

	picker.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) {
			openPicker( false );
			addBtn.focus();
		}
	} );

	list.addEventListener( 'click', function ( e ) {
		var row = e.target.closest( '.wtb-link' );
		if ( ! row ) {
			return;
		}
		if ( e.target.closest( '.wtb-link__remove' ) ) {
			var next = row.nextElementSibling || row.previousElementSibling;
			var item = choice( row.getAttribute( 'data-source' ) );
			if ( item ) {
				item.hidden = false;
			}
			row.remove();
			changed();
			( next ? next.querySelector( '.wtb-link__url' ) : addBtn ).focus();
		} else if ( e.target.closest( '.wtb-link__up' ) && row.previousElementSibling ) {
			list.insertBefore( row, row.previousElementSibling );
			changed();
			row.querySelector( '.wtb-link__up' ).focus();
		} else if ( e.target.closest( '.wtb-link__down' ) && row.nextElementSibling ) {
			list.insertBefore( row.nextElementSibling, row );
			changed();
			row.querySelector( '.wtb-link__down' ).focus();
		}
	} );

	// "Visit this offer" follows the link as it's typed. A newly chosen cloaked link's address isn't
	// on the page, so the link waits until the item is saved.
	function updateVisit( row ) {
		var visit  = row && row.querySelector( '.wtb-link__visit' );
		if ( ! visit ) {
			return;
		}
		var select = row.querySelector( '.wtb-links__cloaked select' );
		var alc    = select ? select.value : '0';
		var saved  = visit.getAttribute( 'data-alc' );
		var href   = '0' !== alc && alc === saved ? visit.getAttribute( 'data-target' ) : '';
		if ( '0' === alc ) {
			href = row.querySelector( '.wtb-link__url' ).value.trim();
		}
		visit.hidden = ! /^https?:\/\/[^\s\/]+/i.test( href );
		if ( ! visit.hidden ) {
			visit.href = href;
		}
	}
	[ 'input', 'change' ].forEach( function ( type ) {
		list.addEventListener( type, function ( e ) {
			updateVisit( e.target.closest( '.wtb-link' ) );
		} );
	} );

	if ( $ && $.fn.sortable ) {
		$( list ).sortable( {
			handle: '.wtb-link__handle',
			axis: 'y',
			update: changed,
		} );
	}

	list.classList.toggle( 'is-empty', 0 === rows().length );

	// The visual editors keep their text to themselves until the form is saved. Copy it to the field as
	// it changes, so the tab gets its dot and leaving asks first. WordPress has its own check on
	// the editor's "dirty" flag, which copying clears, so put that back.
	function copyText( editor ) {
		var dirty = editor.isDirty();
		editor.save();
		if ( dirty ) {
			editor.setDirty( true );
		}
	}

	if ( $ && box ) {
		$( document ).on( 'tinymce-editor-init', function ( event, editor ) {
			if ( 'content' !== editor.id && 'bignall_rs_review' !== editor.id ) {
				return;
			}
			// The editor tidies the HTML a little as it opens, which isn't a change.
			var untouched = ! box.querySelector( '.wpf-tabs__tab--changed' );
			copyText( editor );
			if ( untouched ) {
				box.dispatchEvent( new CustomEvent( 'wpf-tabs:reset' ) );
			}
			var timer;
			editor.on( 'input change undo redo', function () {
				clearTimeout( timer );
				timer = setTimeout( function () {
					if ( ! editor.isHidden() ) {
						copyText( editor );
					}
					box.dispatchEvent( new CustomEvent( 'wpf-tabs:check' ) );
				}, 300 );
			} );
		} );
	}
} )( window.jQuery );
