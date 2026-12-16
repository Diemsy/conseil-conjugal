<?php
/**
 * Référencement : titres et descriptions par page, partage sur les réseaux sociaux,
 * données structurées (rich snippets) et nettoyage du plan du site.
 *
 * Tout se désactive seul si une extension SEO (Yoast, Rank Math, AIOSEO, SEOPress) est installée,
 * pour éviter les doublons.
 *
 * Note : la balise « meta keywords » n'est volontairement pas utilisée. Google l'ignore depuis 2009
 * et Bing la traite comme un signal de suroptimisation.
 *
 * @package conseil-conjugal
 */

defined( 'ABSPATH' ) || exit;

function cc_seo_extension_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}

/**
 * Coordonnées du cabinet, utilisées par les données structurées.
 */
function cc_cabinet() {
	return array(
		'nom'       => 'Claude Lévy-Desruet, conseillère conjugale et familiale',
		'telephone' => '+33663952478',
		'email'     => 'claude.levydesruet@gmail.com',
		'rue'       => 'Résidence Nathalie, Bât. A, 60 rue de La Coussaye',
		'cp'        => '95880',
		'ville'     => 'Enghien-les-Bains',
		'region'    => 'Val-d’Oise',
		'lat'       => 48.963071,
		'lng'       => 2.306539,
		'tarif'     => '70',
		// Communes desservies : Enghien et ses voisines, puis Paris et l'Île-de-France (visio).
		'zone'      => array( 'Enghien-les-Bains', 'Montmorency', 'Saint-Gratien', 'Soisy-sous-Montmorency', 'Deuil-la-Barre', 'Épinay-sur-Seine', 'Eaubonne', 'Ermont', 'Sannois', 'Argenteuil', 'Groslay', 'Montmagny', 'Paris' ),
		// À compléter : lien de la fiche Google Business Profile, Doctolib, annuaire ANCCEF…
		'profils'   => array(),
	);
}

/**
 * Titre (onglet et Google, 60 caractères environ) et description (155 caractères environ) par page.
 */
function cc_seo_pages() {
	return array(
		'accueil'             => array(
			'Thérapie de couple à Enghien-les-Bains | Claude Lévy-Desruet',
			'Thérapie de couple à Enghien-les-Bains (95) : conseillère conjugale et familiale, je vous aide à apaiser les tensions et à retrouver le dialogue. Cabinet ou visio.',
		),
		'pourquoi-consulter'  => array(
			'Crise de couple : pourquoi consulter ? | Enghien-les-Bains',
			'Crise de couple, infidélité, séparation, conflits familiaux : un conseil conjugal et familial à Enghien-les-Bains, près de Montmorency et de Paris, pour en sortir.',
		),
		'les-seances'         => array(
			'Séances et tarifs, cabinet ou visio | Conseil conjugal Enghien',
			'Séances de conseil conjugal d’une heure, en couple ou seul(e), au cabinet d’Enghien-les-Bains (Val-d’Oise) ou en visioconférence. 70 € la séance, sans engagement.',
		),
		'qui-suis-je'         => array(
			'Claude Lévy-Desruet, conseillère conjugale | Enghien-les-Bains',
			'Conseillère conjugale et familiale à Enghien-les-Bains depuis 9 ans, membre de l’ANCCEF, après vingt ans dans la protection de l’enfance. Écoute sans jugement.',
		),
		'prendre-rendez-vous' => array(
			'Prendre rendez-vous | Conseillère conjugale à Enghien-les-Bains',
			'Réservez en ligne une consultation en visio, ou prenez rendez-vous au cabinet d’Enghien-les-Bains (95880), ligne H depuis Paris Gare du Nord : 06 63 95 24 78.',
		),
	);
}

/** Slug de la page affichée, ou « accueil » pour la page d'accueil. */
function cc_seo_slug() {
	if ( is_front_page() ) {
		return 'accueil';
	}
	return is_page() ? get_post_field( 'post_name', get_queried_object_id() ) : '';
}

/** Description de la page : celle du tableau ci-dessus, sinon le chapeau (extrait) de la page. */
function cc_seo_description() {
	$pages = cc_seo_pages();
	$slug  = cc_seo_slug();
	if ( isset( $pages[ $slug ] ) ) {
		return $pages[ $slug ][1];
	}
	if ( is_singular() ) {
		return trim( wp_strip_all_tags( get_post_field( 'post_excerpt', get_queried_object_id() ) ) );
	}
	return get_bloginfo( 'description' );
}

/* Langue du site : le contenu est en français, même si l'administration est en anglais. */
add_filter(
	'language_attributes',
	function ( $attrs ) {
		if ( is_admin() || 0 === strpos( get_locale(), 'fr' ) ) {
			return $attrs;
		}
		return preg_replace( '/lang="[^"]*"/', 'lang="fr-FR"', $attrs );
	}
);

if ( cc_seo_extension_active() ) {
	return;
}

/* Titres : le titre complet du tableau remplace « Page | Site ». */
add_filter(
	'pre_get_document_title',
	function ( $title ) {
		$pages = cc_seo_pages();
		$slug  = cc_seo_slug();
		return isset( $pages[ $slug ] ) ? $pages[ $slug ][0] : $title;
	}
);

add_filter(
	'document_title_separator',
	function () {
		return '|';
	}
);

/* Mentions légales et pages techniques : hors de Google. */
add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( is_page( 'mentions-legales' ) || is_search() || is_404() || is_author() ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}
);

/* Plan du site (wp-sitemap.xml) : seulement les pages, ni auteurs ni catégories. */
add_filter(
	'wp_sitemaps_add_provider',
	function ( $provider, $name ) {
		return in_array( $name, array( 'users', 'taxonomies' ), true ) ? false : $provider;
	},
	10,
	2
);
add_filter(
	'wp_sitemaps_posts_query_args',
	function ( $args, $post_type ) {
		if ( 'page' === $post_type ) {
			$legal = get_page_by_path( 'mentions-legales' );
			if ( $legal ) {
				$args['post__not_in'] = array( $legal->ID );
			}
		}
		return $args;
	},
	10,
	2
);

/* Description, partage (Facebook, WhatsApp, LinkedIn…) et cartes X/Twitter. */
add_action(
	'wp_head',
	function () {
		$description = cc_seo_description();
		$title       = wp_get_document_title();
		$url         = is_front_page() ? home_url( '/' ) : ( is_singular() ? get_permalink() : home_url( add_query_arg( array() ) ) );
		$image       = get_theme_file_uri( 'assets/images/partage.jpg' );

		$tags = array(
			array( 'name', 'description', $description ),
			array( 'property', 'og:locale', 'fr_FR' ),
			array( 'property', 'og:type', is_front_page() ? 'website' : 'article' ),
			array( 'property', 'og:site_name', get_bloginfo( 'name' ) ),
			array( 'property', 'og:title', $title ),
			array( 'property', 'og:description', $description ),
			array( 'property', 'og:url', $url ),
			array( 'property', 'og:image', $image ),
			array( 'property', 'og:image:width', '1200' ),
			array( 'property', 'og:image:height', '630' ),
			array( 'property', 'og:image:alt', 'Thérapie de couple à Enghien-les-Bains, Claude Lévy-Desruet' ),
			array( 'name', 'twitter:card', 'summary_large_image' ),
			array( 'name', 'geo.region', 'FR-95' ),
			array( 'name', 'geo.placename', 'Enghien-les-Bains' ),
		);
		foreach ( $tags as $t ) {
			if ( '' !== $t[2] ) {
				printf( "<meta %s=\"%s\" content=\"%s\">\n", $t[0], esc_attr( $t[1] ), esc_attr( $t[2] ) );
			}
		}
	},
	1
);

/* Données structurées (schema.org) : cabinet, conseillère, site, page et fil d'Ariane. */
add_action(
	'wp_head',
	function () {
		if ( ! is_singular() && ! is_front_page() ) {
			return;
		}
		$c       = cc_cabinet();
		$home    = home_url( '/' );
		$url     = is_front_page() ? $home : get_permalink();
		$cabinet = $home . '#cabinet';
		$person  = $home . '#claude';
		$website = $home . '#site';
		$zone    = array_map(
			function ( $ville ) {
				return array( '@type' => 'City', 'name' => $ville );
			},
			$c['zone']
		);
		$zone[]  = array( '@type' => 'AdministrativeArea', 'name' => 'Val-d’Oise' );
		$zone[]  = array( '@type' => 'AdministrativeArea', 'name' => 'Île-de-France' );

		$graph = array(
			array(
				'@type'      => 'WebSite',
				'@id'        => $website,
				'url'        => $home,
				'name'       => get_bloginfo( 'name' ),
				'inLanguage' => 'fr-FR',
				'publisher'  => array( '@id' => $cabinet ),
			),
			array(
				'@type'              => array( 'ProfessionalService', 'LocalBusiness' ),
				'@id'                => $cabinet,
				'name'               => $c['nom'],
				'description'        => 'Thérapie de couple, conseil conjugal et familial à Enghien-les-Bains (Val-d’Oise), près de Paris : au cabinet ou en visioconférence.',
				'url'                => $home,
				'telephone'          => $c['telephone'],
				'email'              => $c['email'],
				'image'              => get_theme_file_uri( 'assets/images/partage.jpg' ),
				'priceRange'         => $c['tarif'] . ' €',
				'currenciesAccepted' => 'EUR',
				'address'            => array(
					'@type'           => 'PostalAddress',
					'streetAddress'   => $c['rue'],
					'postalCode'      => $c['cp'],
					'addressLocality' => $c['ville'],
					'addressRegion'   => $c['region'],
					'addressCountry'  => 'FR',
				),
				'geo'                => array(
					'@type'     => 'GeoCoordinates',
					'latitude'  => $c['lat'],
					'longitude' => $c['lng'],
				),
				'hasMap'             => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $c['rue'] . ', ' . $c['cp'] . ' ' . $c['ville'] ),
				'areaServed'         => $zone,
				'knowsLanguage'      => 'fr',
				'founder'            => array( '@id' => $person ),
				'employee'           => array( '@id' => $person ),
				'makesOffer'         => array(
					array(
						'@type'         => 'Offer',
						'name'          => 'Séance de thérapie de couple (1 heure)',
						'price'         => $c['tarif'],
						'priceCurrency' => 'EUR',
						'url'           => cc_page_url( 'les-seances' ),
						'itemOffered'   => array(
							'@type'       => 'Service',
							'name'        => 'Thérapie de couple et conseil conjugal',
							'serviceType' => 'Conseil conjugal et familial',
							'areaServed'  => 'Enghien-les-Bains, Val-d’Oise, Île-de-France',
						),
					),
					array(
						'@type'         => 'Offer',
						'name'          => 'Consultation en visioconférence (1 heure)',
						'price'         => $c['tarif'],
						'priceCurrency' => 'EUR',
						'url'           => cc_page_url( 'les-seances' ),
					),
				),
			),
			array(
				'@type'      => 'Person',
				'@id'        => $person,
				'name'       => 'Claude Lévy-Desruet',
				'jobTitle'   => 'Conseillère conjugale et familiale',
				'worksFor'   => array( '@id' => $cabinet ),
				'url'        => cc_page_url( 'qui-suis-je' ),
				'memberOf'   => array(
					'@type' => 'Organization',
					'name'  => 'ANCCEF, Association nationale des conseillers conjugaux et familiaux',
				),
				'knowsAbout' => array( 'Thérapie de couple', 'Conseil conjugal', 'Communication dans le couple', 'Séparation', 'Infidélité' ),
				'workLocation' => array( '@id' => $cabinet ),
			),
		);

		if ( $c['profils'] ) {
			$graph[1]['sameAs'] = array_values( $c['profils'] );
		}

		$page = array(
			'@type'       => 'WebPage',
			'@id'         => $url . '#page',
			'url'         => $url,
			'name'        => wp_get_document_title(),
			'description' => cc_seo_description(),
			'inLanguage'  => 'fr-FR',
			'isPartOf'    => array( '@id' => $website ),
			'about'       => array( '@id' => $cabinet ),
		);
		if ( is_page( 'qui-suis-je' ) ) {
			$page['@type']      = array( 'WebPage', 'ProfilePage' );
			$page['mainEntity'] = array( '@id' => $person );
		} elseif ( is_page( 'prendre-rendez-vous' ) ) {
			$page['@type']           = array( 'WebPage', 'ContactPage' );
			$page['potentialAction'] = array(
				'@type'  => 'ReserveAction',
				'name'   => 'Réserver une consultation en visio',
				'target' => array(
					'@type'          => 'EntryPoint',
					'urlTemplate'    => $url . '#reservation',
					'actionPlatform' => array( 'https://schema.org/DesktopWebPlatform', 'https://schema.org/MobileWebPlatform' ),
				),
			);
		}

		if ( ! is_front_page() ) {
			$page['breadcrumb'] = array( '@id' => $url . '#ariane' );
			$graph[]            = array(
				'@type'           => 'BreadcrumbList',
				'@id'             => $url . '#ariane',
				'itemListElement' => array(
					array(
						'@type'    => 'ListItem',
						'position' => 1,
						'name'     => 'Accueil',
						'item'     => $home,
					),
					array(
						'@type'    => 'ListItem',
						'position' => 2,
						'name'     => get_the_title(),
						'item'     => $url,
					),
				),
			);
		}
		$graph[] = $page;

		echo '<script type="application/ld+json">' . wp_json_encode(
			array(
				'@context' => 'https://schema.org',
				'@graph'   => $graph,
			),
			JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
		) . "</script>\n";
	}
);
