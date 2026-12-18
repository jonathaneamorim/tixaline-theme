<?php
/**
 * Custom Post Type "Rede" (tixaline_rede) para gerenciamento completo da página /redes.
 *
 * Campos: título, URL, descrição curta opcional, ícone (SVG), grupo, destaque, ordem (menu_order) e ativo/inativo.
 *
 * @package Tixaline
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Grupos disponíveis na página /redes, na ordem de exibição.
 *
 * @return array<string, string>
 */
function tixaline_get_rede_groups() {
	return array(
		'lives'         => __( 'Lives', 'tixaline' ),
		'redes-sociais' => __( 'Redes sociais', 'tixaline' ),
		'apoie'         => __( 'Apoie', 'tixaline' ),
		'comunidade'    => __( 'Comunidade', 'tixaline' ),
	);
}

/**
 * Registra o Custom Post Type tixaline_rede.
 */
function tixaline_register_cpt_rede() {
	$labels = array(
		'name'               => __( 'Redes', 'tixaline' ),
		'singular_name'      => __( 'Rede', 'tixaline' ),
		'menu_name'          => __( 'Redes (/redes)', 'tixaline' ),
		'add_new'            => __( 'Adicionar Rede', 'tixaline' ),
		'add_new_item'       => __( 'Adicionar Nova Rede', 'tixaline' ),
		'edit_item'          => __( 'Editar Rede', 'tixaline' ),
		'new_item'           => __( 'Nova Rede', 'tixaline' ),
		'view_item'          => __( 'Ver Rede', 'tixaline' ),
		'search_items'       => __( 'Pesquisar Redes', 'tixaline' ),
		'not_found'          => __( 'Nenhuma rede cadastrada.', 'tixaline' ),
		'not_found_in_trash' => __( 'Nenhuma rede na lixeira.', 'tixaline' ),
	);

	register_post_type(
		'tixaline_rede',
		array(
			'labels'              => $labels,
			'public'              => false,
			'publicly_queryable'  => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_rest'        => true,
			'menu_position'       => 22,
			'menu_icon'           => 'dashicons-share',
			'supports'            => array( 'title', 'page-attributes' ),
			'has_archive'         => false,
			'rewrite'             => false,
			'exclude_from_search' => true,
		)
	);
}
add_action( 'init', 'tixaline_register_cpt_rede' );

/**
 * Registra as metaboxes de dados da Rede e estatísticas de cliques (visível só no admin).
 */
function tixaline_add_rede_metaboxes() {
	add_meta_box(
		'tixaline_rede_details',
		__( 'Configurações do Link', 'tixaline' ),
		'tixaline_render_rede_metabox',
		'tixaline_rede',
		'normal',
		'high'
	);

	add_meta_box(
		'tixaline_rede_stats',
		__( 'Cliques registrados', 'tixaline' ),
		'tixaline_render_rede_stats_metabox',
		'tixaline_rede',
		'side',
		'default'
	);
}
add_action( 'add_meta_boxes', 'tixaline_add_rede_metaboxes' );

/**
 * Renderiza a metabox principal do CPT Rede.
 *
 * @param WP_Post $post Post atual.
 */
function tixaline_render_rede_metabox( $post ) {
	wp_nonce_field( 'tixaline_save_rede_meta', 'tixaline_rede_nonce' );

	$url         = get_post_meta( $post->ID, '_tixaline_url', true );
	$description = get_post_meta( $post->ID, '_tixaline_description', true );
	$icon        = get_post_meta( $post->ID, '_tixaline_icon', true ) ?: 'globe';
	$group       = get_post_meta( $post->ID, '_tixaline_group', true ) ?: 'redes-sociais';
	$featured    = (bool) get_post_meta( $post->ID, '_tixaline_featured', true );
	$active_raw  = get_post_meta( $post->ID, '_tixaline_active', true );
	$active      = '' === $active_raw ? true : (bool) $active_raw;

	$icons  = tixaline_get_icon_choices();
	$groups = tixaline_get_rede_groups();
	?>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="tixaline_url"><?php esc_html_e( 'URL de destino', 'tixaline' ); ?></label></th>
			<td>
				<input type="url" id="tixaline_url" name="tixaline_url" class="large-text" value="<?php echo esc_attr( (string) $url ); ?>" placeholder="https://twitch.tv/tixaline" required>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="tixaline_description"><?php esc_html_e( 'Descrição curta (opcional)', 'tixaline' ); ?></label></th>
			<td>
				<input type="text" id="tixaline_description" name="tixaline_description" class="large-text" maxlength="120" value="<?php echo esc_attr( (string) $description ); ?>" placeholder="<?php esc_attr_e( 'Ex: Lives principais e gameplay ao vivo', 'tixaline' ); ?>">
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="tixaline_icon"><?php esc_html_e( 'Ícone (SVG)', 'tixaline' ); ?></label></th>
			<td>
				<select id="tixaline_icon" name="tixaline_icon">
					<?php foreach ( $icons as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $icon, $key ); ?>>
							<?php echo esc_html( $label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="tixaline_group"><?php esc_html_e( 'Grupo', 'tixaline' ); ?></label></th>
			<td>
				<select id="tixaline_group" name="tixaline_group">
					<?php foreach ( $groups as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $group, $key ); ?>>
							<?php echo esc_html( $label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Destaque no topo', 'tixaline' ); ?></th>
			<td>
				<label for="tixaline_featured">
					<input type="checkbox" id="tixaline_featured" name="tixaline_featured" value="1" <?php checked( $featured ); ?>>
					<?php esc_html_e( 'Exibir como card destacado no topo (ex.: Twitch e Kick)', 'tixaline' ); ?>
				</label>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Status', 'tixaline' ); ?></th>
			<td>
				<label for="tixaline_active">
					<input type="checkbox" id="tixaline_active" name="tixaline_active" value="1" <?php checked( $active ); ?>>
					<?php esc_html_e( 'Ativo (exibir na página /redes)', 'tixaline' ); ?>
				</label>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="menu_order"><?php esc_html_e( 'Ordem de exibição', 'tixaline' ); ?></label></th>
			<td>
				<input type="number" id="tixaline_order_hint" class="small-text" value="<?php echo esc_attr( (string) $post->menu_order ); ?>" disabled>
				<p class="description"><?php esc_html_e( 'Ajuste a ordem no painel lateral "Atributos da página → Ordem" (menor número aparece primeiro).', 'tixaline' ); ?></p>
			</td>
		</tr>
	</table>
	<?php
}

/**
 * Renderiza a metabox lateral com a contagem de cliques (apenas admin).
 *
 * @param WP_Post $post Post atual.
 */
function tixaline_render_rede_stats_metabox( $post ) {
	$clicks = absint( get_post_meta( $post->ID, '_tixaline_clicks', true ) );
	?>
	<p style="font-size: 28px; font-weight: 700; margin: 8px 0;">
		<?php echo esc_html( number_format_i18n( $clicks ) ); ?>
	</p>
	<p class="description">
		<?php esc_html_e( 'Total de cliques registrados neste link na página /redes (visível somente no painel administrativo).', 'tixaline' ); ?>
	</p>
	<p>
		<label for="tixaline_reset_clicks">
			<input type="checkbox" id="tixaline_reset_clicks" name="tixaline_reset_clicks" value="1">
			<?php esc_html_e( 'Zerar contador ao salvar', 'tixaline' ); ?>
		</label>
	</p>
	<?php
}

/**
 * Salva os metadados do CPT Rede.
 *
 * @param int $post_id ID do post salvo.
 */
function tixaline_save_rede_meta( $post_id ) {
	if ( ! isset( $_POST['tixaline_rede_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tixaline_rede_nonce'] ) ), 'tixaline_save_rede_meta' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$url         = esc_url_raw( wp_unslash( $_POST['tixaline_url'] ?? '' ) );
	$description = sanitize_text_field( wp_unslash( $_POST['tixaline_description'] ?? '' ) );
	$icon        = sanitize_key( wp_unslash( $_POST['tixaline_icon'] ?? 'globe' ) );
	$group       = sanitize_key( wp_unslash( $_POST['tixaline_group'] ?? 'redes-sociais' ) );
	$featured    = isset( $_POST['tixaline_featured'] ) ? '1' : '0';
	$active      = isset( $_POST['tixaline_active'] ) ? '1' : '0';

	if ( ! array_key_exists( $icon, tixaline_get_icon_choices() ) ) {
		$icon = 'globe';
	}

	if ( ! array_key_exists( $group, tixaline_get_rede_groups() ) ) {
		$group = 'redes-sociais';
	}

	update_post_meta( $post_id, '_tixaline_url', $url );
	update_post_meta( $post_id, '_tixaline_description', $description );
	update_post_meta( $post_id, '_tixaline_icon', $icon );
	update_post_meta( $post_id, '_tixaline_group', $group );
	update_post_meta( $post_id, '_tixaline_featured', $featured );
	update_post_meta( $post_id, '_tixaline_active', $active );

	if ( ! empty( $_POST['tixaline_reset_clicks'] ) ) {
		update_post_meta( $post_id, '_tixaline_clicks', 0 );
	}
}
add_action( 'save_post_tixaline_rede', 'tixaline_save_rede_meta' );

/**
 * Define colunas customizadas na tabela do CPT Rede no WP Admin.
 *
 * @param array<string, string> $columns Colunas existentes.
 * @return array<string, string>
 */
function tixaline_rede_admin_columns( $columns ) {
	return array(
		'cb'          => $columns['cb'] ?? '<input type="checkbox" />',
		'title'       => __( 'Rede', 'tixaline' ),
		'tx_group'    => __( 'Grupo', 'tixaline' ),
		'tx_featured' => __( 'Destaque', 'tixaline' ),
		'tx_active'   => __( 'Status', 'tixaline' ),
		'tx_order'    => __( 'Ordem', 'tixaline' ),
		'tx_clicks'   => __( 'Cliques', 'tixaline' ),
	);
}
add_filter( 'manage_tixaline_rede_posts_columns', 'tixaline_rede_admin_columns' );

/**
 * Renderiza o conteúdo das colunas customizadas no WP Admin.
 *
 * @param string $column  Slug da coluna.
 * @param int    $post_id ID do post.
 */
function tixaline_rede_admin_column_content( $column, $post_id ) {
	switch ( $column ) {
		case 'tx_group':
			$groups = tixaline_get_rede_groups();
			$group  = get_post_meta( $post_id, '_tixaline_group', true );
			echo esc_html( $groups[ $group ] ?? '—' );
			break;

		case 'tx_featured':
			echo get_post_meta( $post_id, '_tixaline_featured', true ) ? '<strong>' . esc_html__( 'Sim', 'tixaline' ) . '</strong>' : esc_html__( 'Não', 'tixaline' );
			break;

		case 'tx_active':
			$active_raw = get_post_meta( $post_id, '_tixaline_active', true );
			$is_active  = '' === $active_raw ? true : (bool) $active_raw;
			echo $is_active
				? '<span style="color:#0a7a3e;font-weight:600;">' . esc_html__( 'Ativo', 'tixaline' ) . '</span>'
				: '<span style="color:#a03058;font-weight:600;">' . esc_html__( 'Inativo', 'tixaline' ) . '</span>';
			break;

		case 'tx_order':
			echo esc_html( (string) get_post_field( 'menu_order', $post_id ) );
			break;

		case 'tx_clicks':
			$clicks = absint( get_post_meta( $post_id, '_tixaline_clicks', true ) );
			echo '<strong>' . esc_html( number_format_i18n( $clicks ) ) . '</strong>';
			break;
	}
}
add_action( 'manage_tixaline_rede_posts_custom_column', 'tixaline_rede_admin_column_content', 10, 2 );

/**
 * Permite ordenar a lista do admin por Ordem e Cliques.
 *
 * @param array<string, string> $columns Colunas ordenáveis.
 * @return array<string, string>
 */
function tixaline_rede_sortable_columns( $columns ) {
	$columns['tx_order']  = 'menu_order';
	$columns['tx_clicks'] = 'tx_clicks';
	return $columns;
}
add_filter( 'manage_edit-tixaline_rede_sortable_columns', 'tixaline_rede_sortable_columns' );

/**
 * Ajusta a ordenação padrão e por cliques no admin do CPT Rede.
 *
 * @param WP_Query $query Query atual.
 */
function tixaline_rede_admin_orderby( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || 'tixaline_rede' !== $query->get( 'post_type' ) ) {
		return;
	}

	$orderby = $query->get( 'orderby' );
	if ( 'tx_clicks' === $orderby ) {
		$query->set( 'meta_key', '_tixaline_clicks' );
		$query->set( 'orderby', 'meta_value_num' );
	} elseif ( '' === $orderby ) {
		$query->set( 'orderby', 'menu_order' );
		$query->set( 'order', 'ASC' );
	}
}
add_action( 'pre_get_posts', 'tixaline_rede_admin_orderby' );

/**
 * Cria os 8 links iniciais na primeira ativação caso não exista nenhuma Rede cadastrada.
 */
function tixaline_seed_initial_redes() {
	$existing = get_posts(
		array(
			'post_type'      => 'tixaline_rede',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);

	if ( ! empty( $existing ) ) {
		update_option( 'tixaline_seeded_redes_v1', 1 );
		return;
	}

	$initial_redes = array(
		array(
			'title'       => 'Twitch',
			'url'         => 'https://www.twitch.tv/tixaline_',
			'description' => 'Lives principais, gameplay e papo ao vivo',
			'icon'        => 'twitch',
			'group'       => 'lives',
			'featured'    => '1',
			'order'       => 1,
		),
		array(
			'title'       => 'Kick',
			'url'         => 'https://kick.com/tixaline',
			'description' => 'Acompanhe as mesmas lives ao vivo também pela Kick',
			'icon'        => 'kick',
			'group'       => 'lives',
			'featured'    => '1',
			'order'       => 2,
		),
		array(
			'title'       => 'YouTube',
			'url'         => 'https://www.youtube.com/@tixaline',
			'description' => 'Lives, VODs, cortes e melhores momentos',
			'icon'        => 'youtube',
			'group'       => 'lives',
			'featured'    => '0',
			'order'       => 3,
		),
		array(
			'title'       => 'Instagram',
			'url'         => 'https://www.instagram.com/tixaline_/',
			'description' => 'Bastidores, stories e rotina fora das lives',
			'icon'        => 'instagram',
			'group'       => 'redes-sociais',
			'featured'    => '0',
			'order'       => 4,
		),
		array(
			'title'       => 'TikTok',
			'url'         => 'https://www.tiktok.com/@tixaline_',
			'description' => 'Sustos, clipes rápidos e caos organizado',
			'icon'        => 'tiktok',
			'group'       => 'redes-sociais',
			'featured'    => '0',
			'order'       => 5,
		),
		array(
			'title'       => 'X',
			'url'         => 'https://x.com/tixaline_',
			'description' => 'Avisos de live, agenda e novidades',
			'icon'        => 'x',
			'group'       => 'redes-sociais',
			'featured'    => '0',
			'order'       => 6,
		),
		array(
			'title'       => 'PixGG',
			'url'         => 'https://pixgg.com/tixaline',
			'description' => 'Mande uma mensagem ao vivo e apoie as transmissões',
			'icon'        => 'pixgg',
			'group'       => 'apoie',
			'featured'    => '0',
			'order'       => 7,
		),
		array(
			'title'       => 'Discord',
			'url'         => 'https://discord.com/invite/NTs89GrFnN',
			'description' => 'Entre no covil da Tixa e acompanhe a comunidade',
			'icon'        => 'discord',
			'group'       => 'comunidade',
			'featured'    => '0',
			'order'       => 8,
		),
	);

	foreach ( $initial_redes as $item ) {
		wp_insert_post(
			array(
				'post_type'   => 'tixaline_rede',
				'post_status' => 'publish',
				'post_title'  => $item['title'],
				'menu_order'  => $item['order'],
				'meta_input'  => array(
					'_tixaline_url'         => $item['url'],
					'_tixaline_description' => $item['description'],
					'_tixaline_icon'        => $item['icon'],
					'_tixaline_group'       => $item['group'],
					'_tixaline_featured'    => $item['featured'],
					'_tixaline_active'      => '1',
					'_tixaline_clicks'      => 0,
				),
			)
		);
	}

	update_option( 'tixaline_seeded_redes_v1', 1 );
}
