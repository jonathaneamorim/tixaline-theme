<?php
/**
 * Setup do Block Theme Tixaline.
 *
 * @package Tixaline
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Configura os recursos suportados pelo tema.
 */
function tixaline_setup() {
	load_theme_textdomain( 'tixaline', TIXALINE_DIR . '/languages' );

	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_editor_style(
		array(
			'assets/css/main.css',
			'assets/css/editor.css',
		)
	);

	remove_theme_support( 'core-block-patterns' );
}
add_action( 'after_setup_theme', 'tixaline_setup' );

/**
 * Registra categoria própria de patterns no inseridor de blocos.
 */
function tixaline_register_pattern_categories() {
	register_block_pattern_category(
		'tixaline',
		array(
			'label'       => __( 'Tixaline', 'tixaline' ),
			'description' => __( 'Seções e layouts oficiais do tema Tixaline.', 'tixaline' ),
		)
	);
}
add_action( 'init', 'tixaline_register_pattern_categories' );

/**
 * Aprimora blocos core/image:
 * 1. Exibe placeholder SVG elegante no front-end apenas enquanto o slot do template ainda não teve imagem escolhida.
 * 2. Preserva a animação original de arquivos GIF (forçando a URL full sem srcset estático).
 *
 * @param string               $block_content HTML renderizado do bloco.
 * @param array<string, mixed> $block         Dados do bloco.
 * @return string
 */
function tixaline_enhance_image_block( $block_content, $block ) {
	$class_name = isset( $block['attrs']['className'] ) ? (string) $block['attrs']['className'] : '';

	// 1. Fallback visual no front-end somente quando o usuário ainda não inseriu uma imagem no slot.
	if ( '' === trim( $block_content ) ) {
		if ( false !== strpos( $class_name, 'tx-hero-image-slot' ) ) {
			$hero_gif = TIXALINE_DIR . '/assets/images/tixaline-hero.gif';
			$hero_png = TIXALINE_DIR . '/assets/images/tixaline-hero.png';

			if ( file_exists( $hero_gif ) ) {
				$hero_img = add_query_arg( 'ver', (string) filemtime( $hero_gif ), TIXALINE_URI . '/assets/images/tixaline-hero.gif' );
			} elseif ( file_exists( $hero_png ) ) {
				$hero_img = add_query_arg( 'ver', (string) filemtime( $hero_png ), TIXALINE_URI . '/assets/images/tixaline-hero.png' );
			} else {
				$hero_img = TIXALINE_URI . '/assets/images/streamer-placeholder.svg';
			}

			return sprintf(
				'<figure class="wp-block-image size-full tx-hero-image-slot"><img src="%1$s" alt="%2$s" decoding="async" fetchpriority="high" /></figure>',
				esc_url( $hero_img ),
				esc_attr__( 'Tixaline — streamer e influenciadora digital', 'tixaline' )
			);
		}

		if ( false !== strpos( $class_name, 'tx-org-logo-slot' ) ) {
			return sprintf(
				'<figure class="wp-block-image size-full tx-org-logo-slot"><img src="%1$s" alt="%2$s" /></figure>',
				esc_url( TIXALINE_URI . '/assets/images/org-logo-placeholder.svg' ),
				esc_attr__( 'Logo da organização de e-sports', 'tixaline' )
			);
		}

		return $block_content;
	}

	// 2. Preserva animação original de GIFs (evita miniatura estática gerada pelo WordPress).
	$attachment_id = isset( $block['attrs']['id'] ) ? absint( $block['attrs']['id'] ) : 0;
	if ( ! $attachment_id ) {
		return $block_content;
	}

	if ( 'image/gif' !== get_post_mime_type( $attachment_id ) ) {
		return $block_content;
	}

	$full_url = wp_get_attachment_url( $attachment_id );
	if ( ! $full_url ) {
		return $block_content;
	}

	$block_content = preg_replace( '/\ssrc="[^"]*"/i', ' src="' . esc_url( $full_url ) . '"', $block_content, 1 );
	$block_content = preg_replace( '/\ssrcset="[^"]*"/i', '', $block_content );
	$block_content = preg_replace( '/\ssizes="[^"]*"/i', '', $block_content );

	return (string) $block_content;
}
add_filter( 'render_block_core/image', 'tixaline_enhance_image_block', 10, 2 );

/**
 * Garante a existência das páginas estruturais (/redes e /blog).
 */
function tixaline_ensure_structural_pages() {
	if ( ! get_page_by_path( 'redes' ) ) {
		wp_insert_post(
			array(
				'post_title'   => __( 'Redes', 'tixaline' ),
				'post_name'    => 'redes',
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_content' => '<!-- wp:tixaline/redes-hub /-->',
				'meta_input'   => array(
					'_wp_page_template' => 'page-redes',
				),
			)
		);
	}

	$blog_page = get_page_by_path( 'blog' );
	if ( ! $blog_page ) {
		wp_insert_post(
			array(
				'post_title'   => __( 'Blog', 'tixaline' ),
				'post_name'    => 'blog',
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_content' => '',
				'meta_input'   => array(
					'_wp_page_template' => 'page-blog',
				),
			)
		);
	} elseif ( '' === (string) get_post_meta( $blog_page->ID, '_wp_page_template', true ) || 'default' === get_post_meta( $blog_page->ID, '_wp_page_template', true ) ) {
		update_post_meta( $blog_page->ID, '_wp_page_template', 'page-blog' );
	}
}

/**
 * Garante a criação inicial das redes e páginas na ativação do tema.
 */
function tixaline_on_theme_activation() {
	if ( function_exists( 'tixaline_register_cpt_rede' ) ) {
		tixaline_register_cpt_rede();
	}

	if ( function_exists( 'tixaline_seed_initial_redes' ) ) {
		tixaline_seed_initial_redes();
	}

	tixaline_ensure_structural_pages();
	update_option( 'tixaline_seeded_blog_page_v1', 1 );

	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'tixaline_on_theme_activation' );

/**
 * Garante o seed inicial caso o tema já estivesse ativo antes da atualização.
 */
function tixaline_maybe_seed_once() {
	if ( ! get_option( 'tixaline_seeded_redes_v1' ) && function_exists( 'tixaline_seed_initial_redes' ) ) {
		tixaline_seed_initial_redes();
	}

	if ( ! get_option( 'tixaline_seeded_blog_page_v1' ) ) {
		tixaline_ensure_structural_pages();
		update_option( 'tixaline_seeded_blog_page_v1', 1 );
		flush_rewrite_rules( false );
	}
}
add_action( 'init', 'tixaline_maybe_seed_once', 20 );
