<?php
/**
 * Title: Page d'accueil
 * Slug: conseil-conjugal/accueil
 * Categories: conseil-conjugal
 * Description: Contenu complet de la page d'accueil.
 * Post Types: page
 */
?>
<!-- wp:group {"align":"full","className":"cc-hero","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull cc-hero"><!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Retrouver le chemin du dialogue</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"cc-hero-lead"} -->
<p class="cc-hero-lead">Un espace d’écoute confidentiel pour les personnes seules, les couples et les familles.</p>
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
<div class="wp-block-group alignfull cc-band"><!-- wp:columns {"verticalAlignment":"center","className":"cc-intro"} -->
<div class="wp-block-columns are-vertically-aligned-center cc-intro"><!-- wp:column {"verticalAlignment":"center","width":"56%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:56%"><!-- wp:heading -->
<h2 class="wp-block-heading">Le conseil conjugal et familial</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"cc-lead"} -->
<p class="cc-lead">J’accompagne les personnes seules, les couples et les familles lors des moments importants de leur vie : grossesse, deuil, chômage, maladie, IVG, handicap, séparation.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Mon outil principal est l’écoute. Je vous offre un espace de réflexion, dans un climat bienveillant et confidentiel, pour vous aider à mettre des mots sur ce que vous vivez et à mobiliser vos propres ressources.</p>
<!-- /wp:paragraph -->

<!-- wp:quote {"className":"cc-citation"} -->
<blockquote class="wp-block-quote cc-citation"><!-- wp:paragraph -->
<p>« Le conseil conjugal et familial, un moment à part, une halte dans une longue marche quand l’usure de la route se fait sentir, l’oasis quand l’eau se fait rare. »</p>
<!-- /wp:paragraph --><cite>Albert Moyne</cite></blockquote>
<!-- /wp:quote --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"44%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:44%"><!-- wp:image {"sizeSlug":"full","linkDestination":"none","className":"cc-portrait"} -->
<figure class="wp-block-image size-full cc-portrait"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/portrait.svg' ) ); ?>" alt="Claude Lévy-Desruet, conseillère conjugale et familiale"/></figure>
<!-- /wp:image --></div>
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
<p>Crise de couple, conflits familiaux, moments de vie difficiles : les situations que j’accompagne.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"cc-more"} -->
<p class="cc-more"><a href="<?php echo esc_url( cc_page_url( 'pourquoi-consulter' ) ); ?>">Lire la suite</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"cc-card cc-teaser","layout":{"type":"default"}} -->
<div class="wp-block-group cc-card cc-teaser"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><a href="<?php echo esc_url( cc_page_url( 'les-seances' ) ); ?>">Les séances</a></h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Un entretien d’une heure, seul(e) ou en couple, sans engagement de durée. 70 € la séance.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"cc-more"} -->
<p class="cc-more"><a href="<?php echo esc_url( cc_page_url( 'les-seances' ) ); ?>">Lire la suite</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"cc-card cc-teaser","layout":{"type":"default"}} -->
<div class="wp-block-group cc-card cc-teaser"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><a href="<?php echo esc_url( cc_page_url( 'qui-suis-je' ) ); ?>">Qui suis-je</a></h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Plus de vingt ans dans la protection de l’enfance, formée à l’écoute, membre de l’ANCCEF.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"cc-more"} -->
<p class="cc-more"><a href="<?php echo esc_url( cc_page_url( 'qui-suis-je' ) ); ?>">Lire la suite</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<?php require __DIR__ . '/cta.php'; ?>
