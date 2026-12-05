<?php
/**
 * Thème Conseil conjugal : chargement des styles, scripts et modules.
 *
 * @package conseil-conjugal
 */

defined( 'ABSPATH' ) || exit;

define( 'CC_VERSION', '1.0.0' );

/**
 * Polices : Cormorant Garamond (titres) et Jost (texte).
 * Pour un respect strict du RGPD, héberger ces polices localement (voir README).
 */
function cc_fonts_url() {
	return 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&family=Jost:wght@300;400;500&display=swap';
}

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'editor-styles' );
		add_editor_style( array( cc_fonts_url(), 'assets/css/theme.css' ) );
		add_post_type_support( 'page', 'excerpt' );
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'cc-fonts', cc_fonts_url(), array(), null );
		wp_enqueue_style( 'cc-theme', get_theme_file_uri( 'assets/css/theme.css' ), array(), CC_VERSION . '.' . filemtime( get_theme_file_path( 'assets/css/theme.css' ) ) );
		wp_enqueue_script( 'cc-theme', get_theme_file_uri( 'assets/js/theme.js' ), array(), CC_VERSION . '.' . filemtime( get_theme_file_path( 'assets/js/theme.js' ) ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
);

/* Catégorie de compositions propre au thème. */
add_action(
	'init',
	function () {
		register_block_pattern_category( 'conseil-conjugal', array( 'label' => 'Conseil conjugal' ) );
	}
);

require get_theme_file_path( 'inc/contact-form.php' );
require get_theme_file_path( 'inc/setup.php' );
require get_theme_file_path( 'inc/seo.php' );
