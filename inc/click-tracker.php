<?php
/**
 * Contador simples de cliques por link (salvo no banco do WordPress, sem serviços externos).
 * Os números ficam visíveis apenas no painel administrativo.
 *
 * @package Tixaline
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registra o endpoint REST POST /wp-json/tixaline/v1/click/{id}.
 */
function tixaline_register_click_route() {
	register_rest_route(
		'tixaline/v1',
		'/click/(?P<id>\d+)',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'tixaline_handle_click_track',
			'permission_callback' => '__return_true',
			'args'                => array(
				'id' => array(
					'validate_callback' => static function ( $param ) {
						return is_numeric( $param ) && (int) $param > 0;
					},
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'tixaline_register_click_route' );

/**
 * Incrementa o contador de cliques de uma Rede ativa.
 *
 * @param WP_REST_Request $request Requisição REST.
 * @return WP_REST_Response
 */
function tixaline_handle_click_track( WP_REST_Request $request ) {
	$post_id = absint( $request->get_param( 'id' ) );
	$post    = get_post( $post_id );

	if ( ! $post || 'tixaline_rede' !== $post->post_type || 'publish' !== $post->post_status ) {
		return new WP_REST_Response( array( 'recorded' => false ), 404 );
	}

	$active_raw = get_post_meta( $post_id, '_tixaline_active', true );
	if ( '' !== $active_raw && ! (bool) $active_raw ) {
		return new WP_REST_Response( array( 'recorded' => false ), 403 );
	}

	// Proteção leve contra cliques duplicados em sequência imediata (5 segundos por IP + link).
	$ip       = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	$lock_key = 'tx_clk_' . md5( $ip . '_' . $post_id );

	if ( get_transient( $lock_key ) ) {
		return new WP_REST_Response( array( 'recorded' => false ), 200 );
	}

	set_transient( $lock_key, 1, 5 );

	$current = absint( get_post_meta( $post_id, '_tixaline_clicks', true ) );
	update_post_meta( $post_id, '_tixaline_clicks', $current + 1 );

	// Nunca expõe a contagem de cliques no front-end.
	return new WP_REST_Response( array( 'recorded' => true ), 200 );
}
