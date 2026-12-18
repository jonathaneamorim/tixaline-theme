<?php
/**
 * Checagem de status "AO VIVO" na Twitch e na Kick com cache por transient (60–120s).
 *
 * Se nenhuma API estiver configurada, retorna offline silenciosamente e oculta o selo.
 *
 * @package Tixaline
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Obtém (e faz cache) do token OAuth App Access da Twitch.
 *
 * @param string $client_id     Twitch Client ID.
 * @param string $client_secret Twitch Client Secret.
 * @return string
 */
function tixaline_get_twitch_app_token( $client_id, $client_secret ) {
	$cache_key = 'tixaline_twitch_app_token_v1';
	$token     = get_transient( $cache_key );
	if ( is_string( $token ) && '' !== $token ) {
		return $token;
	}

	$response = wp_remote_post(
		'https://id.twitch.tv/oauth2/token',
		array(
			'timeout' => 3,
			'body'    => array(
				'client_id'     => $client_id,
				'client_secret' => $client_secret,
				'grant_type'    => 'client_credentials',
			),
		)
	);

	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return '';
	}

	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( empty( $data['access_token'] ) ) {
		return '';
	}

	$expires_in = isset( $data['expires_in'] ) ? max( 300, (int) $data['expires_in'] - 300 ) : HOUR_IN_SECONDS;
	set_transient( $cache_key, $data['access_token'], $expires_in );

	return (string) $data['access_token'];
}

/**
 * Consulta se o canal está ao vivo na Twitch (Helix API).
 *
 * @param array<string, mixed> $settings Configurações do tema.
 * @return array{live: bool, title: string, url: string}
 */
function tixaline_check_twitch_live( $settings ) {
	$default = array(
		'live'  => false,
		'title' => '',
		'url'   => '',
	);

	$client_id     = trim( (string) ( $settings['twitch_client_id'] ?? '' ) );
	$client_secret = trim( (string) ( $settings['twitch_client_secret'] ?? '' ) );
	$username      = trim( (string) ( $settings['twitch_username'] ?? '' ) );

	if ( '' === $client_id || '' === $client_secret || '' === $username ) {
		return $default;
	}

	$token = tixaline_get_twitch_app_token( $client_id, $client_secret );
	if ( '' === $token ) {
		return $default;
	}

	$url      = add_query_arg( 'user_login', rawurlencode( $username ), 'https://api.twitch.tv/helix/streams' );
	$response = wp_remote_get(
		$url,
		array(
			'timeout' => 3,
			'headers' => array(
				'Client-ID'     => $client_id,
				'Authorization' => 'Bearer ' . $token,
			),
		)
	);

	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return $default;
	}

	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! empty( $body['data'][0] ) && 'live' === ( $body['data'][0]['type'] ?? '' ) ) {
		return array(
			'live'  => true,
			'title' => sanitize_text_field( (string) ( $body['data'][0]['title'] ?? '' ) ),
			'url'   => 'https://www.twitch.tv/' . rawurlencode( $username ),
		);
	}

	return $default;
}

/**
 * Consulta se o canal está ao vivo na Kick.
 *
 * @param array<string, mixed> $settings Configurações do tema.
 * @return array{live: bool, title: string, url: string}
 */
function tixaline_check_kick_live( $settings ) {
	$default = array(
		'live'  => false,
		'title' => '',
		'url'   => '',
	);

	$username = trim( (string) ( $settings['kick_username'] ?? '' ) );
	if ( '' === $username ) {
		return $default;
	}

	$response = wp_remote_get(
		'https://kick.com/api/v2/channels/' . rawurlencode( $username ),
		array(
			'timeout' => 3,
			'headers' => array(
				'Accept'     => 'application/json',
				'User-Agent' => 'TixalineWordPressTheme/2.0',
			),
		)
	);

	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return $default;
	}

	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! empty( $body['livestream'] ) && ! empty( $body['livestream']['is_live'] ) ) {
		return array(
			'live'  => true,
			'title' => sanitize_text_field( (string) ( $body['livestream']['session_title'] ?? '' ) ),
			'url'   => 'https://kick.com/' . rawurlencode( $username ),
		);
	}

	return $default;
}

/**
 * Retorna o status consolidado de live com cache em transient (60–120s).
 *
 * @return array{
 *     is_live: bool,
 *     platforms: array<string, bool>,
 *     active_url: string,
 *     title: string
 * }
 */
function tixaline_get_live_status() {
	$cache_key = 'tixaline_live_status_v1';
	$cached    = get_transient( $cache_key );

	if ( is_array( $cached ) ) {
		return $cached;
	}

	$settings = tixaline_get_settings();
	$ttl      = max( 60, min( 120, absint( $settings['live_cache_seconds'] ?? 90 ) ) );

	$has_twitch = '' !== trim( (string) $settings['twitch_client_id'] )
		&& '' !== trim( (string) $settings['twitch_client_secret'] )
		&& '' !== trim( (string) $settings['twitch_username'] );
	$has_kick   = '' !== trim( (string) $settings['kick_username'] );

	$result = array(
		'is_live'    => false,
		'platforms'  => array(
			'twitch' => false,
			'kick'   => false,
		),
		'active_url' => '',
		'title'      => '',
	);

	// Se nenhuma API foi configurada, retorna offline imediatamente sem requisições externas.
	if ( ! $has_twitch && ! $has_kick ) {
		set_transient( $cache_key, $result, $ttl );
		return $result;
	}

	if ( $has_twitch ) {
		$twitch = tixaline_check_twitch_live( $settings );
		if ( $twitch['live'] ) {
			$result['is_live']             = true;
			$result['platforms']['twitch'] = true;
			$result['active_url']          = $twitch['url'];
			$result['title']               = $twitch['title'];
		}
	}

	if ( $has_kick ) {
		$kick = tixaline_check_kick_live( $settings );
		if ( $kick['live'] ) {
			$result['is_live']           = true;
			$result['platforms']['kick'] = true;
			if ( '' === $result['active_url'] ) {
				$result['active_url'] = $kick['url'];
				$result['title']      = $kick['title'];
			}
		}
	}

	set_transient( $cache_key, $result, $ttl );

	return $result;
}
