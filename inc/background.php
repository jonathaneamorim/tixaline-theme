<?php
/**
 * Componente único de background animado (reutilizado na Homepage, /blog e /redes).
 *
 * Inclui malha de gradiente lenta em tons de rosa + partículas em pixel art
 * (Flocos de Neve por padrão; Pétalas de Sakura mantidas prontas para troca)
 * + textura de grão sutil + vinheta.
 *
 * @package Tixaline
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Injeta o container do background animado logo após a abertura da tag <body>.
 * Posicionado como camada fixa com pointer-events: none atrás do conteúdo.
 */
function tixaline_render_animated_background() {
	$settings = function_exists( 'tixaline_get_settings' ) ? tixaline_get_settings() : array();
	$mode     = isset( $settings['bg_particles'] ) ? (string) $settings['bg_particles'] : 'snow';

	$snow_path   = TIXALINE_DIR . '/assets/images/snow-spritesheet.png';
	$snow_ver    = file_exists( $snow_path ) ? (string) filemtime( $snow_path ) : TIXALINE_VERSION;
	$snow_src    = add_query_arg( 'ver', $snow_ver, TIXALINE_URI . '/assets/images/snow-spritesheet.png' );

	$sakura_path = TIXALINE_DIR . '/assets/images/sakura-spritesheet.png';
	$sakura_ver  = file_exists( $sakura_path ) ? (string) filemtime( $sakura_path ) : TIXALINE_VERSION;
	$sakura_src  = add_query_arg( 'ver', $sakura_ver, TIXALINE_URI . '/assets/images/sakura-spritesheet.png' );
	?>
	<div class="tx-bg" aria-hidden="true">
		<div class="tx-bg__fallback"></div>
		<canvas id="tx-bg-canvas" class="tx-bg__canvas"></canvas>
		<?php if ( 'none' !== $mode ) : ?>
			<canvas
				id="tx-sakura-canvas"
				class="tx-bg__sakura"
				data-particle-mode="<?php echo esc_attr( $mode ); ?>"
				data-snow-src="<?php echo esc_url( $snow_src ); ?>"
				data-sakura-src="<?php echo esc_url( $sakura_src ); ?>"
			></canvas>
		<?php endif; ?>
		<div class="tx-bg__grain"></div>
		<div class="tx-bg__vignette"></div>
	</div>
	<?php
}
add_action( 'wp_body_open', 'tixaline_render_animated_background', 5 );
