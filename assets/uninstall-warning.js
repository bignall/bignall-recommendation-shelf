/**
 * General Settings: the red mark on the Uninstall tab, and the question before saving with its box ticked.
 */
( function () {
	var form = document.getElementById( 'wtb-settings-form' );
	var warning = document.getElementById( 'wtb-uninstall-warning' );
	var box = form && form.querySelector( '[name="bignall_rs_settings[remove_data]"]' );
	var tabs = document.getElementById( 'wtb-settings-tabs' );
	var tab = document.getElementById( 'wtb-uninstall-tab' );
	if ( ! box || ! warning || ! tabs || ! tab ) {
		return;
	}

	var mark = tab.querySelector( '.wpf-tabs__attention' );
	if ( mark ) {
		mark.title = warning.dataset.mark;
		mark.setAttribute( 'aria-label', warning.dataset.mark );
	}
	function showMark() {
		tab.classList.toggle( 'wpf-tabs__tab--attention', box.checked );
	}
	box.addEventListener( 'change', showMark );
	showMark(); // The browser can restore a tick after a reload.

	var answered = false;
	// While capturing, so the tabs don't count a save that's stopped here.
	document.addEventListener( 'submit', function ( e ) {
		if ( e.target !== form || answered || ! box.checked ) {
			return;
		}
		e.preventDefault();
		e.stopPropagation();
		if ( warning.showModal ) {
			if ( ! warning.open ) {
				warning.showModal();
			}
		} else if ( window.confirm( warning.querySelector( 'h2' ).textContent ) ) {
			save();
		}
	}, true );

	function save() {
		answered = true;
		form.querySelector( '[type="submit"]:not([form])' ).click();
		answered = false; // If the browser stopped the save, ask again next time.
	}

	warning.addEventListener( 'click', function ( e ) {
		var button = e.target.closest( '[data-answer]' );
		if ( ! button ) {
			return;
		}
		warning.close();
		if ( 'back' === button.dataset.answer ) {
			goBack();
			return;
		}
		if ( 'keep' === button.dataset.answer ) {
			box.checked = false;
			box.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
		save();
	} );

	// Back to the box they were asked about, with nothing saved.
	function goBack() {
		tabs.dispatchEvent( new CustomEvent( 'wpf-tabs:open', { detail: { id: 'wtb-uninstall' } } ) );
		setTimeout( function () { box.focus(); } );
	}
	warning.addEventListener( 'cancel', goBack ); // Escape.
} )();
