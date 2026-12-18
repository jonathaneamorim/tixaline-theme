<?php
/**
 * Página de configurações do tema no painel WordPress (Aparência -> Configurações Tixaline).
 *
 * Permite editar: perfil da /redes (avatar, @handle, bio, link de retorno),
 * credenciais opcionais da Twitch/Kick para selo AO VIVO e metadados de SEO.
 *
 * @package Tixaline
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Retorna os valores padrão das configurações do tema.
 *
 * @return array<string, mixed>
 */
function tixaline_get_default_settings() {
	return array(
		'bg_particles'          => 'snow',
		'profile_name'          => 'Tixaline',
		'profile_handle'        => '@tixaline_',
		'profile_bio'           => 'Lives na Twitch, Kick e YouTube — gameplay, sustos, risadas e caos organizado.',
		'profile_avatar_url'    => '',
		'back_label'            => 'Voltar ao site',
		'back_url'              => home_url( '/' ),
		'twitch_client_id'      => '',
		'twitch_client_secret'  => '',
		'twitch_username'       => '',
		'kick_username'         => '',
		'live_cache_seconds'    => 90,
		'seo_home_description'  => 'Oi, eu sou a Tixaline. Transmissões ao vivo na Twitch, Kick e YouTube: gameplay, sustos, risadas, desafios e um pouco de caos organizado.',
		'seo_redes_description' => 'Todos os links oficiais da Tixaline: Twitch, Kick, YouTube, Instagram, TikTok, X, Discord e PixGG.',
		'seo_og_image'          => '',
	);
}

/**
 * Obtém as configurações salvas mescladas com os padrões.
 *
 * @return array<string, mixed>
 */
function tixaline_get_settings() {
	$saved = get_option( 'tixaline_settings', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}

	return wp_parse_args( $saved, tixaline_get_default_settings() );
}

/**
 * Registra o submenu em Aparência.
 */
function tixaline_register_settings_page() {
	add_theme_page(
		__( 'Configurações Tixaline', 'tixaline' ),
		__( 'Configurações Tixaline', 'tixaline' ),
		'manage_options',
		'tixaline-settings',
		'tixaline_render_settings_page'
	);
}
add_action( 'admin_menu', 'tixaline_register_settings_page' );

/**
 * Registra a opção e sanitização via Settings API.
 */
function tixaline_register_settings() {
	register_setting(
		'tixaline_settings_group',
		'tixaline_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'tixaline_sanitize_settings',
			'default'           => tixaline_get_default_settings(),
		)
	);
}
add_action( 'admin_init', 'tixaline_register_settings' );

/**
 * Sanitiza os campos antes de salvar e limpa o cache de live.
 *
 * @param array<string, mixed> $input Dados enviados pelo formulário.
 * @return array<string, mixed>
 */
function tixaline_sanitize_settings( $input ) {
	$defaults = tixaline_get_default_settings();
	$output   = array();

	$allowed_particles       = array( 'snow', 'sakura', 'none' );
	$particle_choice         = sanitize_key( $input['bg_particles'] ?? $defaults['bg_particles'] );
	$output['bg_particles']  = in_array( $particle_choice, $allowed_particles, true ) ? $particle_choice : 'snow';

	$output['profile_name']          = sanitize_text_field( $input['profile_name'] ?? $defaults['profile_name'] );
	$output['profile_handle']        = sanitize_text_field( $input['profile_handle'] ?? $defaults['profile_handle'] );
	$output['profile_bio']           = sanitize_textarea_field( $input['profile_bio'] ?? $defaults['profile_bio'] );
	$output['profile_avatar_url']    = esc_url_raw( $input['profile_avatar_url'] ?? '' );
	$output['back_label']            = sanitize_text_field( $input['back_label'] ?? $defaults['back_label'] );
	$output['back_url']              = esc_url_raw( $input['back_url'] ?? $defaults['back_url'] );

	$output['twitch_client_id']      = sanitize_text_field( $input['twitch_client_id'] ?? '' );
	$output['twitch_client_secret']  = sanitize_text_field( $input['twitch_client_secret'] ?? '' );
	$output['twitch_username']       = sanitize_key( $input['twitch_username'] ?? '' );
	$output['kick_username']         = sanitize_key( $input['kick_username'] ?? '' );

	$cache_seconds                   = absint( $input['live_cache_seconds'] ?? 90 );
	$output['live_cache_seconds']    = max( 60, min( 120, $cache_seconds ) );

	$output['seo_home_description']  = sanitize_textarea_field( $input['seo_home_description'] ?? $defaults['seo_home_description'] );
	$output['seo_redes_description'] = sanitize_textarea_field( $input['seo_redes_description'] ?? $defaults['seo_redes_description'] );
	$output['seo_og_image']          = esc_url_raw( $input['seo_og_image'] ?? '' );

	delete_transient( 'tixaline_live_status_v1' );
	delete_transient( 'tixaline_twitch_app_token_v1' );

	return $output;
}

/**
 * Carrega o Media Uploader do WP na tela de configurações do tema.
 *
 * @param string $hook_suffix Tela atual do admin.
 */
function tixaline_admin_settings_scripts( $hook_suffix ) {
	if ( 'appearance_page_tixaline-settings' !== $hook_suffix ) {
		return;
	}

	wp_enqueue_media();
	wp_add_inline_script(
		'media-editor',
		'(function(){
			document.addEventListener("click", function(e){
				var btn = e.target.closest(".tx-media-upload");
				if (btn) {
					e.preventDefault();
					var targetId = btn.getAttribute("data-target");
					var previewId = btn.getAttribute("data-preview");
					var targetInput = document.getElementById(targetId);
					if (!targetInput || !window.wp || !wp.media) return;
					var frame = wp.media({
						title: "Selecionar imagem",
						button: { text: "Usar imagem" },
						library: { type: "image" },
						multiple: false
					});
					frame.on("select", function(){
						var attachment = frame.state().get("selection").first().toJSON();
						if (attachment && attachment.url) {
							targetInput.value = attachment.url;
							if (previewId) {
								var preview = document.getElementById(previewId);
								if (preview) {
									preview.src = attachment.url;
									preview.style.display = "block";
								}
							}
						}
					});
					frame.open();
					return;
				}

				var clearBtn = e.target.closest(".tx-media-clear");
				if (clearBtn) {
					e.preventDefault();
					var clearTarget = document.getElementById(clearBtn.getAttribute("data-target"));
					var clearPreview = document.getElementById(clearBtn.getAttribute("data-preview"));
					if (clearTarget) clearTarget.value = "";
					if (clearPreview) {
						clearPreview.src = "";
						clearPreview.style.display = "none";
					}
				}
			});
		})();'
	);
}
add_action( 'admin_enqueue_scripts', 'tixaline_admin_settings_scripts' );

/**
 * Renderiza o formulário da página de configurações.
 */
function tixaline_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$s = tixaline_get_settings();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Configurações do Tema Tixaline', 'tixaline' ); ?></h1>
		<p><?php esc_html_e( 'Gerencie o perfil da página /redes, a checagem de live (Twitch/Kick) e o SEO. A imagem do Hero na Homepage é editada diretamente em Aparência → Editor.', 'tixaline' ); ?></p>

		<form method="post" action="options.php">
			<?php settings_fields( 'tixaline_settings_group' ); ?>

			<h2><?php esc_html_e( 'Aparência — Partículas do Background', 'tixaline' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="tx_bg_particles"><?php esc_html_e( 'Efeito animado no fundo', 'tixaline' ); ?></label></th>
					<td>
						<select name="tixaline_settings[bg_particles]" id="tx_bg_particles">
							<option value="snow" <?php selected( $s['bg_particles'], 'snow' ); ?>><?php esc_html_e( 'Flocos de Neve', 'tixaline' ); ?></option>
							<option value="sakura" <?php selected( $s['bg_particles'], 'sakura' ); ?>><?php esc_html_e( 'Pétalas de Sakura', 'tixaline' ); ?></option>
							<option value="none" <?php selected( $s['bg_particles'], 'none' ); ?>><?php esc_html_e( 'Desativado (apenas malha de gradiente)', 'tixaline' ); ?></option>
						</select>
					</td>
				</tr>
			</table>

			<hr>

			<h2><?php esc_html_e( 'Perfil da Página /redes', 'tixaline' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="tx_profile_name"><?php esc_html_e( 'Nome exibido', 'tixaline' ); ?></label></th>
					<td><input name="tixaline_settings[profile_name]" id="tx_profile_name" type="text" class="regular-text" value="<?php echo esc_attr( $s['profile_name'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="tx_profile_handle"><?php esc_html_e( 'Arroba (@handle)', 'tixaline' ); ?></label></th>
					<td><input name="tixaline_settings[profile_handle]" id="tx_profile_handle" type="text" class="regular-text" value="<?php echo esc_attr( $s['profile_handle'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="tx_profile_bio"><?php esc_html_e( 'Bio curta (opcional)', 'tixaline' ); ?></label></th>
					<td><textarea name="tixaline_settings[profile_bio]" id="tx_profile_bio" rows="2" class="large-text"><?php echo esc_textarea( $s['profile_bio'] ); ?></textarea></td>
				</tr>
				<tr>
					<th scope="row"><label for="tx_profile_avatar_url"><?php esc_html_e( 'Imagem do Avatar', 'tixaline' ); ?></label></th>
					<td>
						<input name="tixaline_settings[profile_avatar_url]" id="tx_profile_avatar_url" type="url" class="regular-text" value="<?php echo esc_attr( $s['profile_avatar_url'] ); ?>" placeholder="https://...">
						<button type="button" class="button tx-media-upload" data-target="tx_profile_avatar_url" data-preview="tx_avatar_preview"><?php esc_html_e( 'Selecionar na Biblioteca', 'tixaline' ); ?></button>
						<button type="button" class="button tx-media-clear" data-target="tx_profile_avatar_url" data-preview="tx_avatar_preview"><?php esc_html_e( 'Remover', 'tixaline' ); ?></button>
						<p class="description"><?php esc_html_e( 'Se vazio, utiliza o logo/ícone do site ou o placeholder do tema.', 'tixaline' ); ?></p>
						<div style="margin-top:10px;">
							<img
								id="tx_avatar_preview"
								src="<?php echo esc_url( $s['profile_avatar_url'] ); ?>"
								alt=""
								style="width:80px; height:80px; object-fit:cover; border-radius:50%; border:2px solid #a03058; <?php echo empty( $s['profile_avatar_url'] ) ? 'display:none;' : 'display:block;'; ?>"
							>
						</div>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="tx_back_label"><?php esc_html_e( 'Texto do botão de retorno', 'tixaline' ); ?></label></th>
					<td><input name="tixaline_settings[back_label]" id="tx_back_label" type="text" class="regular-text" value="<?php echo esc_attr( $s['back_label'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="tx_back_url"><?php esc_html_e( 'URL do botão de retorno', 'tixaline' ); ?></label></th>
					<td><input name="tixaline_settings[back_url]" id="tx_back_url" type="url" class="regular-text" value="<?php echo esc_attr( $s['back_url'] ); ?>"></td>
				</tr>
			</table>

			<hr>

			<h2><?php esc_html_e( 'Selo "AO VIVO" (Twitch e Kick)', 'tixaline' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Preencha ao menos uma plataforma para ativar o selo automático AO VIVO na página /redes. Se deixar vazio, o selo permanece oculto.', 'tixaline' ); ?></p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="tx_twitch_username"><?php esc_html_e( 'Twitch — Usuário (login)', 'tixaline' ); ?></label></th>
					<td><input name="tixaline_settings[twitch_username]" id="tx_twitch_username" type="text" class="regular-text" value="<?php echo esc_attr( $s['twitch_username'] ); ?>" placeholder="tixaline"></td>
				</tr>
				<tr>
					<th scope="row"><label for="tx_twitch_client_id"><?php esc_html_e( 'Twitch — Client ID', 'tixaline' ); ?></label></th>
					<td><input name="tixaline_settings[twitch_client_id]" id="tx_twitch_client_id" type="text" class="regular-text" value="<?php echo esc_attr( $s['twitch_client_id'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="tx_twitch_client_secret"><?php esc_html_e( 'Twitch — Client Secret', 'tixaline' ); ?></label></th>
					<td><input name="tixaline_settings[twitch_client_secret]" id="tx_twitch_client_secret" type="password" class="regular-text" value="<?php echo esc_attr( $s['twitch_client_secret'] ); ?>" autocomplete="new-password"></td>
				</tr>
				<tr>
					<th scope="row"><label for="tx_kick_username"><?php esc_html_e( 'Kick — Usuário (slug)', 'tixaline' ); ?></label></th>
					<td><input name="tixaline_settings[kick_username]" id="tx_kick_username" type="text" class="regular-text" value="<?php echo esc_attr( $s['kick_username'] ); ?>" placeholder="tixaline"></td>
				</tr>
				<tr>
					<th scope="row"><label for="tx_live_cache_seconds"><?php esc_html_e( 'Cache (segundos)', 'tixaline' ); ?></label></th>
					<td>
						<input name="tixaline_settings[live_cache_seconds]" id="tx_live_cache_seconds" type="number" min="60" max="120" step="5" value="<?php echo esc_attr( (string) $s['live_cache_seconds'] ); ?>">
						<p class="description"><?php esc_html_e( 'Tempo de cache via transient (entre 60 e 120 segundos).', 'tixaline' ); ?></p>
					</td>
				</tr>
			</table>

			<hr>

			<h2><?php esc_html_e( 'SEO e Open Graph (pt_BR)', 'tixaline' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="tx_seo_home_description"><?php esc_html_e( 'Descrição da Homepage', 'tixaline' ); ?></label></th>
					<td><textarea name="tixaline_settings[seo_home_description]" id="tx_seo_home_description" rows="2" class="large-text"><?php echo esc_textarea( $s['seo_home_description'] ); ?></textarea></td>
				</tr>
				<tr>
					<th scope="row"><label for="tx_seo_redes_description"><?php esc_html_e( 'Descrição da página /redes', 'tixaline' ); ?></label></th>
					<td><textarea name="tixaline_settings[seo_redes_description]" id="tx_seo_redes_description" rows="2" class="large-text"><?php echo esc_textarea( $s['seo_redes_description'] ); ?></textarea></td>
				</tr>
				<tr>
					<th scope="row"><label for="tx_seo_og_image"><?php esc_html_e( 'Imagem Open Graph (1200x630)', 'tixaline' ); ?></label></th>
					<td>
						<input name="tixaline_settings[seo_og_image]" id="tx_seo_og_image" type="url" class="regular-text" value="<?php echo esc_attr( $s['seo_og_image'] ); ?>" placeholder="https://...">
						<button type="button" class="button tx-media-upload" data-target="tx_seo_og_image"><?php esc_html_e( 'Selecionar na Biblioteca', 'tixaline' ); ?></button>
					</td>
				</tr>
			</table>

			<?php submit_button( __( 'Salvar configurações', 'tixaline' ) ); ?>
		</form>
	</div>
	<?php
}
