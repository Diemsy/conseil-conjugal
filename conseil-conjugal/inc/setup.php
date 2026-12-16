<?php
/**
 * Création des pages du site, de la page d'accueil et du menu à l'activation du thème.
 *
 * @package conseil-conjugal
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pages créées par le thème : slug => titre, composition, chapeau, ordre.
 */
function cc_pages() {
	return array(
		'accueil'             => array( 'Accueil', 'accueil', 'Thérapie de couple à Enghien-les-Bains : conseillère conjugale et familiale, je vous aide à apaiser les tensions et à retrouver le dialogue. Au cabinet ou en visio.', 0 ),
		'pourquoi-consulter'  => array( 'Pourquoi consulter', 'pourquoi-consulter', 'Le conseil conjugal et familial offre un espace d’écoute aux personnes seules, aux couples et aux familles.', 1 ),
		'les-seances'         => array( 'Les séances', 'seances', 'Comment se déroulent les entretiens, et ce que je vous propose.', 2 ),
		'qui-suis-je'         => array( 'Qui suis-je', 'qui-suis-je', 'Claude Lévy-Desruet, conseillère conjugale et familiale à Enghien-les-Bains.', 3 ),
		'prendre-rendez-vous' => array( 'Prendre RDV', 'prendre-rendez-vous', 'Réservez une consultation en visio en ligne, appelez-moi ou laissez un message pour un rendez-vous au cabinet.', 4 ),
		'mentions-legales'    => array( 'Mentions légales', 'mentions-legales', 'Informations légales et protection de vos données.', 20 ),
	);
}

/**
 * Adresse d'une page du site par son slug, même avant sa création.
 */
function cc_page_url( $slug ) {
	$page = get_page_by_path( $slug );
	if ( $page && 'publish' === $page->post_status ) {
		return (int) get_option( 'page_on_front' ) === $page->ID ? home_url( '/' ) : get_permalink( $page );
	}
	return 'accueil' === $slug ? home_url( '/' ) : home_url( '/' . $slug . '/' );
}

/**
 * Contenu d'une composition du thème, rendu au moment de l'appel.
 */
function cc_pattern_content( $file ) {
	$path = get_theme_file_path( 'patterns/' . $file . '.php' );
	if ( ! file_exists( $path ) ) {
		return '';
	}
	ob_start();
	include $path;
	return trim( ob_get_clean() );
}

/**
 * Crée les pages manquantes (sans toucher à celles qui existent), puis la page d'accueil et le menu.
 */
function cc_installer_site() {
	update_option( 'cc_site_installe', CC_VERSION );

	// Contenu de démonstration de WordPress (« Hello world! », « Sample Page ») : à la corbeille s'il n'a pas été modifié,
	// pour qu'il n'apparaisse ni sur Google ni dans le plan du site.
	foreach ( array( array( 'hello-world', 'post' ), array( 'sample-page', 'page' ) ) as $demo ) {
		$p = get_page_by_path( $demo[0], OBJECT, $demo[1] );
		if ( $p && $p->post_modified_gmt === $p->post_date_gmt ) {
			wp_trash_post( $p->ID );
		}
	}

	$pages = cc_pages();
	$ids   = array();

	// 1. Créer les pages vides, pour que les liens internes soient connus.
	foreach ( $pages as $slug => $p ) {
		$page = get_page_by_path( $slug );
		if ( $page ) {
			$ids[ $slug ] = array( $page->ID, false );
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $p[0],
				'post_name'    => $slug,
				'post_excerpt' => $p[2],
				'menu_order'   => $p[3],
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			$ids[ $slug ] = array( $id, true );
		}
	}

	// 2. Page d'accueil statique.
	if ( isset( $ids['accueil'] ) && 'page' !== get_option( 'show_on_front' ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ids['accueil'][0] );
	}

	// 3. Remplir le contenu des pages nouvellement créées.
	foreach ( $ids as $slug => $info ) {
		if ( $info[1] ) {
			wp_update_post(
				array(
					'ID'           => $info[0],
					'post_content' => wp_slash( cc_pattern_content( $pages[ $slug ][1] ) ),
				)
			);
		}
	}

	// 4. Menu principal (une seule fois).
	if ( ! get_option( 'cc_menu_cree' ) ) {
		$liens = '';
		foreach ( array( 'accueil', 'pourquoi-consulter', 'les-seances', 'qui-suis-je', 'prendre-rendez-vous' ) as $slug ) {
			if ( empty( $ids[ $slug ] ) ) {
				continue;
			}
			$attrs  = array(
				'label' => $pages[ $slug ][0],
				'type'  => 'page',
				'id'    => $ids[ $slug ][0],
				'url'   => cc_page_url( $slug ),
				'kind'  => 'post-type',
			);
			$liens .= '<!-- wp:navigation-link ' . wp_json_encode( $attrs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ' /-->';
		}
		$nav = wp_insert_post(
			array(
				'post_type'    => 'wp_navigation',
				'post_status'  => 'publish',
				'post_title'   => 'Menu principal',
				'post_content' => wp_slash( $liens ),
			)
		);
		if ( $nav && ! is_wp_error( $nav ) ) {
			update_option( 'cc_menu_cree', $nav );
		}
	}
}
add_action( 'after_switch_theme', 'cc_installer_site' );

/*
 * Filet de sécurité : si l'activation n'a pas déclenché l'installation (cas rencontré sous Playground),
 * elle est faite une fois, à la première visite. Les pages supprimées ensuite ne sont pas recréées.
 */
add_action(
	'init',
	function () {
		if ( ! get_option( 'cc_site_installe' ) ) {
			cc_installer_site();
		}
	},
	20
);
