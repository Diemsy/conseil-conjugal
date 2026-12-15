<?php
/**
 * Title: Page d'accueil
 * Slug: conseil-conjugal/accueil
 * Categories: conseil-conjugal
 * Description: Contenu complet de la page d'accueil, centrée sur la thérapie de couple.
 * Post Types: page
 */
?>
<!-- wp:group {"align":"full","className":"cc-hero","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull cc-hero"><!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading"><span class="cc-kicker">Thérapie de couple à Enghien-les-Bains</span> Retrouver le dialogue, dépasser la crise, reconstruire votre relation</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"cc-hero-lead"} -->
<p class="cc-hero-lead">Conseillère conjugale et familiale, je vous reçois en couple, mais aussi seul(e) ou en famille, au cabinet d’Enghien-les-Bains, près de Paris, ou en visioconférence.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( cc_page_url( 'prendre-rendez-vous' ) ); ?>">Prendre rendez-vous</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( cc_page_url( 'pourquoi-consulter' ) ); ?>">Pourquoi consulter ?</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"cc-band","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull cc-band"><!-- wp:columns {"className":"cc-signs-wrap"} -->
<div class="wp-block-columns cc-signs-wrap"><!-- wp:column {"width":"50%"} -->
<div class="wp-block-column" style="flex-basis:50%"><!-- wp:heading -->
<h2 class="wp-block-heading">Vous traversez une période difficile dans votre couple ?</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"cc-lead"} -->
<p class="cc-lead">Vous avez l’impression de ne plus vous comprendre, de vous éloigner, ou de tourner en rond dans les mêmes conflits ?</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"cc-reassure"} -->
<p class="cc-reassure">Vous n’êtes pas seuls.<br>Et il est possible de retrouver un chemin.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"width":"50%"} -->
<div class="wp-block-column" style="flex-basis:50%"><!-- wp:paragraph {"className":"cc-signs-intro"} -->
<p class="cc-signs-intro">Peut-être que :</p>
<!-- /wp:paragraph -->

<!-- wp:list {"className":"cc-signs"} -->
<ul class="wp-block-list cc-signs"><!-- wp:list-item -->
<li>la communication est devenue tendue, ou inexistante</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>la confiance est fragilisée</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>vous envisagez une séparation, sans en être certains</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>une infidélité ou une blessure a bouleversé votre relation</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<?php require __DIR__ . '/temoignages.php'; ?>

<!-- wp:group {"align":"full","className":"cc-band cc-sable","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull cc-band cc-sable"><!-- wp:heading -->
<h2 class="wp-block-heading">Découvrir</h2>
<!-- /wp:heading -->

<!-- wp:group {"className":"cc-teasers","layout":{"type":"grid","columnCount":3,"minimumColumnWidth":null}} -->
<div class="wp-block-group cc-teasers"><!-- wp:group {"className":"cc-card cc-teaser","layout":{"type":"default"}} -->
<div class="wp-block-group cc-card cc-teaser"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><a href="<?php echo esc_url( cc_page_url( 'pourquoi-consulter' ) ); ?>">Pourquoi consulter</a></h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Consulter, ce n’est pas un échec : apaiser les tensions, rétablir le dialogue, comprendre ce qui se joue.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"cc-more"} -->
<p class="cc-more"><a href="<?php echo esc_url( cc_page_url( 'pourquoi-consulter' ) ); ?>">Lire la suite<span class="cc-sr"> : Pourquoi consulter</span></a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"cc-card cc-teaser","layout":{"type":"default"}} -->
<div class="wp-block-group cc-card cc-teaser"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><a href="<?php echo esc_url( cc_page_url( 'les-seances' ) ); ?>">Les séances</a></h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Une heure, seul(e) ou en couple, au cabinet d’Enghien-les-Bains ou en visio. 70 € la séance.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"cc-more"} -->
<p class="cc-more"><a href="<?php echo esc_url( cc_page_url( 'les-seances' ) ); ?>">Lire la suite<span class="cc-sr"> : Les séances</span></a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"cc-card cc-teaser","layout":{"type":"default"}} -->
<div class="wp-block-group cc-card cc-teaser"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><a href="<?php echo esc_url( cc_page_url( 'qui-suis-je' ) ); ?>">Qui suis-je</a></h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Conseillère conjugale et familiale depuis 9 ans, après vingt ans dans la protection de l’enfance.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"cc-more"} -->
<p class="cc-more"><a href="<?php echo esc_url( cc_page_url( 'qui-suis-je' ) ); ?>">Lire la suite<span class="cc-sr"> : Qui suis-je</span></a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<?php require __DIR__ . '/cta.php'; ?>
