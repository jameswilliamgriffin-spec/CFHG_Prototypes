/**
 * CFHG Option B: living photographs. Plain JavaScript, no dependencies.
 *
 * A few of the theme's pictures have a short, silent, looping film of the
 * same scene (assets/video). When one of those pictures is on the page, the
 * film is laid over it and plays only while it is on screen. The picture
 * stays underneath, so nothing changes for anyone who prefers reduced
 * motion, is saving data, or whose browser will not play it.
 *
 * It works from the picture's file name, so it needs no setting in the
 * theme or in Elementor: swap the picture for another and the film goes.
 * window.cfhgLoops (inc/enqueue.php) maps picture names to films.
 */
( function () {
	'use strict';

	var loops = window.cfhgLoops || {};
	var names = Object.keys( loops );
	var conn = navigator.connection || {};
	if ( ! names.length || conn.saveData || window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches || ! ( 'IntersectionObserver' in window ) ) {
		return;
	}

	Array.prototype.forEach.call( document.querySelectorAll( 'img' ), function ( img ) {
		var from = ( img.getAttribute( 'src' ) || '' ) + ' ' + ( img.getAttribute( 'srcset' ) || '' );
		var name = names.filter( function ( n ) {
			return from.indexOf( n ) !== -1;
		} )[ 0 ];
		if ( ! name || img.closest( '.cfhg-loop-wrap, .cfhg-avatars, .cfhg-footer, .cfhg-slider' ) ) {
			return;
		}
		/* Wait until the picture is on screen: its size isn't known before then. */
		var seen = new IntersectionObserver( function ( entries ) {
			if ( entries[ 0 ].isIntersecting ) {
				seen.disconnect();
				/* Only the large pictures: never a thumbnail of the same photograph. */
				if ( img.clientWidth >= 240 ) {
					addFilm( img, name );
				}
			}
		} );
		seen.observe( img );
	} );

	function addFilm( img, name ) {
		var look = window.getComputedStyle( img );
		var wrap = document.createElement( 'span' );
		wrap.className = 'cfhg-loop-wrap';
		wrap.style.borderRadius = look.borderRadius;
		img.parentNode.insertBefore( wrap, img );
		wrap.appendChild( img );

		var film = document.createElement( 'video' );
		film.className = 'cfhg-loop';
		film.muted = true;
		film.loop = true;
		film.playsInline = true;
		film.preload = 'none';
		film.tabIndex = -1;
		film.setAttribute( 'muted', '' );
		film.setAttribute( 'playsinline', '' );
		film.setAttribute( 'aria-hidden', 'true' );
		film.setAttribute( 'disablepictureinpicture', '' );
		film.style.objectPosition = look.objectPosition;
		film.src = loops[ name ];
		film.addEventListener( 'playing', function () {
			film.classList.add( 'is-playing' );
		}, { once: true } );
		wrap.appendChild( film );

		new IntersectionObserver( function ( entries ) {
			if ( entries[ 0 ].isIntersecting ) {
				var started = film.play();
				if ( started && started.catch ) {
					started.catch( function () {} );
				}
			} else {
				film.pause();
			}
		}, { threshold: 0.2 } ).observe( wrap );
	}
}() );

/*
 * The island carousel ([cfhg_island_slider]). The strip scrolls and swipes on
 * its own; this adds previous and next arrows, a dot for each slide and a
 * "1 of 5" count, and keeps them in step as the strip moves.
 */
( function () {
	'use strict';

	var arrow = '<svg class="cfhg-arrow" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false"><path d="M3 10h13M11 4.5 16.5 10 11 15.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';

	Array.prototype.forEach.call( document.querySelectorAll( '.cfhg-slider' ), function ( slider ) {
		var track = slider.querySelector( '.cfhg-slider__track' );
		var slides = slider.querySelectorAll( '.cfhg-slider__slide' );
		if ( ! track || slides.length < 2 ) {
			return;
		}
		var current = 0;

		var controls = document.createElement( 'div' );
		controls.className = 'cfhg-slider__controls';

		function button( cls, label ) {
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'cfhg-slider__arrow ' + cls;
			b.setAttribute( 'aria-label', label );
			b.innerHTML = arrow;
			return b;
		}
		var prev = button( 'cfhg-slider__arrow--prev', 'Previous island' );
		var next = button( 'cfhg-slider__arrow--next', 'Next island' );

		var dots = document.createElement( 'ul' );
		dots.className = 'cfhg-slider__dots';
		var dotButtons = Array.prototype.map.call( slides, function ( slide, i ) {
			var li = document.createElement( 'li' );
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'cfhg-slider__dot';
			var name = slide.querySelector( '.cfhg-slider__name' );
			b.setAttribute( 'aria-label', name ? name.textContent : 'Slide ' + ( i + 1 ) );
			b.addEventListener( 'click', function () {
				go( i );
			} );
			li.appendChild( b );
			dots.appendChild( li );
			return b;
		} );

		var count = document.createElement( 'p' );
		count.className = 'cfhg-slider__count';
		count.setAttribute( 'aria-live', 'polite' );

		controls.appendChild( prev );
		controls.appendChild( next );
		controls.appendChild( dots );
		controls.appendChild( count );
		slider.appendChild( controls );

		function go( i ) {
			i = Math.max( 0, Math.min( slides.length - 1, i ) );
			track.scrollTo( { left: slides[ i ].offsetLeft - track.offsetLeft, behavior: window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } );
		}

		function show( i ) {
			current = i;
			prev.setAttribute( 'aria-disabled', 0 === i ? 'true' : 'false' );
			next.setAttribute( 'aria-disabled', slides.length - 1 === i ? 'true' : 'false' );
			dotButtons.forEach( function ( b, n ) {
				b.setAttribute( 'aria-current', n === i ? 'true' : 'false' );
			} );
			count.textContent = ( i + 1 ) + ' of ' + slides.length;
		}

		prev.addEventListener( 'click', function () {
			go( current - 1 );
		} );
		next.addEventListener( 'click', function () {
			go( current + 1 );
		} );
		track.addEventListener( 'keydown', function ( e ) {
			if ( 'ArrowRight' === e.key || 'ArrowLeft' === e.key ) {
				e.preventDefault();
				go( current + ( 'ArrowRight' === e.key ? 1 : -1 ) );
			}
		} );

		var ticking = false;
		track.addEventListener( 'scroll', function () {
			if ( ticking ) {
				return;
			}
			ticking = true;
			window.requestAnimationFrame( function () {
				ticking = false;
				var step = slides[ 1 ].offsetLeft - slides[ 0 ].offsetLeft || 1;
				var i = Math.round( track.scrollLeft / step );
				if ( i !== current ) {
					show( Math.max( 0, Math.min( slides.length - 1, i ) ) );
				}
			} );
		}, { passive: true } );

		show( 0 );
	} );
}() );
