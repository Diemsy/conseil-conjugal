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

/* Formulaires : validation en direct, champ par champ. Renvoie une fonction qui vérifie tout le formulaire. */
function ccValidation( form ) {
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
			return el.checked ? '' : 'Merci de cocher cette case pour continuer.';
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
	var count = msg && document.getElementById( msg.getAttribute( 'aria-describedby' ) );
	if ( msg && count ) {
		var max = parseInt( msg.getAttribute( 'maxlength' ), 10 ) || 2000;
		var upd = function () { count.textContent = msg.value.length + ' / ' + max; };
		msg.addEventListener( 'input', upd );
		upd();
	}

	return function () {
		var first = null;
		Object.keys( rules ).forEach( function ( name ) {
			var el = form.elements[ name ];
			if ( el && ! check( el, true ) && ! first ) { first = el; }
		} );
		if ( first ) { first.focus(); }
		return ! first;
	};
}

/* Formulaire de contact : envoi classique après validation. */
( function () {
	var form = document.getElementById( 'formulaire' );
	if ( ! form || ! form.classList.contains( 'cc-form' ) ) {
		return;
	}
	var valider = ccValidation( form );

	form.addEventListener( 'submit', function ( e ) {
		if ( ! valider() ) {
			e.preventDefault();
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

/* Réservation en visio : calendrier, créneaux, coordonnées, confirmation. */
( function () {
	var root = document.querySelector( '.cc-resa' );
	var source = document.getElementById( 'cc-rdv-data' );
	if ( ! root || ! source ) {
		return;
	}
	var data = JSON.parse( source.textContent );
	var demo = !! window.ccDemo; // Copie statique : rien n'est envoyé.
	var MOIS = [ 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre' ];
	var JOURS = [ 'dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi' ];
	var ENTETES = [ 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.', 'dim.' ];

	var $ = function ( sel ) { return root.querySelector( sel ); };
	var cal = $( '.cc-rdv-cal' );
	var grille = $( '.cc-cal-grille' );
	var titreMois = $( '.cc-cal-mois' );
	var heures = $( '.cc-rdv-heures' );
	var choisi = $( '.cc-rdv-choisi' );
	var suivant = $( '.cc-rdv-suivant' );
	var form = $( '.cc-rdv-form' );
	var erreur = $( '.cc-rdv-erreur' );

	var pad = function ( n ) { return ( n < 10 ? '0' : '' ) + n; };
	var cle = function ( d ) { return d.getFullYear() + '-' + pad( d.getMonth() + 1 ) + '-' + pad( d.getDate() ); };
	var dateDe = function ( ymd ) { var p = ymd.split( '-' ); return new Date( +p[0], p[1] - 1, +p[2] ); };
	var libelleJour = function ( ymd ) { var d = dateDe( ymd ); return JOURS[ d.getDay() ] + ' ' + d.getDate() + ' ' + MOIS[ d.getMonth() ]; };
	var libelleHeure = function ( h ) { return h.replace( ':', ' h ' ); };

	var creneaux = {};
	var jours = [];
	// Retire les créneaux trop proches (utile si la page est restée ouverte, ou sur la démo statique).
	function charger( brut ) {
		var limite = Date.now() + ( data.delai || 0 ) * 3600e3;
		creneaux = {};
		Object.keys( brut || {} ).forEach( function ( ymd ) {
			var p = ymd.split( '-' );
			var libres = brut[ ymd ].filter( function ( h ) {
				var t = h.split( ':' );
				return new Date( +p[0], p[1] - 1, +p[2], +t[0], +t[1] ).getTime() >= limite;
			} );
			if ( libres.length ) { creneaux[ ymd ] = libres; }
		} );
		jours = Object.keys( creneaux ).sort();
	}
	charger( data.creneaux );

	var aujourdhui = cle( new Date() );
	var etat = { jour: jours[0] || aujourdhui, heure: null };
	etat.mois = dateDe( etat.jour );
	etat.mois.setDate( 1 );

	function premierMois() { var d = dateDe( aujourdhui ); d.setDate( 1 ); return d; }
	function dernierMois() { var d = dateDe( jours.length ? jours[ jours.length - 1 ] : aujourdhui ); d.setDate( 1 ); return d; }

	function rendreCalendrier() {
		var m = etat.mois;
		titreMois.textContent = MOIS[ m.getMonth() ] + ' ' + m.getFullYear();
		$( '.cc-cal-prec' ).disabled = m <= premierMois();
		$( '.cc-cal-suiv' ).disabled = m >= dernierMois();
		var html = ENTETES.map( function ( j ) { return '<span class="cc-cal-entete" aria-hidden="true">' + j + '</span>'; } ).join( '' );
		var decalage = ( m.getDay() + 6 ) % 7;
		for ( var i = 0; i < decalage; i++ ) { html += '<span></span>'; }
		var nb = new Date( m.getFullYear(), m.getMonth() + 1, 0 ).getDate();
		for ( var j = 1; j <= nb; j++ ) {
			var ymd = cle( new Date( m.getFullYear(), m.getMonth(), j ) );
			var libres = creneaux[ ymd ] ? creneaux[ ymd ].length : 0;
			var passe = ymd < aujourdhui;
			var label = libelleJour( ymd ) + ( passe ? '' : libres ? ', ' + libres + ( libres > 1 ? ' créneaux libres' : ' créneau libre' ) : ', complet' );
			html += '<button type="button" class="cc-cal-jour' + ( libres ? ' is-libre' : '' ) + '" data-jour="' + ymd + '"' +
				( passe ? ' disabled' : '' ) + ' aria-pressed="' + ( ymd === etat.jour ) + '" aria-label="' + label + '">' + j + '</button>';
		}
		grille.innerHTML = html;
	}

	function rendreHeures() {
		var libres = creneaux[ etat.jour ] || [];
		var html = '<p class="cc-rdv-dispo">Disponibilités du ' + libelleJour( etat.jour ) + '</p>';
		if ( libres.length ) {
			html += '<div class="cc-rdv-liste" role="group" aria-label="Heures disponibles">' + libres.map( function ( h ) {
				return '<button type="button" class="cc-rdv-heure" data-heure="' + h + '" aria-pressed="' + ( h === etat.heure ) + '">' + libelleHeure( h ) + '</button>';
			} ).join( '' ) + '</div>';
		} else {
			var prochain = jours.filter( function ( d ) { return d > etat.jour; } )[0];
			html += '<p>Aucune disponibilité ce jour-là.</p>';
			html += prochain ? '<button type="button" class="cc-rdv-prochain" data-jour="' + prochain + '">Prochaine date disponible</button>' :
				'<p>Aucun créneau en ligne pour le moment : appelez-moi au <a href="tel:+33663952478">06 63 95 24 78</a>.</p>';
		}
		heures.innerHTML = html;
	}

	function rendreChoix() {
		if ( etat.heure ) {
			var d = dateDe( etat.jour );
			choisi.textContent = libelleJour( etat.jour ) + ' ' + d.getFullYear() + ' à ' + libelleHeure( etat.heure );
		} else {
			choisi.textContent = '';
		}
		suivant.disabled = ! etat.heure;
	}

	function choisirJour( ymd, focus ) {
		etat.jour = ymd;
		etat.heure = null;
		etat.mois = dateDe( ymd );
		etat.mois.setDate( 1 );
		rendreCalendrier();
		rendreHeures();
		rendreChoix();
		if ( focus ) {
			var btn = grille.querySelector( '[data-jour="' + ymd + '"]' );
			if ( btn ) { btn.focus(); }
		}
	}

	function etape( n ) {
		root.dataset.etape = n;
		$( '.cc-rdv-choix' ).hidden = n !== 1;
		$( '.cc-rdv-details' ).hidden = n !== 1;
		$( '.cc-rdv-coord' ).hidden = n !== 2;
		$( '.cc-rdv-fin' ).hidden = n !== 3;
		var titre = $( [ '', '#cc-rdv-t1', '#cc-rdv-t3', '#cc-rdv-t4' ][ n ] );
		titre.focus( { preventScroll: true } );
		root.scrollIntoView( { block: 'start', behavior: window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } );
	}

	grille.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '.cc-cal-jour' );
		if ( b && ! b.disabled ) { choisirJour( b.dataset.jour ); }
	} );
	// Flèches du clavier dans le calendrier.
	grille.addEventListener( 'keydown', function ( e ) {
		var pas = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[ e.key ];
		var b = e.target.closest( '.cc-cal-jour' );
		if ( ! pas || ! b ) { return; }
		e.preventDefault();
		var d = dateDe( b.dataset.jour );
		d.setDate( d.getDate() + pas );
		var ymd = cle( d );
		if ( ymd < aujourdhui ) { return; }
		var mois = new Date( d.getFullYear(), d.getMonth(), 1 );
		if ( mois.getTime() !== etat.mois.getTime() ) {
			if ( mois > dernierMois() ) { return; }
			etat.mois = mois;
			rendreCalendrier();
		}
		var cible = grille.querySelector( '[data-jour="' + ymd + '"]' );
		if ( cible ) { cible.focus(); }
	} );
	$( '.cc-cal-prec' ).addEventListener( 'click', function () { etat.mois = new Date( etat.mois.getFullYear(), etat.mois.getMonth() - 1, 1 ); rendreCalendrier(); } );
	$( '.cc-cal-suiv' ).addEventListener( 'click', function () { etat.mois = new Date( etat.mois.getFullYear(), etat.mois.getMonth() + 1, 1 ); rendreCalendrier(); } );

	heures.addEventListener( 'click', function ( e ) {
		var h = e.target.closest( '.cc-rdv-heure' );
		var p = e.target.closest( '.cc-rdv-prochain' );
		if ( h ) {
			etat.heure = h.dataset.heure;
			heures.querySelectorAll( '.cc-rdv-heure' ).forEach( function ( b ) { b.setAttribute( 'aria-pressed', String( b === h ) ); } );
			rendreChoix();
		} else if ( p ) {
			choisirJour( p.dataset.jour, true );
		}
	} );

	var plus = $( '.cc-rdv-plus' );
	plus.addEventListener( 'click', function () {
		var ouvert = plus.getAttribute( 'aria-expanded' ) === 'true';
		plus.setAttribute( 'aria-expanded', String( ! ouvert ) );
		plus.textContent = ouvert ? 'Afficher plus' : 'Afficher moins';
		$( '#cc-rdv-plus' ).hidden = ouvert;
	} );

	suivant.addEventListener( 'click', function () {
		if ( ! etat.heure ) { return; }
		$( '#cc-rdv-t3' ).textContent = 'Vos coordonnées · ' + choisi.textContent;
		etape( 2 );
	} );
	$( '.cc-rdv-retour' ).addEventListener( 'click', function () { etape( 1 ); } );

	var valider = ccValidation( form );
	var bouton = form.querySelector( 'button[type=submit]' );

	function terminer( rep ) {
		var t = '<p><strong>' + rep.quand + '</strong>, en visio.</p>';
		t += rep.demo ? '' : rep.mail === false ?
			'<p>Le rendez-vous est bien enregistré, mais l’e-mail de confirmation n’a pas pu partir. Je vous enverrai le lien de connexion ; en cas de doute, appelez-moi au <a href="tel:+33663952478">06 63 95 24 78</a>.</p>' :
			'<p>Un e-mail de confirmation avec le lien de connexion vient de vous être envoyé à <strong></strong>. Pensez à vérifier vos courriers indésirables.</p>';
		if ( rep.note ) { t += '<p class="cc-soft"></p>'; }
		var fin = $( '.cc-rdv-fin-texte' );
		fin.innerHTML = t;
		var strong = fin.querySelectorAll( 'strong' )[1];
		if ( strong ) { strong.textContent = rep.email; }
		if ( rep.note ) { fin.querySelector( '.cc-soft' ).textContent = rep.note; }
		etape( 3 );
	}

	form.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		erreur.hidden = true;
		if ( ! valider() ) { return; }
		var champs = {};
		new FormData( form ).forEach( function ( v, k ) { champs[ k ] = v; } );
		champs.creneau = etat.jour + 'T' + etat.heure;
		var quand = choisi.textContent;

		if ( demo ) {
			terminer( { demo: true, quand: quand, note: 'Version de démonstration : aucun rendez-vous n’a été enregistré. Sur le site définitif, vous recevriez ici un e-mail de confirmation avec le lien de la visio.' } );
			return;
		}

		bouton.disabled = true;
		bouton.textContent = 'Réservation en cours…';
		fetch( data.api, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify( champs ) } )
			.then( function ( r ) { return r.json().then( function ( j ) { return { statut: r.status, json: j }; } ); } )
			.then( function ( r ) {
				if ( r.json && r.json.ok ) {
					terminer( { quand: r.json.quand || quand, email: r.json.email || champs.cc_email, mail: r.json.mail, note: r.json.note } );
					return;
				}
				if ( r.statut === 409 ) {
					// Créneau pris entre-temps : on recharge les disponibilités et on revient au calendrier.
					return rafraichir().then( function () {
						choisirJour( etat.jour );
						etape( 1 );
						heures.insertAdjacentHTML( 'afterbegin', '<p class="cc-notice is-error" role="alert">Ce créneau vient d’être réservé. Merci d’en choisir un autre.</p>' );
					} );
				}
				throw new Error( r.json && r.json.message );
			} )
			.catch( function ( err ) {
				erreur.textContent = ( err && err.message ) || 'La réservation n’a pas pu aboutir.';
				erreur.textContent += ' Vous pouvez aussi m’appeler au 06 63 95 24 78.';
				erreur.hidden = false;
				erreur.focus && erreur.focus();
			} )
			.finally( function () {
				bouton.disabled = false;
				bouton.textContent = 'Confirmer le rendez-vous';
			} );
	} );

	// Disponibilités à jour (la page a pu être mise en cache).
	function rafraichir() {
		if ( demo || ! data.api ) { return Promise.resolve(); }
		return fetch( data.api + '/creneaux', { cache: 'no-store' } )
			.then( function ( r ) { return r.ok ? r.json() : null; } )
			.then( function ( j ) { if ( j && j.creneaux ) { charger( j.creneaux ); } } )
			.catch( function () {} );
	}

	cal.hidden = false;
	heures.hidden = false;
	choisirJour( etat.jour );
	rafraichir().then( function () {
		if ( ! creneaux[ etat.jour ] && jours.length && ! etat.heure ) { choisirJour( jours[0] ); } else { rendreCalendrier(); rendreHeures(); }
	} );
} )();
