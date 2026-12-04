<?php
/**
 * Title: Appel à prendre rendez-vous
 * Slug: conseil-conjugal/cta
 * Categories: conseil-conjugal
 * Description: Bande centrée avec un bouton vers la page Prendre RDV.
 */
?>
<!-- wp:group {"align":"full","className":"cc-band cc-cta","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull cc-band cc-cta"><!-- wp:heading {"textAlign":"center"} -->
<h2 class="wp-block-heading has-text-align-center">Envie d’en parler ?</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center">Les consultations ont lieu sur rendez-vous, au cabinet d’Enghien-les-Bains.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( cc_page_url( 'prendre-rendez-vous' ) ); ?>">Prendre rendez-vous</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->
