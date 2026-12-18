<?php
/**
 * Bootstrap do Block Theme Tixaline.
 *
 * Carrega os módulos responsáveis por:
 * - Setup e suporte FSE
 * - Enfileiramento de CSS/JS próprios (sem jQuery)
 * - Background animado único (home e /redes)
 * - Biblioteca de ícones SVG consistentes
 * - CPT "Rede" com metabox, seed inicial e contador de cliques
 * - Checagem de live (Twitch / Kick com transient cache)
 * - Configurações do tema no painel WP
 * - Bloco dinâmico tixaline/redes-hub
 * - SEO e Open Graph em pt_BR
 *
 * @package Tixaline
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TIXALINE_VERSION', wp_get_theme()->get( 'Version' ) ?: '2.0.0' );
define( 'TIXALINE_DIR', get_template_directory() );
define( 'TIXALINE_URI', get_template_directory_uri() );

$tixaline_modules = array(
	'/inc/setup.php',
	'/inc/enqueue.php',
	'/inc/svg-icons.php',
	'/inc/background.php',
	'/inc/settings.php',
	'/inc/live-status.php',
	'/inc/cpt-rede.php',
	'/inc/click-tracker.php',
	'/inc/block-redes.php',
	'/inc/seo.php',
);

foreach ( $tixaline_modules as $tixaline_file ) {
	$tixaline_path = TIXALINE_DIR . $tixaline_file;
	if ( file_exists( $tixaline_path ) ) {
		require_once $tixaline_path;
	}
}
