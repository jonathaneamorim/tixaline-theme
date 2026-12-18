<?php
/**
 * Enfileiramento de CSS e JavaScript (sem jQuery e sem bibliotecas pesadas).
 *
 * @package Tixaline
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Verifica se a requisição atual exibe o hub de /redes.
 *
 * @return bool
 */
function tixaline_is_redes_view() {
	if ( is_page( 'redes' ) || is_page_template( 'page-redes' ) ) {
		return true;
	}

	global $post;
	if ( $post instanceof WP_Post && has_block( 'tixaline/redes-hub', $post ) ) {
		return true;
	}

	return false;
}

/**
 * Carrega estilos e scripts no front-end.
 */
function tixaline_enqueue_assets() {
	$css_path = TIXALINE_DIR . '/assets/css/main.css';
	$bg_path  = TIXALINE_DIR . '/assets/js/background.js';
	$qr_path  = TIXALINE_DIR . '/assets/js/qrcode.js';
	$js_path  = TIXALINE_DIR . '/assets/js/main.js';

	$css_ver = file_exists( $css_path ) ? (string) filemtime( $css_path ) : TIXALINE_VERSION;
	$bg_ver  = file_exists( $bg_path ) ? (string) filemtime( $bg_path ) : TIXALINE_VERSION;
	$qr_ver  = file_exists( $qr_path ) ? (string) filemtime( $qr_path ) : TIXALINE_VERSION;
	$js_ver  = file_exists( $js_path ) ? (string) filemtime( $js_path ) : TIXALINE_VERSION;

	wp_enqueue_style(
		'tixaline-main',
		TIXALINE_URI . '/assets/css/main.css',
		array(),
		$css_ver
	);

	wp_enqueue_script(
		'tixaline-background',
		TIXALINE_URI . '/assets/js/background.js',
		array(),
		$bg_ver,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	$main_deps = array();
	if ( tixaline_is_redes_view() ) {
		wp_enqueue_script(
			'tixaline-qrcode',
			TIXALINE_URI . '/assets/js/qrcode.js',
			array(),
			$qr_ver,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		$main_deps[] = 'tixaline-qrcode';
	}

	wp_enqueue_script(
		'tixaline-main',
		TIXALINE_URI . '/assets/js/main.js',
		$main_deps,
		$js_ver,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	$config = array(
		'clickEndpoint' => esc_url_raw( rest_url( 'tixaline/v1/click/' ) ),
		'restNonce'     => wp_create_nonce( 'wp_rest' ),
		'i18n'          => array(
			'copied'      => __( 'Link copiado!', 'tixaline' ),
			'copyError'   => __( 'Não foi possível copiar o link.', 'tixaline' ),
			'shareTitle'  => __( 'Tixaline — Links e Plataformas', 'tixaline' ),
			'shareText'   => __( 'Acompanhe as lives e redes da Tixaline!', 'tixaline' ),
		),
	);

	wp_add_inline_script(
		'tixaline-main',
		'window.tixalineConfig = ' . wp_json_encode( $config ) . ';',
		'before'
	);
}
add_action( 'wp_enqueue_scripts', 'tixaline_enqueue_assets' );

/**
 * Adiciona classe identificadora no <body> quando estiver na página /redes.
 *
 * @param string[] $classes Classes atuais do body.
 * @return string[]
 */
function tixaline_body_classes( $classes ) {
	if ( tixaline_is_redes_view() ) {
		$classes[] = 'tx-page-redes';
	}
	if ( is_front_page() ) {
		$classes[] = 'tx-page-home';
	}
	return $classes;
}
add_filter( 'body_class', 'tixaline_body_classes' );
