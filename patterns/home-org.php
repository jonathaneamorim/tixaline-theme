<?php
/**
 * Title: Organização de E-sports (Modelo) — Tixaline
 * Slug: tixaline/home-org
 * Categories: tixaline
 * Description: Modelo reutilizável opcional para exibir uma futura organização de e-sports. Insira pelo Editor do Site quando desejar adicionar uma nova organização.
 *
 * @package Tixaline
 */

$tixaline_org_logo = esc_url( get_template_directory_uri() . '/assets/images/org-logo-placeholder.svg' );
?>
<!-- wp:group {"tagName":"section","anchor":"organizacao","className":"tx-section tx-org","layout":{"type":"constrained"}} -->
<section id="organizacao" class="wp-block-group tx-section tx-org">
	<!-- wp:group {"className":"tx-org__panel tx-reveal tx-reveal--scale","layout":{"type":"constrained"}} -->
	<div class="wp-block-group tx-org__panel tx-reveal tx-reveal--scale">
		<!-- wp:columns {"verticalAlignment":"center","className":"tx-org__grid"} -->
		<div class="wp-block-columns are-vertically-aligned-center tx-org__grid">
			<!-- wp:column {"verticalAlignment":"center","width":"34%","className":"tx-org__logo-col tx-reveal tx-reveal--left"} -->
			<div class="wp-block-column is-vertically-aligned-center tx-org__logo-col tx-reveal tx-reveal--left" style="flex-basis:34%">
				<!-- wp:group {"className":"tx-org__logo-frame","layout":{"type":"constrained"}} -->
				<div class="wp-block-group tx-org__logo-frame">
					<!-- wp:image {"sizeSlug":"full","linkDestination":"none"} -->
					<figure class="wp-block-image size-full"><img src="<?php echo $tixaline_org_logo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" alt="Logo da organização de e-sports"/></figure>
					<!-- /wp:image -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column {"verticalAlignment":"center","width":"66%","className":"tx-org__content tx-reveal tx-reveal--right"} -->
			<div class="wp-block-column is-vertically-aligned-center tx-org__content tx-reveal tx-reveal--right" style="flex-basis:66%">
				<!-- wp:paragraph {"className":"tx-kicker"} -->
				<p class="tx-kicker"><span class="tx-kicker__num">03</span> <span class="tx-kicker__line" aria-hidden="true"></span> Organização de E-sports</p>
				<!-- /wp:paragraph -->

				<!-- wp:heading {"level":2,"className":"tx-org__title"} -->
				<h2 class="wp-block-heading tx-org__title">Criadora oficial da [Nome da Organização].</h2>
				<!-- /wp:heading -->

				<!-- wp:paragraph {"className":"tx-org__subtitle"} -->
				<p class="tx-org__subtitle">A Tixaline faz parte do elenco de criadores da organização — levando o caos organizado das lives também para campeonatos, watch parties e projetos especiais junto à comunidade.</p>
				<!-- /wp:paragraph -->

				<!-- wp:buttons {"className":"tx-org__actions"} -->
				<div class="wp-block-buttons tx-org__actions">
					<!-- wp:button {"className":"tx-cta-btn tx-cta-btn--outline"} -->
					<div class="wp-block-button tx-cta-btn tx-cta-btn--outline"><a class="wp-block-button__link wp-element-button" href="https://exemplo-org.com" target="_blank" rel="noreferrer noopener">Conhecer a organização</a></div>
					<!-- /wp:button -->
				</div>
				<!-- /wp:buttons -->
			</div>
			<!-- /wp:column -->
		</div>
		<!-- /wp:columns -->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->
