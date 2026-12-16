<?php
/**
 * Réservation en ligne des consultations en visio.
 *
 * - Réglages (Rendez-vous > Réglages) : plages horaires par jour, durée, délai, fermetures, lien visio.
 * - Les créneaux libres sont calculés à la volée ; un rendez-vous réservé occupe son créneau,
 *   le mettre à la corbeille le libère.
 * - Réservation via l'API REST (cc/v1/rdv), e-mails de confirmation avec fichier agenda (.ics).
 * - Affichage : shortcode [cc_reservation_visio], piloté par assets/js/theme.js.
 * - RGPD : les rendez-vous passés depuis plus de 90 jours sont supprimés automatiquement.
 *
 * @package conseil-conjugal
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Réglages
 * ---------------------------------------------------------------------- */

function cc_rdv_defauts() {
	return array(
		// 1 = lundi … 7 = dimanche. Plusieurs plages séparées par des virgules.
		'jours'      => array( 1 => '18:00-20:00', 2 => '', 3 => '18:00-20:00', 4 => '', 5 => '', 6 => '10:00-12:00', 7 => '' ),
		'duree'      => 60,
		'pause'      => 0,
		'delai'      => 24,
		'horizon'    => 60,
		'fermetures' => '',
		'lien'       => '',
		'email'      => '',
		'note'       => 'Les modalités de règlement (70 €) vous seront précisées par e-mail avant la séance.',
	);
}

function cc_rdv_reglages() {
	$d = cc_rdv_defauts();
	$r = get_option( 'cc_rdv_reglages', array() );
	$r = wp_parse_args( is_array( $r ) ? $r : array(), $d );
	$r['jours'] = array_replace( $d['jours'], is_array( $r['jours'] ) ? $r['jours'] : array() );
	return $r;
}

function cc_rdv_jours_noms() {
	return array( 1 => 'lundi', 2 => 'mardi', 3 => 'mercredi', 4 => 'jeudi', 5 => 'vendredi', 6 => 'samedi', 7 => 'dimanche' );
}

/** « 18:00-20:00, 21:00-22:00 » => [ ['18:00','20:00'], ['21:00','22:00'] ] */
function cc_rdv_plages( $texte ) {
	$plages = array();
	if ( preg_match_all( '/(\d{1,2})[:hH](\d{2})?\s*[-–àa]\s*(\d{1,2})[:hH](\d{2})?/u', (string) $texte, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $p ) {
			$a = sprintf( '%02d:%02d', min( 23, (int) $p[1] ), min( 59, (int) ( $p[2] ?? 0 ) ) );
			$b = sprintf( '%02d:%02d', min( 24, (int) $p[3] ), min( 59, (int) ( $p[4] ?? 0 ) ) );
			if ( $a < $b ) {
				$plages[] = array( $a, $b );
			}
		}
	}
	return $plages;
}

/** Une date (2026-12-24) ou une période (2026-12-24 2027-01-03) par ligne => ensemble de dates. */
function cc_rdv_fermetures( $texte ) {
	$dates = array();
	foreach ( preg_split( '/\R/', (string) $texte ) as $ligne ) {
		if ( ! preg_match_all( '/\d{4}-\d{2}-\d{2}/', $ligne, $m ) ) {
			continue;
		}
		$debut = date_create_immutable( $m[0][0] );
		$fin   = date_create_immutable( $m[0][1] ?? $m[0][0] );
		if ( ! $debut || ! $fin ) {
			continue;
		}
		for ( $d = $debut, $i = 0; $d <= $fin && $i < 400; $d = $d->modify( '+1 day' ), $i++ ) {
			$dates[ $d->format( 'Y-m-d' ) ] = true;
		}
	}
	return $dates;
}

/* -------------------------------------------------------------------------
 * Rendez-vous enregistrés
 * ---------------------------------------------------------------------- */

add_action(
	'init',
	function () {
		register_post_type(
			'cc_rdv',
			array(
				'labels'          => array(
					'name'          => 'Rendez-vous',
					'singular_name' => 'Rendez-vous',
					'menu_name'     => 'Rendez-vous',
					'all_items'     => 'Rendez-vous réservés',
					'edit_item'     => 'Rendez-vous',
					'search_items'  => 'Rechercher',
					'not_found'     => 'Aucun rendez-vous pour le moment.',
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_rest'    => false,
				'menu_icon'       => 'dashicons-calendar-alt',
				'menu_position'   => 25,
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'    => true,
			)
		);
	}
);

/** Créneaux déjà réservés, à venir : [ '2026-12-28T18:00' => true ]. */
function cc_rdv_pris() {
	$ids  = get_posts(
		array(
			'post_type'      => 'cc_rdv',
			'post_status'    => 'publish',
			'posts_per_page' => 500,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => 'cc_debut',
					'value'   => wp_date( 'Y-m-d\T00:00' ),
					'compare' => '>=',
				),
			),
		)
	);
	$pris = array();
	foreach ( $ids as $id ) {
		$pris[ get_post_meta( $id, 'cc_debut', true ) ] = true;
	}
	return $pris;
}

/** Créneaux libres : [ '2026-12-28' => [ '18:00', '19:00' ] ]. */
function cc_rdv_creneaux() {
	$r      = cc_rdv_reglages();
	$tz     = wp_timezone();
	$now    = new DateTimeImmutable( 'now', $tz );
	$min    = $now->modify( '+' . max( 0, (int) $r['delai'] ) . ' hours' );
	$duree  = max( 15, (int) $r['duree'] );
	$pas    = $duree + max( 0, (int) $r['pause'] );
	$pris   = cc_rdv_pris();
	$ferme  = cc_rdv_fermetures( $r['fermetures'] );
	$jour   = $now->setTime( 0, 0 );
	$libres = array();

	for ( $i = 0; $i <= min( 365, (int) $r['horizon'] ); $i++ ) {
		$d   = $jour->modify( "+{$i} days" );
		$ymd = $d->format( 'Y-m-d' );
		if ( isset( $ferme[ $ymd ] ) ) {
			continue;
		}
		foreach ( cc_rdv_plages( $r['jours'][ (int) $d->format( 'N' ) ] ?? '' ) as $p ) {
			list( $ah, $am ) = array_map( 'intval', explode( ':', $p[0] ) );
			list( $bh, $bm ) = array_map( 'intval', explode( ':', $p[1] ) );
			$t   = $d->setTime( $ah, $am );
			$fin = $d->setTime( 0, 0 )->modify( '+' . ( $bh * 60 + $bm ) . ' minutes' );
			while ( $t->modify( "+{$duree} minutes" ) <= $fin ) {
				$cle = $t->format( 'Y-m-d\TH:i' );
				if ( $t >= $min && ! isset( $pris[ $cle ] ) ) {
					$libres[ $ymd ][] = $t->format( 'H:i' );
				}
				$t = $t->modify( "+{$pas} minutes" );
			}
		}
	}
	return $libres;
}

/** « lundi 28 décembre 2026 à 18 h 00 », sans dépendre de la langue de WordPress. */
function cc_rdv_libelle( DateTimeInterface $d ) {
	$mois = array( '', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre' );
	return sprintf( '%s %d %s %d à %s h %s', cc_rdv_jours_noms()[ (int) $d->format( 'N' ) ], (int) $d->format( 'j' ), $mois[ (int) $d->format( 'n' ) ], (int) $d->format( 'Y' ), $d->format( 'G' ), $d->format( 'i' ) );
}

/* -------------------------------------------------------------------------
 * API : créneaux et réservation
 * ---------------------------------------------------------------------- */

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'cc/v1',
			'/rdv/creneaux',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function () {
					$res = rest_ensure_response( array( 'creneaux' => cc_rdv_creneaux() ) );
					$res->header( 'Cache-Control', 'no-store' );
					return $res;
				},
			)
		);
		register_rest_route(
			'cc/v1',
			'/rdv',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => 'cc_rdv_reserver',
			)
		);
	}
);

function cc_rdv_erreur( $code, $message, $statut ) {
	return new WP_Error( $code, $message, array( 'status' => $statut ) );
}

function cc_rdv_reserver( WP_REST_Request $req ) {
	$p = $req->get_json_params();
	$p = is_array( $p ) ? $p : $req->get_body_params();

	// Piège à robots : réponse normale, rien n'est enregistré.
	if ( ! empty( $p['cc_site'] ) ) {
		return array( 'ok' => true );
	}

	// Pas plus de 5 réservations par heure depuis une même adresse.
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$cle   = 'cc_rdv_ip_' . md5( $ip );
	$essai = (int) get_transient( $cle );
	if ( $essai >= 5 ) {
		return cc_rdv_erreur( 'trop', 'Trop de demandes. Merci de réessayer plus tard ou de m’appeler.', 429 );
	}
	set_transient( $cle, $essai + 1, HOUR_IN_SECONDS );

	$nom     = sanitize_text_field( $p['cc_nom'] ?? '' );
	$tel     = sanitize_text_field( $p['cc_tel'] ?? '' );
	$email   = sanitize_email( $p['cc_email'] ?? '' );
	$type    = sanitize_text_field( $p['cc_type'] ?? '' );
	$type    = in_array( $type, cc_types_consultation(), true ) ? $type : 'Non précisé';
	$message = mb_substr( sanitize_textarea_field( $p['cc_message'] ?? '' ), 0, 2000 );
	$tel_ok  = '' === $tel || preg_match( '/^\+?[0-9 .()-]{9,20}$/', $tel );
	if ( mb_strlen( $nom ) < 2 || ! is_email( $email ) || ! $tel_ok || empty( $p['cc_consent'] ) ) {
		return cc_rdv_erreur( 'champs', 'Merci d’indiquer votre nom, une adresse e-mail valide et d’accepter le traitement de vos données.', 400 );
	}

	$creneau = (string) ( $p['creneau'] ?? '' );
	if ( ! preg_match( '/^(\d{4}-\d{2}-\d{2})T(\d{2}:\d{2})$/', $creneau, $m ) || ! in_array( $m[2], cc_rdv_creneaux()[ $m[1] ] ?? array(), true ) ) {
		return cc_rdv_erreur( 'pris', 'Ce créneau n’est plus disponible. Merci d’en choisir un autre.', 409 );
	}

	// Verrou : deux personnes ne peuvent pas réserver le même créneau au même instant.
	$verrou = 'cc_rdv_verrou_' . md5( $creneau );
	if ( ! add_option( $verrou, time(), '', false ) ) {
		if ( (int) get_option( $verrou ) > time() - 30 ) {
			return cc_rdv_erreur( 'pris', 'Ce créneau n’est plus disponible. Merci d’en choisir un autre.', 409 );
		}
		update_option( $verrou, time(), false );
	}

	$r     = cc_rdv_reglages();
	$debut = new DateTimeImmutable( $creneau, wp_timezone() );
	$fin   = $debut->modify( '+' . max( 15, (int) $r['duree'] ) . ' minutes' );
	$lien  = $r['lien'] ? $r['lien'] : 'https://meet.jit.si/ConseilConjugal-' . wp_generate_password( 12, false );
	$quand = cc_rdv_libelle( $debut );

	$id = wp_insert_post(
		array(
			'post_type'   => 'cc_rdv',
			'post_status' => 'publish',
			'post_title'  => $debut->format( 'd/m/Y H:i' ) . ' · ' . $nom,
			'meta_input'  => array(
				'cc_debut'   => $creneau,
				'cc_nom'     => $nom,
				'cc_email'   => $email,
				'cc_tel'     => $tel,
				'cc_type'    => $type,
				'cc_message' => $message,
				'cc_lien'    => $lien,
			),
		),
		true
	);
	delete_option( $verrou );
	if ( is_wp_error( $id ) ) {
		return cc_rdv_erreur( 'echec', 'La réservation n’a pas pu être enregistrée.', 500 );
	}

	// E-mails, avec le rendez-vous en pièce jointe pour l'ajouter à l'agenda.
	$ics_txt = cc_rdv_ics( $id, $debut, $fin, $lien );
	$ics     = trailingslashit( get_temp_dir() ) . 'rendez-vous-' . $id . '.ics';
	file_put_contents( $ics, $ics_txt ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents

	$praticienne = $r['email'] ? $r['email'] : apply_filters( 'cc_contact_destinataire', get_option( 'admin_email' ) );
	$signature   = "\n\nClaude Lévy-Desruet\nConseillère conjugale et familiale\n06 63 95 24 78";

	$ok_client = wp_mail(
		$email,
		'Votre consultation en visio du ' . $quand,
		"Bonjour {$nom},\n\nVotre consultation en visio est réservée le {$quand} (heure de Paris), pour " . (int) $r['duree'] . " minutes.\n\n"
		. "Pour vous connecter, le moment venu :\n{$lien}\n\n"
		. "Prévoyez un endroit calme, un ordinateur ou un téléphone avec caméra et micro, et une bonne connexion.\n"
		. ( $r['note'] ? $r['note'] . "\n" : '' )
		. "\nEn cas d’empêchement, merci de me prévenir au moins 24 heures à l’avance, par téléphone ou en répondant à cet e-mail."
		. $signature,
		array( 'Reply-To: Claude Lévy-Desruet <' . $praticienne . '>' ),
		array( $ics )
	);
	wp_mail(
		$praticienne,
		'Nouveau rendez-vous en visio : ' . $quand,
		"Rendez-vous réservé en ligne.\n\nDate : {$quand}\nNom : {$nom}\nE-mail : {$email}\nTéléphone : " . ( $tel ? $tel : 'non indiqué' )
		. "\nConsultation : {$type}\nLien visio : {$lien}\n\nMessage :\n" . ( $message ? $message : '(aucun message)' )
		. "\n\nTous les rendez-vous : " . admin_url( 'edit.php?post_type=cc_rdv' ),
		array( 'Reply-To: ' . $nom . ' <' . $email . '>' ),
		array( $ics )
	);
	wp_delete_file( $ics );

	return array(
		'ok'    => true,
		'quand' => $quand,
		'email' => $email,
		'mail'  => (bool) $ok_client,
		'note'  => $r['note'],
	);
}

function cc_rdv_ics( $id, DateTimeImmutable $debut, DateTimeImmutable $fin, $lien ) {
	$utc = new DateTimeZone( 'UTC' );
	$esc = function ( $t ) {
		return str_replace( array( '\\', ';', ',', "\n" ), array( '\\\\', '\;', '\,', '\n' ), $t );
	};
	$lignes = array(
		'BEGIN:VCALENDAR',
		'VERSION:2.0',
		'PRODID:-//Conseil conjugal Enghien//Rendez-vous//FR',
		'METHOD:PUBLISH',
		'BEGIN:VEVENT',
		'UID:rdv-' . $id . '@' . wp_parse_url( home_url(), PHP_URL_HOST ),
		'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ),
		'DTSTART:' . $debut->setTimezone( $utc )->format( 'Ymd\THis\Z' ),
		'DTEND:' . $fin->setTimezone( $utc )->format( 'Ymd\THis\Z' ),
		'SUMMARY:' . $esc( 'Consultation en visio · Claude Lévy-Desruet' ),
		'LOCATION:' . $esc( $lien ),
		'URL:' . $lien,
		'DESCRIPTION:' . $esc( "Lien de connexion : {$lien}\nEn cas d’empêchement : 06 63 95 24 78" ),
		'BEGIN:VALARM',
		'TRIGGER:-PT1H',
		'ACTION:DISPLAY',
		'DESCRIPTION:' . $esc( 'Consultation en visio dans une heure' ),
		'END:VALARM',
		'END:VEVENT',
		'END:VCALENDAR',
	);
	return implode( "\r\n", $lignes ) . "\r\n";
}

/* -------------------------------------------------------------------------
 * Affichage : [cc_reservation_visio]
 * ---------------------------------------------------------------------- */

add_shortcode( 'cc_reservation_visio', 'cc_reservation_visio' );

function cc_reservation_visio() {
	$r       = cc_rdv_reglages();
	$donnees = array(
		'creneaux' => cc_rdv_creneaux(),
		'delai'    => (int) $r['delai'],
		'api'      => rest_url( 'cc/v1/rdv' ),
	);
	$duree   = (int) $r['duree'];
	$duree_t = 0 === $duree % 60 ? ( $duree / 60 ) . ' h' : $duree . ' min';

	ob_start();
	?>
	<div class="cc-resa" data-etape="1">
		<script type="application/json" id="cc-rdv-data"><?php echo wp_json_encode( $donnees ); ?></script>

		<section class="cc-rdv-etape cc-rdv-choix" aria-labelledby="cc-rdv-t1">
			<div class="cc-rdv-titre">
				<h3 id="cc-rdv-t1" tabindex="-1">Sélectionnez une date et une heure</h3>
				<p>Heure de Paris</p>
			</div>
			<div class="cc-rdv-cal" hidden>
				<div class="cc-cal-nav">
					<button type="button" class="cc-cal-prec" aria-label="Mois précédent">‹</button>
					<p class="cc-cal-mois" aria-live="polite"></p>
					<button type="button" class="cc-cal-suiv" aria-label="Mois suivant">›</button>
				</div>
				<div class="cc-cal-grille" role="group" aria-label="Choisir une date"></div>
			</div>
			<div class="cc-rdv-heures" aria-live="polite" hidden></div>
			<noscript><p>La réservation en ligne nécessite JavaScript. Vous pouvez m’appeler au <a href="tel:+33663952478">06 63 95 24 78</a>.</p></noscript>
		</section>

		<aside class="cc-rdv-details" aria-labelledby="cc-rdv-t2">
			<div class="cc-rdv-titre"><h3 id="cc-rdv-t2">Détails de la consultation</h3></div>
			<p class="cc-rdv-service">Consultation en visio</p>
			<button type="button" class="cc-rdv-plus" aria-expanded="false" aria-controls="cc-rdv-plus">Afficher plus</button>
			<ul class="cc-rdv-infos" id="cc-rdv-plus" hidden>
				<li>Durée : <?php echo esc_html( $duree_t ); ?></li>
				<li>Tarif : 70 €</li>
				<li>Seul(e), en couple ou en famille</li>
				<li>Le lien de connexion vous est envoyé par e-mail</li>
			</ul>
			<p class="cc-rdv-choisi" aria-live="polite"></p>
			<button type="button" class="cc-rdv-suivant" disabled>Suivant</button>
		</aside>

		<section class="cc-rdv-etape cc-rdv-coord" aria-labelledby="cc-rdv-t3" hidden>
			<div class="cc-rdv-titre">
				<h3 id="cc-rdv-t3" tabindex="-1">Vos coordonnées</h3>
				<button type="button" class="cc-rdv-retour">Modifier la date</button>
			</div>
			<form class="cc-form cc-rdv-form" novalidate>
				<p class="cc-notice is-error cc-rdv-erreur" role="alert" hidden></p>
				<div class="cc-field">
					<label for="cc-rdv-nom">Nom <span class="cc-req" aria-hidden="true">*</span></label>
					<input id="cc-rdv-nom" name="cc_nom" autocomplete="name" required minlength="2" maxlength="100" aria-describedby="cc-rdv-nom-err">
					<p class="cc-err" aria-live="polite" id="cc-rdv-nom-err"></p>
				</div>
				<div class="cc-field">
					<label for="cc-rdv-tel">Téléphone</label>
					<input id="cc-rdv-tel" name="cc_tel" type="tel" autocomplete="tel" inputmode="tel" maxlength="20" aria-describedby="cc-rdv-tel-err">
					<p class="cc-err" aria-live="polite" id="cc-rdv-tel-err"></p>
				</div>
				<div class="cc-field cc-full">
					<label for="cc-rdv-email">E-mail, pour recevoir le lien de la visio <span class="cc-req" aria-hidden="true">*</span></label>
					<input id="cc-rdv-email" name="cc_email" type="email" autocomplete="email" required maxlength="150" aria-describedby="cc-rdv-email-err">
					<p class="cc-err" aria-live="polite" id="cc-rdv-email-err"></p>
				</div>
				<fieldset class="cc-field cc-full cc-choice">
					<legend>Vous souhaitez consulter</legend>
					<div class="cc-choice-row">
						<?php foreach ( cc_types_consultation() as $i => $type ) : ?>
							<label><input type="radio" name="cc_type" value="<?php echo esc_attr( $type ); ?>"<?php checked( 1, $i ); ?>><span><?php echo esc_html( $type ); ?></span></label>
						<?php endforeach; ?>
					</div>
				</fieldset>
				<div class="cc-field cc-full">
					<label for="cc-rdv-message">Message (facultatif)</label>
					<textarea id="cc-rdv-message" name="cc_message" maxlength="2000" placeholder="Ce que vous souhaitez me dire avant la séance" aria-describedby="cc-rdv-message-count"></textarea>
					<p class="cc-count" id="cc-rdv-message-count" aria-live="polite">0 / 2000</p>
				</div>
				<div class="cc-hp" aria-hidden="true"><label for="cc-rdv-site">Site web</label><input id="cc-rdv-site" name="cc_site" tabindex="-1" autocomplete="off"></div>
				<div class="cc-field cc-full">
					<label class="cc-consent">
						<input id="cc-rdv-consent" type="checkbox" name="cc_consent" value="1" required aria-describedby="cc-rdv-consent-err">
						<span class="cc-box" aria-hidden="true"></span>
						<span>J’accepte que ces informations soient conservées pour gérer ce rendez-vous. Elles ne sont pas transmises à des tiers et sont effacées 3 mois après la séance. <span class="cc-req" aria-hidden="true">*</span></span>
					</label>
					<p class="cc-err" aria-live="polite" id="cc-rdv-consent-err"></p>
				</div>
				<div class="cc-full cc-submit">
					<button type="submit">Confirmer le rendez-vous</button>
					<p><span class="cc-req" aria-hidden="true">*</span> Champs obligatoires</p>
				</div>
			</form>
		</section>

		<section class="cc-rdv-etape cc-rdv-fin" aria-labelledby="cc-rdv-t4" hidden>
			<div class="cc-rdv-titre"><h3 id="cc-rdv-t4" tabindex="-1">Votre rendez-vous est réservé</h3></div>
			<div class="cc-rdv-fin-texte"></div>
		</section>
	</div>
	<?php
	return ob_get_clean();
}

/* -------------------------------------------------------------------------
 * Administration
 * ---------------------------------------------------------------------- */

add_filter(
	'manage_cc_rdv_posts_columns',
	function () {
		return array(
			'cb'       => '<input type="checkbox">',
			'title'    => 'Rendez-vous',
			'cc_quand' => 'Date',
			'cc_qui'   => 'Personne',
			'cc_lien'  => 'Visio',
		);
	}
);

add_action(
	'manage_cc_rdv_posts_custom_column',
	function ( $col, $id ) {
		if ( 'cc_quand' === $col ) {
			$d = date_create_immutable( get_post_meta( $id, 'cc_debut', true ), wp_timezone() );
			echo $d ? esc_html( cc_rdv_libelle( $d ) ) : '';
		} elseif ( 'cc_qui' === $col ) {
			$email = get_post_meta( $id, 'cc_email', true );
			$tel   = get_post_meta( $id, 'cc_tel', true );
			printf( '%s<br><a href="mailto:%s">%s</a>%s', esc_html( get_post_meta( $id, 'cc_nom', true ) . ' · ' . get_post_meta( $id, 'cc_type', true ) ), esc_attr( $email ), esc_html( $email ), $tel ? '<br>' . esc_html( $tel ) : '' );
		} elseif ( 'cc_lien' === $col ) {
			$lien = get_post_meta( $id, 'cc_lien', true );
			printf( '<a href="%s" target="_blank" rel="noopener">Rejoindre</a>', esc_url( $lien ) );
		}
	},
	10,
	2
);

/* Liste triée par date de rendez-vous, les prochains en premier. */
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() && $q->is_main_query() && 'cc_rdv' === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
			$q->set( 'meta_key', 'cc_debut' );
			$q->set( 'orderby', 'meta_value' );
			$q->set( 'order', 'ASC' );
		}
	}
);

add_action(
	'add_meta_boxes_cc_rdv',
	function () {
		add_meta_box(
			'cc_rdv_detail',
			'Détails',
			function ( $post ) {
				$m = function ( $k ) use ( $post ) {
					return get_post_meta( $post->ID, $k, true );
				};
				$d = date_create_immutable( $m( 'cc_debut' ), wp_timezone() );
				echo '<table class="form-table"><tbody>';
				foreach (
					array(
						'Date'         => $d ? cc_rdv_libelle( $d ) : '',
						'Nom'          => $m( 'cc_nom' ),
						'E-mail'       => $m( 'cc_email' ),
						'Téléphone'    => $m( 'cc_tel' ),
						'Consultation' => $m( 'cc_type' ),
						'Message'      => $m( 'cc_message' ),
					) as $label => $valeur
				) {
					printf( '<tr><th>%s</th><td>%s</td></tr>', esc_html( $label ), nl2br( esc_html( $valeur ) ) );
				}
				printf( '<tr><th>Visio</th><td><a href="%1$s" target="_blank" rel="noopener">%1$s</a></td></tr>', esc_url( $m( 'cc_lien' ) ) );
				echo '</tbody></table><p>Pour annuler, mettez ce rendez-vous à la corbeille : le créneau redevient libre. Pensez à prévenir la personne.</p>';
			},
			'cc_rdv',
			'normal',
			'high'
		);
	}
);

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'edit.php?post_type=cc_rdv', 'Réglages des rendez-vous', 'Réglages', 'manage_options', 'cc-rdv-reglages', 'cc_rdv_page_reglages' );
	}
);

add_action(
	'admin_init',
	function () {
		register_setting(
			'cc_rdv',
			'cc_rdv_reglages',
			array(
				'type'              => 'array',
				'sanitize_callback' => function ( $v ) {
					$d   = cc_rdv_defauts();
					$v   = is_array( $v ) ? $v : array();
					$out = array( 'jours' => array() );
					foreach ( $d['jours'] as $n => $x ) {
						$out['jours'][ $n ] = sanitize_text_field( $v['jours'][ $n ] ?? '' );
					}
					$out['duree']      = max( 15, min( 240, absint( $v['duree'] ?? 60 ) ) );
					$out['pause']      = min( 120, absint( $v['pause'] ?? 0 ) );
					$out['delai']      = min( 720, absint( $v['delai'] ?? 24 ) );
					$out['horizon']    = max( 7, min( 365, absint( $v['horizon'] ?? 60 ) ) );
					$out['fermetures'] = sanitize_textarea_field( $v['fermetures'] ?? '' );
					$out['lien']       = esc_url_raw( $v['lien'] ?? '' );
					$out['email']      = sanitize_email( $v['email'] ?? '' );
					$out['note']       = sanitize_textarea_field( $v['note'] ?? '' );
					return $out;
				},
			)
		);
	}
);

function cc_rdv_page_reglages() {
	$r = cc_rdv_reglages();
	$n = 'cc_rdv_reglages';
	?>
	<div class="wrap">
		<h1>Réglages des rendez-vous en visio</h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'cc_rdv' ); ?>
			<h2>Disponibilités chaque semaine</h2>
			<p>Une ou plusieurs plages par jour, par exemple <code>9:00-12:00, 14:00-18:00</code>. Laisser vide si vous ne consultez pas ce jour-là.</p>
			<table class="form-table"><tbody>
				<?php foreach ( cc_rdv_jours_noms() as $num => $nom ) : ?>
					<tr><th><label for="cc-j<?php echo (int) $num; ?>"><?php echo esc_html( ucfirst( $nom ) ); ?></label></th>
					<td><input class="regular-text" id="cc-j<?php echo (int) $num; ?>" name="<?php echo esc_attr( $n ); ?>[jours][<?php echo (int) $num; ?>]" value="<?php echo esc_attr( $r['jours'][ $num ] ); ?>"></td></tr>
				<?php endforeach; ?>
			</tbody></table>
			<h2>Séances</h2>
			<table class="form-table"><tbody>
				<tr><th><label for="cc-duree">Durée d’une séance</label></th><td><input type="number" min="15" max="240" step="5" id="cc-duree" name="<?php echo esc_attr( $n ); ?>[duree]" value="<?php echo (int) $r['duree']; ?>"> minutes</td></tr>
				<tr><th><label for="cc-pause">Pause entre deux séances</label></th><td><input type="number" min="0" max="120" step="5" id="cc-pause" name="<?php echo esc_attr( $n ); ?>[pause]" value="<?php echo (int) $r['pause']; ?>"> minutes</td></tr>
				<tr><th><label for="cc-delai">Réservable au plus tard</label></th><td><input type="number" min="0" max="720" id="cc-delai" name="<?php echo esc_attr( $n ); ?>[delai]" value="<?php echo (int) $r['delai']; ?>"> heures avant la séance</td></tr>
				<tr><th><label for="cc-horizon">Réservable jusqu’à</label></th><td><input type="number" min="7" max="365" id="cc-horizon" name="<?php echo esc_attr( $n ); ?>[horizon]" value="<?php echo (int) $r['horizon']; ?>"> jours à l’avance</td></tr>
				<tr><th><label for="cc-fermetures">Congés et jours fermés</label></th><td><textarea class="large-text" rows="4" id="cc-fermetures" name="<?php echo esc_attr( $n ); ?>[fermetures]" placeholder="2026-12-24&#10;2027-08-01 2027-08-22"><?php echo esc_textarea( $r['fermetures'] ); ?></textarea><p class="description">Une date par ligne (AAAA-MM-JJ), ou deux dates pour une période.</p></td></tr>
			</tbody></table>
			<h2>Visio et e-mails</h2>
			<table class="form-table"><tbody>
				<tr><th><label for="cc-lien">Lien de visio</label></th><td><input type="url" class="regular-text" id="cc-lien" name="<?php echo esc_attr( $n ); ?>[lien]" value="<?php echo esc_attr( $r['lien'] ); ?>" placeholder="https://meet.google.com/…"><p class="description">Votre salle de visio permanente (Google Meet, Zoom, Teams…). Laissé vide, une salle Jitsi Meet différente est créée pour chaque rendez-vous.</p></td></tr>
				<tr><th><label for="cc-email">Recevoir les réservations à</label></th><td><input type="email" class="regular-text" id="cc-email" name="<?php echo esc_attr( $n ); ?>[email]" value="<?php echo esc_attr( $r['email'] ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>"></td></tr>
				<tr><th><label for="cc-note">Précision dans l’e-mail de confirmation</label></th><td><textarea class="large-text" rows="3" id="cc-note" name="<?php echo esc_attr( $n ); ?>[note]"><?php echo esc_textarea( $r['note'] ); ?></textarea></td></tr>
			</tbody></table>
			<?php submit_button( 'Enregistrer' ); ?>
		</form>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * RGPD : suppression des rendez-vous passés depuis plus de 90 jours
 * ---------------------------------------------------------------------- */

add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'cc_rdv_menage' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'cc_rdv_menage' );
		}
	}
);

add_action(
	'cc_rdv_menage',
	function () {
		$ids = get_posts(
			array(
				'post_type'      => 'cc_rdv',
				'post_status'    => 'any',
				'posts_per_page' => 200,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => 'cc_debut',
						'value'   => wp_date( 'Y-m-d\TH:i', time() - 90 * DAY_IN_SECONDS ),
						'compare' => '<',
					),
				),
			)
		);
		foreach ( $ids as $id ) {
			wp_delete_post( $id, true );
		}
	}
);
