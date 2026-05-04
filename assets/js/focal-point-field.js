( function ( wp, acf ) {
	'use strict';

	if ( ! wp || ! wp.components || ! wp.element ) {
		return;
	}

	var FocalPointPicker = wp.components.FocalPointPicker;
	var createElement    = wp.element.createElement;
	var useState         = wp.element.useState;
	var useEffect        = wp.element.useEffect;

	/**
	 * React component that renders a FocalPointPicker synced to a hidden input.
	 *
	 * @param {Object} props
	 * @param {Element} props.wrapEl  The .bol-focal-point-wrap DOM element.
	 */
	function FocalPointApp( props ) {
		var wrapEl      = props.wrapEl;
		var hiddenInput = wrapEl.querySelector( '.bol-focal-point-value' );
		// Navigate up to .acf-input so we stay within a single field instance.
		var acfInput    = wrapEl.closest( '.acf-input' );
		var uploaderEl  = acfInput ? acfInput.querySelector( '.acf-image-uploader' ) : null;

		function getCurrentUrl() {
			var img = uploaderEl ? uploaderEl.querySelector( '.image-wrap img' ) : null;
			return ( img && img.src ) ? img.src : '';
		}

		var initial;
		try {
			initial = JSON.parse( hiddenInput.value );
		} catch ( e ) {
			initial = { x: 0.5, y: 0.5 };
		}

		var focalState = useState( initial );
		var focalPoint = focalState[0];
		var setFocalPoint = focalState[1];

		var urlState = useState( getCurrentUrl );
		var imageUrl = urlState[0];
		var setImageUrl = urlState[1];

		// Watch the uploader container for image add/remove/swap.
		useEffect( function () {
			if ( ! uploaderEl ) return;

			var observer = new MutationObserver( function () {
				setImageUrl( getCurrentUrl() );
			} );

			observer.observe( uploaderEl, {
				childList:       true,
				subtree:         true,
				attributes:      true,
				attributeFilter: [ 'src' ],
			} );

			return function () {
				observer.disconnect();
			};
		}, [] ); // eslint-disable-line react-hooks/exhaustive-deps

		function handleChange( newValue ) {
			setFocalPoint( newValue );
			hiddenInput.value = JSON.stringify( newValue );
		}

		// Hide the picker when no image is selected.
		if ( ! imageUrl ) {
			return null;
		}

		return createElement(
			'div',
			{ className: 'bol-focal-point-picker' },
			createElement( 'p', { className: 'bol-focal-point-label' }, 'Focal Point' ),
			createElement( FocalPointPicker, {
				url:      imageUrl,
				value:    focalPoint,
				onChange: handleChange,
			} )
		);
	}

	/**
	 * Mount a FocalPointApp into the given .bol-focal-point-wrap element.
	 *
	 * @param {Element} wrapEl
	 */
	function mountFocalPointPicker( wrapEl ) {
		var mountEl = wrapEl.querySelector( '.bol-focal-point-picker-mount' );
		if ( ! mountEl ) return;

		var element = createElement( FocalPointApp, { wrapEl: wrapEl } );

		// Support both React 18 (createRoot) and older React (render).
		if ( wp.element.createRoot ) {
			wp.element.createRoot( mountEl ).render( element );
		} else {
			wp.element.render( element, mountEl );
		}
	}

	/**
	 * Find and mount all focal point pickers within a given DOM context.
	 *
	 * @param {Element} context
	 */
	function initInContext( context ) {
		var wraps = context.querySelectorAll( '.bol-focal-point-wrap' );
		wraps.forEach( mountFocalPointPicker );
	}

	// Hook into ACF's ready/append lifecycle so repeaters and flexible content work too.
	if ( acf ) {
		acf.add_action( 'ready', function () {
			initInContext( document );
		} );
		// 'append' fires when a repeater row or flex layout is added.
		acf.add_action( 'append', function ( $el ) {
			if ( $el && $el[0] ) {
				initInContext( $el[0] );
			}
		} );
	} else {
		document.addEventListener( 'DOMContentLoaded', function () {
			initInContext( document );
		} );
	}

}( window.wp, window.acf ) );
