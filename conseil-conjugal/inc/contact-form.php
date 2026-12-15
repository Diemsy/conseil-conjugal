<?php
/**
 * Formulaire de contact : shortcode [cc_formulaire_contact] et envoi par e-mail.
 *
 * Destinataire : l'e-mail d'administration du site, modifiable avec le filtre
 * « cc_contact_destinataire ». Sur l'hébergement définitif, installer une extension
 * SMTP (par ex. WP Mail SMTP) pour fiabiliser l'envoi.
 *
 * @package conseil-conjugal
 */

defined( 'ABSPATH' ) || exit;

add_shortcode( 'cc_formulaire_contact', 'cc_formulaire_contact' );

function cc_types_consultation() {
	return array( 'Seul(e)', 'En couple', 'En famille' );
}

function cc_formulaire_contact() {
	$etat     = isset( $_GET['contact'] ) ? sanitize_key( wp_unslash( $_GET['contact'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$messages = array(
		'ok'      => array( '', 'Merci, votre demande a bien été envoyée. Je vous recontacte rapidement.' ),
		'champs'  => array( 'is-error', 'Merci d’indiquer votre nom, une adresse e-mail valide et d’accepter le traitement de vos données.' ),
		'echec'   => array( 'is-error', 'L’envoi a échoué. Vous pouvez m’appeler au 06 63 95 24 78.' ),
		'expire'  => array( 'is-error', 'La page a expiré : merci de renvoyer le formulaire.' ),
	);

	ob_start();
	?>
	<form class="cc-form" id="formulaire" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php if ( isset( $messages[ $etat ] ) ) : ?>
			<p class="cc-notice <?php echo esc_attr( $messages[ $etat ][0] ); ?>" role="status"><?php echo esc_html( $messages[ $etat ][1] ); ?></p>
		<?php endif; ?>
		<input type="hidden" name="action" value="cc_contact">
		<input type="hidden" name="cc_retour" value="<?php echo esc_url( get_permalink() ); ?>">
		<?php wp_nonce_field( 'cc_contact', 'cc_nonce' ); ?>

		<div class="cc-field">
			<label for="cc-nom">Nom <span class="cc-req" aria-hidden="true">*</span></label>
			<input id="cc-nom" name="cc_nom" autocomplete="name" required minlength="2" maxlength="100" aria-describedby="cc-nom-err">
			<p class="cc-err" aria-live="polite" id="cc-nom-err"></p>
		</div>

		<div class="cc-field">
			<label for="cc-tel">Téléphone</label>
			<input id="cc-tel" name="cc_tel" type="tel" autocomplete="tel" inputmode="tel" maxlength="20" data-cc-tel aria-describedby="cc-tel-err">
			<p class="cc-err" aria-live="polite" id="cc-tel-err"></p>
		</div>

		<div class="cc-field cc-full">
			<label for="cc-email">E-mail <span class="cc-req" aria-hidden="true">*</span></label>
			<input id="cc-email" name="cc_email" type="email" autocomplete="email" required maxlength="150" aria-describedby="cc-email-err">
			<p class="cc-err" aria-live="polite" id="cc-email-err"></p>
		</div>

		<fieldset class="cc-field cc-full cc-choice">
			<legend>Vous souhaitez consulter</legend>
			<div class="cc-choice-row">
				<?php foreach ( cc_types_consultation() as $i => $type ) : ?>
					<label><input type="radio" name="cc_type" value="<?php echo esc_attr( $type ); ?>"<?php checked( 0, $i ); ?>><span><?php echo esc_html( $type ); ?></span></label>
				<?php endforeach; ?>
			</div>
		</fieldset>

		<div class="cc-field cc-full">
			<label for="cc-message">Message</label>
			<textarea id="cc-message" name="cc_message" maxlength="2000" placeholder="Quelques mots sur votre demande et vos disponibilités" aria-describedby="cc-message-count"></textarea>
			<p class="cc-count" id="cc-message-count" aria-live="polite">0 / 2000</p>
		</div>

		<div class="cc-hp" aria-hidden="true"><label for="cc-site">Site web</label><input id="cc-site" name="cc_site" tabindex="-1" autocomplete="off"></div>

		<div class="cc-field cc-full">
			<label class="cc-consent">
				<input id="cc-consent" type="checkbox" name="cc_consent" value="1" required aria-describedby="cc-consent-err">
				<span class="cc-box" aria-hidden="true"></span>
				<span>J’accepte que ces informations soient utilisées pour me recontacter. Elles ne sont ni conservées sur le site ni transmises à des tiers. <span class="cc-req" aria-hidden="true">*</span></span>
			</label>
			<p class="cc-err" aria-live="polite" id="cc-consent-err"></p>
		</div>

		<div class="cc-full cc-submit">
			<button type="submit">Envoyer ma demande</button>
			<p><span class="cc-req" aria-hidden="true">*</span> Champs obligatoires</p>
		</div>
	</form>
	<?php
	return ob_get_clean();
}

add_action( 'admin_post_nopriv_cc_contact', 'cc_traiter_contact' );
add_action( 'admin_post_cc_contact', 'cc_traiter_contact' );

function cc_traiter_contact() {
	$retour = isset( $_POST['cc_retour'] ) ? esc_url_raw( wp_unslash( $_POST['cc_retour'] ) ) : '';
	$retour = wp_validate_redirect( $retour, home_url( '/' ) );
	$aller  = function ( $etat ) use ( $retour ) {
		wp_safe_redirect( add_query_arg( 'contact', $etat, $retour ) . '#formulaire' );
		exit;
	};

	if ( ! isset( $_POST['cc_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['cc_nonce'] ) ), 'cc_contact' ) ) {
		$aller( 'expire' );
	}

	// Piège à robots : champ invisible rempli = envoi ignoré en silence.
	if ( ! empty( $_POST['cc_site'] ) ) {
		$aller( 'ok' );
	}

	$nom     = sanitize_text_field( wp_unslash( $_POST['cc_nom'] ?? '' ) );
	$tel     = sanitize_text_field( wp_unslash( $_POST['cc_tel'] ?? '' ) );
	$email   = sanitize_email( wp_unslash( $_POST['cc_email'] ?? '' ) );
	$type    = sanitize_text_field( wp_unslash( $_POST['cc_type'] ?? '' ) );
	$type    = in_array( $type, cc_types_consultation(), true ) ? $type : 'Non précisé';
	$message = sanitize_textarea_field( wp_unslash( $_POST['cc_message'] ?? '' ) );
	$consent = ! empty( $_POST['cc_consent'] );

	$tel_ok = '' === $tel || preg_match( '/^\+?[0-9 .()-]{9,20}$/', $tel );
	if ( mb_strlen( $nom ) < 2 || ! is_email( $email ) || ! $tel_ok || ! $consent ) {
		$aller( 'champs' );
	}

	$destinataire = apply_filters( 'cc_contact_destinataire', get_option( 'admin_email' ) );
	$sujet        = sprintf( 'Demande de rendez-vous : %s', $nom );
	$corps        = sprintf(
		"Nom : %s\nTéléphone : %s\nE-mail : %s\nConsultation : %s\n\nMessage :\n%s\n",
		$nom,
		$tel ? $tel : 'non indiqué',
		$email,
		$type,
		$message ? $message : '(aucun message)'
	);
	$entetes      = array( 'Reply-To: ' . $nom . ' <' . $email . '>' );

	$aller( wp_mail( $destinataire, $sujet, $corps, $entetes ) ? 'ok' : 'echec' );
}
