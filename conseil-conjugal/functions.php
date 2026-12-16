<?php
/**
 * Thème Conseil conjugal : chargement des styles, scripts et modules.
 *
 * @package conseil-conjugal
 */

defined( 'ABSPATH' ) || exit;

define( 'CC_VERSION', '1.0.0' );

/*
 * Polices : Cormorant Garamond (titres) et Jost (texte), hébergées dans le thème (assets/fonts,
 * licence SIL Open Font License) et déclarées dans theme.json. Aucun appel à Google : conforme RGPD.
 */

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'editor-styles' );
		add_editor_style( 'assets/css/theme.css' );
		add_post_type_support( 'page', 'excerpt' );
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'cc-theme', get_theme_file_uri( 'assets/css/theme.css' ), array(), CC_VERSION . '.' . filemtime( get_theme_file_path( 'assets/css/theme.css' ) ) );
		wp_enqueue_script( 'cc-theme', get_theme_file_uri( 'assets/js/theme.js' ), array(), CC_VERSION . '.' . filemtime( get_theme_file_path( 'assets/js/theme.js' ) ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
);

/* Précharge les deux polices visibles dès le haut de page. */
add_action(
	'wp_head',
	function () {
		foreach ( array( 'cormorant-garamond', 'jost' ) as $font ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_theme_file_uri( "assets/fonts/{$font}.woff2" ) ) );
		}
	},
	2
);

/* Icône du site (onglet, favoris, résultats Google sur mobile), si aucune n'est choisie dans Réglages > Général. */
add_action(
	'wp_head',
	function () {
		if ( has_site_icon() ) {
			return;
		}
		$img = get_theme_file_uri( 'assets/images/' );
		printf( '<link rel="icon" href="%s" sizes="32x32">' . "\n", esc_url( $img . 'icone-32.png' ) );
		printf( '<link rel="icon" href="%s" sizes="192x192">' . "\n", esc_url( $img . 'icone-192.png' ) );
		printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( $img . 'icone-180.png' ) );
	}
);

/* Script et styles emoji de WordPress : inutiles ici (22 Ko). */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
remove_action( 'admin_print_styles', 'print_emoji_styles' );
add_filter( 'emoji_svg_url', '__return_false' );

/* Catégorie de compositions propre au thème. */
add_action(
	'init',
	function () {
		register_block_pattern_category( 'conseil-conjugal', array( 'label' => 'Conseil conjugal' ) );
	}
);

require get_theme_file_path( 'inc/contact-form.php' );
require get_theme_file_path( 'inc/reservation.php' );
require get_theme_file_path( 'inc/setup.php' );
require get_theme_file_path( 'inc/seo.php' );
