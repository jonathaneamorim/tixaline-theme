<?php
/**
 * Title: Publicações do Blog — Tixaline
 * Slug: tixaline/home-blog
 * Categories: tixaline
 * Description: Seção editorial com as últimas publicações do blog e botão para a listagem completa em /blog. Nota: a Homepage ativa lê diretamente templates/front-page.html.
 *
 * @package Tixaline
 */
?>
<!-- wp:group {"tagName":"section","anchor":"blog","className":"tx-section tx-home-blog","layout":{"type":"constrained"}} -->
<section id="blog" class="wp-block-group tx-section tx-home-blog">
	<!-- wp:columns {"verticalAlignment":"bottom","className":"tx-home-blog__head tx-reveal"} -->
	<div class="wp-block-columns are-vertically-aligned-bottom tx-home-blog__head tx-reveal">
		<!-- wp:column {"verticalAlignment":"bottom","width":"68%"} -->
		<div class="wp-block-column is-vertically-aligned-bottom" style="flex-basis:68%">
			<!-- wp:paragraph {"className":"tx-kicker"} -->
			<p class="tx-kicker"><span class="tx-kicker__num">03</span> <span class="tx-kicker__line" aria-hidden="true"></span> Blog &amp; Guias</p>
			<!-- /wp:paragraph -->

			<!-- wp:heading {"level":2,"className":"tx-home-blog__title"} -->
			<h2 class="wp-block-heading tx-home-blog__title">Publicações do covil.</h2>
			<!-- /wp:heading -->

			<!-- wp:paragraph {"className":"tx-home-blog__subtitle"} -->
			<p class="tx-home-blog__subtitle">Tutoriais para o chat, bastidores das lives, eventos especiais e novidades da comunidade.</p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column {"verticalAlignment":"bottom","width":"32%","className":"tx-home-blog__action-col"} -->
		<div class="wp-block-column is-vertically-aligned-bottom tx-home-blog__action-col" style="flex-basis:32%">
			<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"right"}} -->
			<div class="wp-block-buttons">
				<!-- wp:button {"className":"tx-cta-btn tx-cta-btn--outline"} -->
				<div class="wp-block-button tx-cta-btn tx-cta-btn--outline"><a class="wp-block-button__link wp-element-button" href="/blog">Ver todas as publicações</a></div>
				<!-- /wp:button -->
			</div>
			<!-- /wp:buttons -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->

	<!-- wp:query {"queryId":10,"query":{"perPage":3,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","inherit":false},"className":"tx-home-blog__query tx-reveal"} -->
	<div class="wp-block-query tx-home-blog__query tx-reveal">
		<!-- wp:post-template {"className":"tx-blog-feed tx-blog-feed--home"} -->
			<!-- wp:group {"tagName":"article","className":"tx-post-card","layout":{"type":"default"}} -->
			<article class="wp-block-group tx-post-card">
				<!-- wp:post-featured-image {"isLink":true,"sizeSlug":"large","className":"tx-post-card__media"} /-->

				<!-- wp:group {"className":"tx-post-card__body","layout":{"type":"default"}} -->
				<div class="wp-block-group tx-post-card__body">
					<!-- wp:group {"className":"tx-post-card__meta","layout":{"type":"flex","flexWrap":"wrap"}} -->
					<div class="wp-block-group tx-post-card__meta">
						<!-- wp:post-date {"className":"tx-post-card__date"} /-->
						<!-- wp:post-terms {"term":"category","className":"tx-post-card__cats"} /-->
					</div>
					<!-- /wp:group -->

					<!-- wp:post-title {"level":3,"isLink":true,"className":"tx-post-card__title"} /-->

					<!-- wp:post-excerpt {"moreText":"Ler publicação","excerptLength":22,"className":"tx-post-card__excerpt"} /-->
				</div>
				<!-- /wp:group -->
			</article>
			<!-- /wp:group -->
		<!-- /wp:post-template -->

		<!-- wp:query-no-results -->
			<!-- wp:paragraph {"className":"tx-blog-empty"} -->
			<p class="tx-blog-empty">Nenhuma publicação disponível no momento.</p>
			<!-- /wp:paragraph -->
		<!-- /wp:query-no-results -->
	</div>
	<!-- /wp:query -->
</section>
<!-- /wp:group -->
