<?php
/**
 * Title: Hero — Tixaline
 * Slug: tixaline/home-hero
 * Categories: tixaline
 * Description: Pattern reutilizável do Hero. Nota: a Homepage ativa lê diretamente templates/front-page.html.
 *
 * @package Tixaline
 */

$tixaline_hero_media = esc_url( get_template_directory_uri() . '/assets/images/tixaline-hero.gif' );
?>
<!-- wp:group {"tagName":"section","className":"tx-section tx-hero","layout":{"type":"constrained"}} -->
<section class="wp-block-group tx-section tx-hero">
	<!-- wp:columns {"verticalAlignment":"center","className":"tx-hero__grid"} -->
	<div class="wp-block-columns are-vertically-aligned-center tx-hero__grid">
		<!-- wp:column {"verticalAlignment":"center","width":"58%","className":"tx-hero__copy"} -->
		<div class="wp-block-column is-vertically-aligned-center tx-hero__copy" style="flex-basis:58%">
			<!-- wp:paragraph {"className":"tx-kicker tx-hero-anim"} -->
			<p class="tx-kicker tx-hero-anim"><span class="tx-kicker__num">01</span> <span class="tx-kicker__line" aria-hidden="true"></span> Influênciadora &amp; Streamer</p>
			<!-- /wp:paragraph -->

			<!-- wp:heading {"level":1,"className":"tx-hero__title tx-hero-anim"} -->
			<h1 class="wp-block-heading tx-hero__title tx-hero-anim">Oi, eu sou a <span class="tx-hero__highlight">Tixaline.</span></h1>
			<!-- /wp:heading -->

			<!-- wp:paragraph {"className":"tx-hero__lead tx-hero-anim"} -->
			<p class="tx-hero__lead tx-hero-anim">Gameplay, sustos, risadas, desafios e um pouco de caos organizado. Sempre descobrindo um jogo novo (ou passando vergonha em algum clássico). <strong>Seja bem-vindo ao covil da Tixa!</strong> 🖤</p>
			<!-- /wp:paragraph -->

			<!-- wp:paragraph {"className":"tx-hero__subtext tx-hero-anim"} -->
			<p class="tx-hero__subtext tx-hero-anim">Conheça um pouco sobre mim e descubra onde me acompanhar!</p>
			<!-- /wp:paragraph -->

			<!-- wp:buttons {"className":"tx-hero__actions tx-hero-anim"} -->
			<div class="wp-block-buttons tx-hero__actions tx-hero-anim">
				<!-- wp:button {"className":"tx-cta-btn"} -->
				<div class="wp-block-button tx-cta-btn"><a class="wp-block-button__link wp-element-button" href="/redes">Acompanhar as lives</a></div>
				<!-- /wp:button -->
			</div>
			<!-- /wp:buttons -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column {"verticalAlignment":"center","width":"42%","className":"tx-hero__media-col tx-hero-anim"} -->
		<div class="wp-block-column is-vertically-aligned-center tx-hero__media-col tx-hero-anim" style="flex-basis:42%">
			<!-- wp:group {"className":"tx-hero__stage","layout":{"type":"constrained"}} -->
			<div class="wp-block-group tx-hero__stage">
				<!-- wp:image {"sizeSlug":"full","linkDestination":"none"} -->
				<figure class="wp-block-image size-full"><img src="<?php echo $tixaline_hero_media; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" alt="Tixaline — streamer e Influênciadora digital"/></figure>
				<!-- /wp:image -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</section>
<!-- /wp:group -->
