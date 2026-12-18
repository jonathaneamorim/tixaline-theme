<?php
/**
 * Bloco dinâmico tixaline/redes-hub para renderizar a página /redes sem hardcode.
 *
 * @package Tixaline
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registra o bloco dinâmico tixaline/redes-hub.
 */
function tixaline_register_redes_block() {
	register_block_type(
		'tixaline/redes-hub',
		array(
			'api_version'     => 3,
			'title'           => __( 'Hub de Redes Tixaline', 'tixaline' ),
			'description'     => __( 'Renderiza o perfil, selo AO VIVO, destaques e grupos de links do CPT Rede.', 'tixaline' ),
			'category'        => 'widgets',
			'icon'            => 'share',
			'render_callback' => 'tixaline_render_redes_hub_block',
			'supports'        => array(
				'html' => false,
			),
		)
	);
}
add_action( 'init', 'tixaline_register_redes_block' );

/**
 * Busca e organiza todas as redes ativas do CPT tixaline_rede.
 *
 * @return array{
 *     featured: array<int, array<string, mixed>>,
 *     groups: array<string, array{label: string, items: array<int, array<string, mixed>>}>
 * }
 */
function tixaline_query_active_redes() {
	$posts = get_posts(
		array(
			'post_type'      => 'tixaline_rede',
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'ID'         => 'ASC',
			),
		)
	);

	$group_labels = tixaline_get_rede_groups();
	$featured     = array();
	$groups       = array();

	foreach ( $group_labels as $slug => $label ) {
		$groups[ $slug ] = array(
			'label' => $label,
			'items' => array(),
		);
	}

	foreach ( $posts as $post ) {
		$active_raw = get_post_meta( $post->ID, '_tixaline_active', true );
		$is_active  = '' === $active_raw ? true : (bool) $active_raw;

		if ( ! $is_active ) {
			continue;
		}

		$url = (string) get_post_meta( $post->ID, '_tixaline_url', true );
		if ( '' === trim( $url ) ) {
			continue;
		}

		$item = array(
			'id'          => $post->ID,
			'title'       => get_the_title( $post ),
			'url'         => $url,
			'description' => (string) get_post_meta( $post->ID, '_tixaline_description', true ),
			'icon'        => (string) ( get_post_meta( $post->ID, '_tixaline_icon', true ) ?: 'globe' ),
			'group'       => (string) ( get_post_meta( $post->ID, '_tixaline_group', true ) ?: 'redes-sociais' ),
			'featured'    => (bool) get_post_meta( $post->ID, '_tixaline_featured', true ),
		);

		if ( $item['featured'] ) {
			$featured[] = $item;
		} else {
			$group_key = isset( $groups[ $item['group'] ] ) ? $item['group'] : 'redes-sociais';
			$groups[ $group_key ]['items'][] = $item;
		}
	}

	return array(
		'featured' => $featured,
		'groups'   => $groups,
	);
}

/**
 * Resolve a URL do avatar exibido na página /redes.
 *
 * @param array<string, mixed> $settings Configurações do tema.
 * @return string
 */
function tixaline_get_avatar_url( $settings ) {
	if ( ! empty( $settings['profile_avatar_url'] ) ) {
		return (string) $settings['profile_avatar_url'];
	}

	$custom_logo_id = get_theme_mod( 'custom_logo' );
	if ( $custom_logo_id ) {
		$logo_url = wp_get_attachment_image_url( $custom_logo_id, 'medium' );
		if ( $logo_url ) {
			return (string) $logo_url;
		}
	}

	$site_icon = get_site_icon_url( 256 );
	if ( $site_icon ) {
		return (string) $site_icon;
	}

	return TIXALINE_URI . '/assets/images/avatar-placeholder.svg';
}

/**
 * Callback de renderização do bloco tixaline/redes-hub.
 *
 * @return string
 */
function tixaline_render_redes_hub_block() {
	$settings    = tixaline_get_settings();
	$live_status = tixaline_get_live_status();
	$redes       = tixaline_query_active_redes();
	$avatar_url  = tixaline_get_avatar_url( $settings );

	$current_url = is_singular() ? get_permalink() : home_url( '/redes/' );
	$back_url    = ! empty( $settings['back_url'] ) ? $settings['back_url'] : home_url( '/' );
	$back_label  = ! empty( $settings['back_label'] ) ? $settings['back_label'] : __( 'Voltar ao site', 'tixaline' );
	$stagger_idx = 0;

	ob_start();
	?>
	<div class="tx-redes-shell" data-page-url="<?php echo esc_url( $current_url ); ?>">
		<div class="tx-redes-topbar">
			<a class="tx-back-link" href="<?php echo esc_url( $back_url ); ?>">
				<?php echo tixaline_get_svg_icon( 'arrow-left', 'tx-icon tx-back-link__icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php echo esc_html( $back_label ); ?></span>
			</a>

			<div class="tx-redes-utilities">
				<button
					type="button"
					class="tx-util-btn"
					data-tx-share
					data-share-url="<?php echo esc_url( $current_url ); ?>"
					aria-label="<?php esc_attr_e( 'Compartilhar ou copiar link desta página', 'tixaline' ); ?>"
				>
					<?php echo tixaline_get_svg_icon( 'share', 'tx-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span class="tx-util-btn__label"><?php esc_html_e( 'Compartilhar', 'tixaline' ); ?></span>
				</button>

				<button
					type="button"
					class="tx-util-btn tx-util-btn--icon"
					data-tx-qr-open
					aria-haspopup="dialog"
					aria-controls="tx-qr-modal"
					aria-label="<?php esc_attr_e( 'Abrir QR Code desta página', 'tixaline' ); ?>"
				>
					<?php echo tixaline_get_svg_icon( 'qr', 'tx-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span class="tx-util-btn__label"><?php esc_html_e( 'QR Code', 'tixaline' ); ?></span>
				</button>
			</div>
		</div>

		<p class="tx-live-region screen-reader-text" role="status" aria-live="polite" data-tx-status></p>

		<header class="tx-redes-profile tx-stagger-item" style="--tx-stagger: <?php echo esc_attr( (string) $stagger_idx++ ); ?>;">
			<div class="tx-avatar-ring <?php echo $live_status['is_live'] ? 'is-live' : ''; ?>">
				<img
					class="tx-avatar-ring__img"
					src="<?php echo esc_url( $avatar_url ); ?>"
					alt="<?php echo esc_attr( $settings['profile_name'] ); ?>"
					width="108"
					height="108"
					decoding="async"
					fetchpriority="high"
				>
				<?php if ( $live_status['is_live'] ) : ?>
					<?php if ( ! empty( $live_status['active_url'] ) ) : ?>
						<a
							class="tx-live-badge"
							href="<?php echo esc_url( $live_status['active_url'] ); ?>"
							target="_blank"
							rel="noopener noreferrer"
							title="<?php echo esc_attr( $live_status['title'] ?: __( 'Assistir agora ao vivo', 'tixaline' ) ); ?>"
						>
							<span class="tx-live-badge__dot" aria-hidden="true"></span>
							<span><?php esc_html_e( 'AO VIVO', 'tixaline' ); ?></span>
						</a>
					<?php else : ?>
						<span class="tx-live-badge">
							<span class="tx-live-badge__dot" aria-hidden="true"></span>
							<span><?php esc_html_e( 'AO VIVO', 'tixaline' ); ?></span>
						</span>
					<?php endif; ?>
				<?php endif; ?>
			</div>

			<div class="tx-redes-profile__meta">
				<h1 class="tx-redes-profile__name"><?php echo esc_html( $settings['profile_name'] ); ?></h1>
				<p class="tx-redes-profile__handle"><?php echo esc_html( $settings['profile_handle'] ); ?></p>
				<?php if ( ! empty( $settings['profile_bio'] ) ) : ?>
					<p class="tx-redes-profile__bio"><?php echo esc_html( $settings['profile_bio'] ); ?></p>
				<?php endif; ?>
			</div>
		</header>

		<?php if ( ! empty( $redes['featured'] ) ) : ?>
			<section class="tx-redes-section tx-redes-section--featured" aria-label="<?php esc_attr_e( 'Canais principais ao vivo', 'tixaline' ); ?>">
				<div class="tx-redes-section__head">
					<span class="tx-redes-section__index" aria-hidden="true">01</span>
					<h2 class="tx-redes-section__title"><?php esc_html_e( 'Em destaque', 'tixaline' ); ?></h2>
				</div>

				<div class="tx-featured-grid">
					<?php foreach ( $redes['featured'] as $item ) : ?>
						<?php
						$channel_live = ! empty( $live_status['platforms'][ $item['icon'] ] );
						?>
						<a
							class="tx-link-card tx-link-card--featured tx-stagger-item <?php echo $channel_live ? 'is-channel-live' : ''; ?>"
							href="<?php echo esc_url( $item['url'] ); ?>"
							target="_blank"
							rel="noopener noreferrer"
							data-tx-rede-id="<?php echo esc_attr( (string) $item['id'] ); ?>"
							style="--tx-stagger: <?php echo esc_attr( (string) $stagger_idx++ ); ?>;"
						>
							<span class="tx-link-card__top">
								<span class="tx-link-card__icon">
									<?php echo tixaline_get_svg_icon( $item['icon'], 'tx-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</span>
								<?php if ( $channel_live ) : ?>
									<span class="tx-channel-live-pill">
										<span class="tx-live-badge__dot" aria-hidden="true"></span>
										<?php esc_html_e( 'AO VIVO', 'tixaline' ); ?>
									</span>
								<?php else : ?>
									<span class="tx-link-card__arrow">
										<?php echo tixaline_get_svg_icon( 'arrow-up-right', 'tx-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									</span>
								<?php endif; ?>
							</span>

							<span class="tx-link-card__content">
								<span class="tx-link-card__name"><?php echo esc_html( $item['title'] ); ?></span>
								<?php if ( '' !== $item['description'] ) : ?>
									<span class="tx-link-card__desc"><?php echo esc_html( $item['description'] ); ?></span>
								<?php endif; ?>
							</span>
						</a>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php
		$section_num = ! empty( $redes['featured'] ) ? 2 : 1;
		foreach ( $redes['groups'] as $group_slug => $group_data ) :
			if ( empty( $group_data['items'] ) ) {
				continue;
			}
			?>
			<section class="tx-redes-section" aria-labelledby="tx-group-<?php echo esc_attr( $group_slug ); ?>">
				<div class="tx-redes-section__head">
					<span class="tx-redes-section__index" aria-hidden="true">
						<?php echo esc_html( sprintf( '%02d', $section_num++ ) ); ?>
					</span>
					<h2 class="tx-redes-section__title" id="tx-group-<?php echo esc_attr( $group_slug ); ?>">
						<?php echo esc_html( $group_data['label'] ); ?>
					</h2>
				</div>

				<div class="tx-links-stack">
					<?php foreach ( $group_data['items'] as $item ) : ?>
						<a
							class="tx-link-card tx-stagger-item"
							href="<?php echo esc_url( $item['url'] ); ?>"
							target="_blank"
							rel="noopener noreferrer"
							data-tx-rede-id="<?php echo esc_attr( (string) $item['id'] ); ?>"
							style="--tx-stagger: <?php echo esc_attr( (string) $stagger_idx++ ); ?>;"
						>
							<span class="tx-link-card__icon">
								<?php echo tixaline_get_svg_icon( $item['icon'], 'tx-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</span>

							<span class="tx-link-card__content">
								<span class="tx-link-card__name"><?php echo esc_html( $item['title'] ); ?></span>
								<?php if ( '' !== $item['description'] ) : ?>
									<span class="tx-link-card__desc"><?php echo esc_html( $item['description'] ); ?></span>
								<?php endif; ?>
							</span>

							<span class="tx-link-card__arrow">
								<?php echo tixaline_get_svg_icon( 'arrow-up-right', 'tx-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</span>
						</a>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endforeach; ?>

		<?php if ( empty( $redes['featured'] ) && 1 === $section_num ) : ?>
			<p class="tx-redes-empty">
				<?php esc_html_e( 'Nenhuma rede ativa encontrada. Cadastre links em Painel → Redes (/redes).', 'tixaline' ); ?>
			</p>
		<?php endif; ?>

		<footer class="tx-redes-footnote">
			<p>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( $settings['profile_name'] ); ?>.</p>
		</footer>

		<div
			id="tx-qr-modal"
			class="tx-modal"
			role="dialog"
			aria-modal="true"
			aria-labelledby="tx-qr-modal-title"
			hidden
		>
			<div class="tx-modal__backdrop" data-tx-qr-close></div>
			<div class="tx-modal__dialog">
				<div class="tx-modal__header">
					<h2 id="tx-qr-modal-title" class="tx-modal__title"><?php esc_html_e( 'QR Code — Redes da Tixaline', 'tixaline' ); ?></h2>
					<button
						type="button"
						class="tx-modal__close"
						data-tx-qr-close
						aria-label="<?php esc_attr_e( 'Fechar QR Code', 'tixaline' ); ?>"
					>
						<?php echo tixaline_get_svg_icon( 'close', 'tx-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</button>
				</div>
				<div class="tx-modal__body">
					<div class="tx-qr-frame" data-tx-qr-container></div>
					<p class="tx-modal__url"><?php echo esc_html( $current_url ); ?></p>
					<button
						type="button"
						class="tx-btn tx-btn--primary"
						data-tx-copy-url="<?php echo esc_url( $current_url ); ?>"
					>
						<?php esc_html_e( 'Copiar link', 'tixaline' ); ?>
					</button>
				</div>
			</div>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}
