<?php
/**
 * Title: Témoignages (avis Google)
 * Slug: conseil-conjugal/temoignages
 * Categories: conseil-conjugal, testimonials
 * Description: Note Google et carrousel d'avis, repris mot pour mot.
 */
$cc_avis_url = 'https://www.google.com/search?q=Claude+L%C3%A9vy-Desruet+Conseil+conjugal+et+familial+avis';
$cc_avis     = array(
	array( 'L. R.', 5, 'octobre 2021', 'Mme Lévy nous suit mon conjoint et moi depuis 2 ans et nous a beaucoup aidé à remettre les choses au clair dans notre couple. Elle sait calmer les tensions en mettant en avant le positif de chacun. Elle sait démêler les noeuds sans froisser l’un ou l’autre ! Un grand merci' ),
	array( 'N. L.', 4, 'janvier 2020', 'Je recommande vraiment Madame Lévy comme conseillère conjugale. En quelques séances, elle nous a aidés avec mon compagnon à mieux communiquer et à nous respecter. La vie à la maison est plus sereine et les enfants le ressentent aussi. Merci Madame Lévy pour votre écoute et votre aide.' ),
	array( 'T. C.', 5, 'décembre 2019', 'Ma femme a inititié la démarche de prendre rendez-vous avec Mme Levy. J\'y suis allé et l\'accueil et le professionalisme de mme levy m\'ont convaincu dans cet accompagnement. Apres 3 mois de consultations, nous voyons de réelles améliorations dans notre couple. Je recommande à 100% !' ),
	array( 'L. E.', 5, 'janvier 2024', 'Je recommande Mme Lévy pour son écoute bienveillante, son professionnalisme et son humanité. Son regard pertinent et éclairant sur mon couple m\'a apporté un grand soutien dans un moment difficile à traverser.' ),
	array( 'M.-F. Y.', 5, 'décembre 2020', 'Je recommande grandement Madame Lévy comme conseillère conjugale et familiale. Elle est accueillante et à l\'écoute ; grâce à son professionnalisme, j\'ai pu faire le point sur ma situation personnelle, dépasser mes appréhensions et progresser sur mes freins afin de percevoir l\'avenir plus sereinement. Merci beaucoup !' ),
	array( 'M. L. M.', 5, 'mars 2020', 'Personne très bienveillante, à l\'écoute et très professionnelle.Je recommande vivement' ),
	array( 'M. M.', 5, 'octobre 2021', 'Je suis allée voir Madame Lévy-Desruet pour lui poser quelques questions par apport au mémoire que je suis en train de rédiger dans le cadre de mes études. Elle est très à l\'écoute et m\'a soutenu dans ma démarche de recherche. C\'est une professionnelle passionnée par son métier, disponible et qui a beaucoup d\'expérience.' ),
);
?>
<!-- wp:group {"align":"full","className":"cc-band cc-ciel cc-temo","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull cc-band cc-ciel cc-temo"><!-- wp:group {"className":"cc-temo-hd","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"}} -->
<div class="wp-block-group cc-temo-hd"><!-- wp:heading -->
<h2 class="wp-block-heading">Ils m’ont fait confiance</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"cc-score"} -->
<p class="cc-score"><a href="<?php echo esc_url( $cc_avis_url ); ?>"><strong>4,9</strong><span><span class="cc-stars">★★★★★</span>9 avis sur Google</span></a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"cc-temo-track","layout":{"type":"default"}} -->
<div class="wp-block-group cc-temo-track"><?php foreach ( $cc_avis as $a ) : ?><!-- wp:quote {"className":"cc-avis"} -->
<blockquote class="wp-block-quote cc-avis"><!-- wp:paragraph {"className":"cc-stars"} -->
<p class="cc-stars"><?php echo str_repeat( '★', $a[1] ); ?><?php if ( $a[1] < 5 ) : ?><span><?php echo str_repeat( '★', 5 - $a[1] ); ?></span><?php endif; ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><?php echo esc_html( $a[3] ); ?></p>
<!-- /wp:paragraph --><cite><?php echo esc_html( $a[0] . ' · visite en ' . $a[2] ); ?></cite></blockquote>
<!-- /wp:quote -->

<?php endforeach; ?></div>
<!-- /wp:group -->

<!-- wp:group {"className":"cc-temo-ctl","layout":{"type":"default"}} -->
<div class="wp-block-group cc-temo-ctl"><!-- wp:paragraph -->
<p><a href="<?php echo esc_url( $cc_avis_url ); ?>">Lire tous les avis sur Google</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
