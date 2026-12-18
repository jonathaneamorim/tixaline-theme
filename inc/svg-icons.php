<?php
/**
 * Biblioteca de ícones SVG consistentes (stroke-width uniforme 1.75, viewBox 24x24).
 *
 * @package Tixaline
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Retorna a lista de opções de ícones disponíveis para seleção no CPT Rede.
 *
 * @return array<string, string>
 */
function tixaline_get_icon_choices() {
	return array(
		'twitch'    => __( 'Twitch', 'tixaline' ),
		'kick'      => __( 'Kick', 'tixaline' ),
		'youtube'   => __( 'YouTube', 'tixaline' ),
		'instagram' => __( 'Instagram', 'tixaline' ),
		'tiktok'    => __( 'TikTok', 'tixaline' ),
		'x'         => __( 'X (Twitter)', 'tixaline' ),
		'discord'   => __( 'Discord', 'tixaline' ),
		'pixgg'     => __( 'PixGG / Apoio', 'tixaline' ),
		'gamepad'   => __( 'Gamepad', 'tixaline' ),
		'heart'     => __( 'Coração / Apoio', 'tixaline' ),
		'mail'      => __( 'E-mail / Contato', 'tixaline' ),
		'globe'     => __( 'Site / Link', 'tixaline' ),
	);
}

/**
 * Retorna o markup SVG de um ícone da biblioteca do tema.
 *
 * @param string $name  Slug do ícone.
 * @param string $class Classe CSS adicional.
 * @return string
 */
function tixaline_get_svg_icon( $name, $class = 'tx-icon' ) {
	$icons = array(
		'twitch'         => '<path d="M5 3h16v11l-4 4h-4l-3 3v-3H5V3Z"/><path d="M11 8v4"/><path d="M16 8v4"/>',
		'kick'           => '<path d="M5 4h4v5.5L14.5 4H19v4l-5 4 5 4v4h-4.5L9 14.5V20H5V4Z"/>',
		'youtube'        => '<rect x="2.5" y="5.5" width="19" height="13" rx="3.5"/><path d="m10 9.5 5.5 2.5-5.5 2.5v-5Z"/>',
		'instagram'      => '<rect x="3.5" y="3.5" width="17" height="17" rx="4.5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r="0.8" fill="currentColor" stroke="none"/>',
		'tiktok'         => '<path d="M14 4v10.5a3.5 3.5 0 1 1-3-3.46"/><path d="M14 4c.8 2.6 2.7 4.2 5.5 4.5"/>',
		'x'              => '<path d="M4.5 4.5 19.5 19.5"/><path d="M19.5 4.5 4.5 19.5"/><path d="M4.5 4.5h3.5L19.5 19.5H16"/>',
		'discord'        => '<path d="M8.5 7.5A11 11 0 0 1 15.5 7.5"/><path d="M5.5 8.5c-1.1 2.8-1.5 5.6-1.2 8.2 1.7 1.3 3.4 2 5 2.3l1-1.7"/><path d="M18.5 8.5c1.1 2.8 1.5 5.6 1.2 8.2-1.7 1.3-3.4 2-5 2.3l-1-1.7"/><path d="M5.5 8.5c1.5-.9 3-1.4 4.5-1.6l.6 1.3"/><path d="M18.5 8.5c-1.5-.9-3-1.4-4.5-1.6l-.6 1.3"/><circle cx="9.3" cy="13.2" r="1.1"/><circle cx="14.7" cy="13.2" r="1.1"/>',
		'pixgg'          => '<path d="m12 3.5 7 7-7 7-7-7 7-7Z"/><path d="M9.5 10.5h5"/><path d="M12 8v5"/><path d="M7.5 19.5h9"/>',
		'gamepad'        => '<rect x="2.5" y="7" width="19" height="10" rx="5"/><path d="M8 10v4"/><path d="M6 12h4"/><circle cx="15.5" cy="11" r="0.7" fill="currentColor" stroke="none"/><circle cx="17.5" cy="13" r="0.7" fill="currentColor" stroke="none"/>',
		'heart'          => '<path d="M12 20s-7.5-4.7-7.5-10.2A4.3 4.3 0 0 1 12 7a4.3 4.3 0 0 1 7.5 2.8C19.5 15.3 12 20 12 20Z"/>',
		'mail'           => '<rect x="3" y="5.5" width="18" height="13" rx="2"/><path d="m4 7 8 6 8-6"/>',
		'globe'          => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a13.5 13.5 0 0 1 0 18 13.5 13.5 0 0 1 0-18Z"/>',
		'arrow-up-right' => '<path d="M7 17 17 7"/><path d="M9 7h8v8"/>',
		'arrow-left'     => '<path d="M19 12H5"/><path d="m11 6-6 6 6 6"/>',
		'share'          => '<circle cx="18" cy="5.5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="18.5" r="2.5"/><path d="m8.2 10.8 7.6-4.1"/><path d="m8.2 13.2 7.6 4.1"/>',
		'qr'             => '<rect x="3.5" y="3.5" width="6.5" height="6.5" rx="1"/><rect x="14" y="3.5" width="6.5" height="6.5" rx="1"/><rect x="3.5" y="14" width="6.5" height="6.5" rx="1"/><path d="M14 14h2.5v2.5H14z"/><path d="M18 18h2.5v2.5H18z"/><path d="M18 14h2.5"/><path d="M14 18.5v2"/>',
		'check'          => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
		'close'          => '<path d="M6 6 18 18"/><path d="M18 6 6 18"/>',
	);

	$key  = isset( $icons[ $name ] ) ? $name : 'globe';
	$path = $icons[ $key ];

	return sprintf(
		'<svg class="%1$s" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%2$s</svg>',
		esc_attr( $class ),
		$path
	);
}
