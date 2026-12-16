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
<h2 class="wp-block-heading has-text-align-center">Prendre rendez-vous</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center">Vous pouvez me contacter directement pour un premier échange, au cabinet d’Enghien-les-Bains ou en visio.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="tel:+33663952478">Appeler le 06 63 95 24 78</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( cc_page_url( 'prendre-rendez-vous' ) . '#reservation' ); ?>">Réserver en visio</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( cc_page_url( 'prendre-rendez-vous' ) . '#formulaire' ); ?>">Écrire un message</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->

<!-- wp:paragraph {"align":"center","className":"cc-cta-note"} -->
<p class="has-text-align-center cc-cta-note">Je suis à votre écoute pour vous accompagner dans cette étape importante de votre vie.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
