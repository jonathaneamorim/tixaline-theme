<?php
/**
 * Metadados SEO (description) e Open Graph em pt_BR.
 * Não duplica tags caso um plugin dedicado de SEO esteja ativo.
 *
 * @package Tixaline
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Detecta plugins populares de SEO para evitar duplicação de meta tags.
 *
 * @return bool
 */
function tixaline_has_seo_plugin() {
	return defined( 'WPSEO_VERSION' )
		|| defined( 'RANK_MATH_VERSION' )
		|| defined( 'AIOSEO_VERSION' )
		|| defined( 'SEOPRESS_VERSION' );
}

/**
 * Imprime meta description, Open Graph (pt_BR) e Twitter Card no <head>.
 */
function tixaline_output_seo_meta() {
	if ( tixaline_has_seo_plugin() ) {
		return;
	}

	$settings  = tixaline_get_settings();
	$site_name = get_bloginfo( 'name' ) ?: 'Tixaline';
	$title     = wp_get_document_title();
	$url       = is_front_page() ? home_url( '/' ) : get_permalink();
	$og_type   = is_front_page() ? 'website' : 'profile';

	if ( is_front_page() ) {
		$description = $settings['seo_home_description'];
	} elseif ( tixaline_is_redes_view() ) {
		$description = $settings['seo_redes_description'];
	} elseif ( is_singular() && has_excerpt() ) {
		$description = wp_strip_all_tags( get_the_excerpt() );
	} else {
		$description = get_bloginfo( 'description' ) ?: $settings['seo_home_description'];
	}

	$description = trim( preg_replace( '/\s+/', ' ', (string) $description ) );

	$og_image = '';
	if ( is_singular() && has_post_thumbnail() ) {
		$og_image = (string) get_the_post_thumbnail_url( get_the_ID(), 'large' );
	} elseif ( ! empty( $settings['seo_og_image'] ) ) {
		$og_image = (string) $settings['seo_og_image'];
	} elseif ( ! empty( $settings['profile_avatar_url'] ) ) {
		$og_image = (string) $settings['profile_avatar_url'];
	}
	?>
	<meta name="description" content="<?php echo esc_attr( $description ); ?>">
	<meta name="theme-color" content="#fdd7e6">
	<meta property="og:locale" content="pt_BR">
	<meta property="og:type" content="<?php echo esc_attr( $og_type ); ?>">
	<meta property="og:site_name" content="<?php echo esc_attr( $site_name ); ?>">
	<meta property="og:title" content="<?php echo esc_attr( $title ); ?>">
	<meta property="og:description" content="<?php echo esc_attr( $description ); ?>">
	<?php if ( $url ) : ?>
		<meta property="og:url" content="<?php echo esc_url( $url ); ?>">
	<?php endif; ?>
	<?php if ( $og_image ) : ?>
		<meta property="og:image" content="<?php echo esc_url( $og_image ); ?>">
	<?php endif; ?>
	<meta name="twitter:card" content="<?php echo $og_image ? 'summary_large_image' : 'summary'; ?>">
	<meta name="twitter:title" content="<?php echo esc_attr( $title ); ?>">
	<meta name="twitter:description" content="<?php echo esc_attr( $description ); ?>">
	<?php if ( $og_image ) : ?>
		<meta name="twitter:image" content="<?php echo esc_url( $og_image ); ?>">
	<?php endif; ?>
	<?php
}
add_action( 'wp_head', 'tixaline_output_seo_meta', 5 );
