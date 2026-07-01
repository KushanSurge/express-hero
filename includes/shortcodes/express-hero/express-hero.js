( function ( exphero ) {
	'use strict';

	exphero.modules.express_hero = function ( element ) {
		var $el = jQuery( element );
		var slideCount = $el.find( '.exphero-hero__main .swiper-slide' ).length;
		var canLoop = slideCount > 1;

		var thumbsSwiper = new Swiper( $el.find( '.exphero-hero__thumbs' )[ 0 ], {
			slidesPerView: 'auto',
			spaceBetween: 12,
			freeMode: true,
			watchSlidesProgress: true,
			slideToClickedSlide: true
		} );

		var mainSwiper = new Swiper( $el.find( '.exphero-hero__main' )[ 0 ], {
			effect: 'fade',
			fadeEffect: { crossFade: true },
			loop: canLoop,
			autoplay: canLoop ? {
				delay: 6000,
				disableOnInteraction: false
			} : false,
			thumbs: {
				swiper: thumbsSwiper
			}
		} );
	};

} )( window.exphero = window.exphero || { modules: {} } );
