<?php
/**
 * Référencement de base : titre de la page d'accueil, description et fiche « cabinet » pour Google.
 *
 * Tout se désactive seul si une extension SEO (Yoast, Rank Math, AIOSEO, SEOPress) est installée.
 *
 * @package conseil-conjugal
 */

defined( 'ABSPATH' ) || exit;

function cc_seo_extension_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}

/* Titre de l'onglet et de Google sur l'accueil : le mot-clé d'abord, le nom ensuite. */
add_filter(
	'document_title_parts',
	function ( $parts ) {
		if ( is_front_page() && ! cc_seo_extension_active() ) {
			$parts = array(
				'title' => 'Thérapie de couple à Enghien-les-Bains',
				'site'  => get_bloginfo( 'name' ),
			);
		}
		return $parts;
	}
);

add_filter(
	'document_title_separator',
	function () {
		return '|';
	}
);

/* Description : le « chapeau » (extrait) de chaque page. */
add_action(
	'wp_head',
	function () {
		if ( cc_seo_extension_active() || ! is_singular() ) {
			return;
		}
		$description = trim( wp_strip_all_tags( get_post_field( 'post_excerpt', get_queried_object_id() ) ) );
		if ( '' !== $description ) {
			printf( "<meta name=\"description\" content=\"%s\">\n", esc_attr( $description ) );
		}
	},
	1
);

/* Fiche du cabinet pour Google (données structurées), sur l'accueil seulement. */
add_action(
	'wp_head',
	function () {
		if ( cc_seo_extension_active() || ! is_front_page() ) {
			return;
		}
		$data = array(
			'@context'    => 'https://schema.org',
			'@type'       => 'ProfessionalService',
			'name'        => 'Claude Lévy-Desruet, conseillère conjugale et familiale',
			'description' => 'Thérapie de couple et conseil conjugal et familial à Enghien-les-Bains (Val-d’Oise), au cabinet ou en visioconférence.',
			'url'         => home_url( '/' ),
			'telephone'   => '+33663952478',
			'priceRange'  => '70 € la séance',
			'address'     => array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => 'Résidence Nathalie, Bât. A, 60 rue de La Coussaye',
				'postalCode'      => '95880',
				'addressLocality' => 'Enghien-les-Bains',
				'addressRegion'   => 'Val-d’Oise',
				'addressCountry'  => 'FR',
			),
			'areaServed'  => array( 'Enghien-les-Bains', 'Val-d’Oise', 'Île-de-France' ),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";
	}
);
