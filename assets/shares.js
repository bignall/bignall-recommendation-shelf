/**
 * The item editor's Shared tab: add and remove shares.
 */
( function () {
	'use strict';

	var box = document.querySelector( '.wtb-shares' );
	if ( ! box ) {
		return;
	}
	var list     = box.querySelector( '.wtb-shares__list' );
	var addBtn   = box.querySelector( '.wtb-shares__add' );
	var template = box.querySelector( '.wtb-shares__template' );
	var tabs     = document.getElementById( 'wtb-item' );
	var badge    = document.querySelector( '#wtb-item-shared-tab .wpf-tabs__badge' );
	var next     = list.children.length;

	function changed() {
		var count = list.children.length;
		list.classList.toggle( 'is-empty', 0 === count );
		if ( badge ) {
			badge.textContent = count ? String( count ) : '';
		}
		if ( tabs ) {
			tabs.dispatchEvent( new CustomEvent( 'wpf-tabs:check' ) );
		}
	}

	addBtn.addEventListener( 'click', function () {
		var row = template.content.firstElementChild.cloneNode( true );
		row.querySelectorAll( '[name]' ).forEach( function ( field ) {
			field.name = field.name.replace( '__i__', String( next ) );
		} );
		next++;
		list.prepend( row );
		changed();
		row.querySelector( '.wtb-share__place input' ).focus();
	} );

	list.addEventListener( 'click', function ( e ) {
		if ( ! e.target.closest( '.wtb-share__remove' ) ) {
			return;
		}
		var row  = e.target.closest( '.wtb-share' );
		var near = row.nextElementSibling || row.previousElementSibling;
		row.remove();
		changed();
		( near ? near.querySelector( '.wtb-share__remove' ) : addBtn ).focus();
	} );

	// A different post may be by someone else.
	list.addEventListener( 'change', function ( e ) {
		if ( e.target.closest( '.wtb-share__url' ) ) {
			e.target.closest( '.wtb-share' ).querySelector( '[name$="[author]"]' ).value = '';
		}
	} );

	list.classList.toggle( 'is-empty', 0 === list.children.length );
} )();
