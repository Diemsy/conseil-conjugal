/* Carrousel des témoignages : flèches, clavier et état des boutons. */
( function () {
	document.querySelectorAll( '.cc-temo-track' ).forEach( function ( track ) {
		var ctl = track.parentNode.querySelector( '.cc-temo-ctl' );
		if ( ! ctl ) {
			return;
		}
		var arrows = document.createElement( 'span' );
		arrows.className = 'cc-arrows';
		arrows.innerHTML =
			'<button type="button" class="cc-arw" aria-label="Avis précédent">‹</button>' +
			'<button type="button" class="cc-arw" aria-label="Avis suivant">›</button>';
		ctl.appendChild( arrows );
		var prev = arrows.children[ 0 ];
		var next = arrows.children[ 1 ];
		var reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' );

		track.setAttribute( 'tabindex', '0' );
		track.setAttribute( 'role', 'region' );
		track.setAttribute( 'aria-roledescription', 'carrousel' );
		track.setAttribute( 'aria-label', 'Avis Google, faire défiler avec les flèches' );

		function step( dir ) {
			var card = track.firstElementChild;
			if ( ! card ) {
				return;
			}
			var gap = parseFloat( getComputedStyle( track ).columnGap ) || 0;
			track.scrollBy( { left: dir * ( card.offsetWidth + gap ), behavior: reduce.matches ? 'auto' : 'smooth' } );
		}
		function update() {
			prev.disabled = track.scrollLeft < 4;
			next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
		}

		prev.addEventListener( 'click', function () { step( -1 ); } );
		next.addEventListener( 'click', function () { step( 1 ); } );
		track.addEventListener( 'scroll', update, { passive: true } );
		track.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'ArrowRight' ) { e.preventDefault(); step( 1 ); }
			if ( e.key === 'ArrowLeft' ) { e.preventDefault(); step( -1 ); }
		} );
		if ( 'ResizeObserver' in window ) {
			new ResizeObserver( update ).observe( track );
		}
		update();
	} );
} )();

/* Formulaire de contact : validation en direct, champ par champ. */
( function () {
	var form = document.getElementById( 'formulaire' );
	if ( ! form || ! form.classList.contains( 'cc-form' ) ) {
		return;
	}
	form.noValidate = true; // Nos messages remplacent les bulles du navigateur.

	var rules = {
		cc_nom: function ( v ) {
			if ( ! v ) { return 'Merci d’indiquer votre nom.'; }
			if ( v.length < 2 ) { return 'Votre nom doit comporter au moins 2 caractères.'; }
			return '';
		},
		cc_tel: function ( v ) {
			if ( ! v ) { return ''; }
			var digits = v.replace( /\D/g, '' );
			if ( ! /^\+?[0-9 .()-]+$/.test( v ) || digits.length < 9 || digits.length > 15 ) {
				return 'Ce numéro ne semble pas valide (exemple : 06 12 34 56 78).';
			}
			return '';
		},
		cc_email: function ( v ) {
			if ( ! v ) { return 'Merci d’indiquer votre adresse e-mail.'; }
			if ( ! /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test( v ) ) { return 'Cette adresse e-mail ne semble pas valide.'; }
			return '';
		},
		cc_consent: function ( v, el ) {
			return el.checked ? '' : 'Merci de cocher cette case pour que je puisse vous recontacter.';
		}
	};

	function check( el, show ) {
		var rule = rules[ el.name ];
		if ( ! rule ) { return true; }
		var field = el.closest( '.cc-field' );
		var err = document.getElementById( el.getAttribute( 'aria-describedby' ) );
		var msg = rule( el.value.trim(), el );
		var touched = show || el.dataset.touched === '1';
		field.classList.toggle( 'is-invalid', touched && !! msg );
		field.classList.toggle( 'is-valid', touched && ! msg && el.type !== 'checkbox' && el.value.trim() !== '' );
		el.setAttribute( 'aria-invalid', touched && msg ? 'true' : 'false' );
		if ( err ) { err.textContent = touched ? msg : ''; }
		return ! msg;
	}

	Object.keys( rules ).forEach( function ( name ) {
		var el = form.elements[ name ];
		if ( ! el ) { return; }
		// On ne signale une erreur qu'après avoir quitté le champ, puis on corrige en direct.
		el.addEventListener( 'blur', function () {
			if ( el.value.trim() !== '' || el.type === 'checkbox' || el.required ) {
				el.dataset.touched = '1';
			}
			check( el );
		} );
		el.addEventListener( el.type === 'checkbox' ? 'change' : 'input', function () {
			if ( el.type === 'checkbox' ) { el.dataset.touched = '1'; }
			check( el );
		} );
	} );

	var msg = form.elements.cc_message;
	var count = document.getElementById( 'cc-message-count' );
	if ( msg && count ) {
		var max = parseInt( msg.getAttribute( 'maxlength' ), 10 ) || 2000;
		var upd = function () { count.textContent = msg.value.length + ' / ' + max; };
		msg.addEventListener( 'input', upd );
		upd();
	}

	form.addEventListener( 'submit', function ( e ) {
		var first = null;
		Object.keys( rules ).forEach( function ( name ) {
			var el = form.elements[ name ];
			if ( el && ! check( el, true ) && ! first ) { first = el; }
		} );
		if ( first ) {
			e.preventDefault();
			first.focus();
			return;
		}
		var btn = form.querySelector( 'button[type=submit]' );
		if ( btn ) {
			btn.disabled = true;
			btn.textContent = 'Envoi en cours…';
		}
	} );

	// Retour arrière du navigateur : réactiver le bouton.
	window.addEventListener( 'pageshow', function () {
		var btn = form.querySelector( 'button[type=submit]' );
		if ( btn && btn.disabled ) {
			btn.disabled = false;
			btn.textContent = 'Envoyer ma demande';
		}
	} );
} )();
