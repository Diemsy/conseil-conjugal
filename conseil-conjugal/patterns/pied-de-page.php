<?php
/**
 * Title: Pied de page
 * Slug: conseil-conjugal/pied-de-page
 * Categories: footer
 * Block Types: core/template-part/footer
 * Inserter: no
 */
?>
<!-- wp:group {"align":"full","className":"cc-footer","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull cc-footer"><!-- wp:group {"className":"cc-footer-in","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"}} -->
<div class="wp-block-group cc-footer-in"><!-- wp:paragraph -->
<p>© <?php echo esc_html( gmdate( 'Y' ) ); ?> Claude Lévy-Desruet · Conseillère conjugale et familiale à Enghien-les-Bains (Val-d’Oise), près de Paris</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="<?php echo esc_url( cc_page_url( 'prendre-rendez-vous' ) ); ?>">Contact</a> · <a href="<?php echo esc_url( cc_page_url( 'mentions-legales' ) ); ?>">Mentions légales</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
