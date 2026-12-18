/**
 * Interações e animações leves do tema Tixaline (sem jQuery).
 *
 * - Navbar transparente dinâmica no scroll + barra fina de progresso de leitura
 * - Entrada coreografada do Hero + reveal direcional no scroll (IntersectionObserver)
 * - Parallax fluido no scroll + movimento sutil ao mover o mouse (desktop)
 * - Entrada escalonada (stagger) dos cards na página /redes
 * - Compartilhar / copiar link com feedback acessível (aria-live)
 * - Modal acessível de QR Code gerado localmente
 * - Contador discreto de cliques via sendBeacon/fetch para o WordPress
 */
( function () {
	'use strict';

	document.documentElement.classList.add( 'tx-js' );

	const reducedMotion = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	const finePointer = window.matchMedia( '(hover: hover) and (pointer: fine)' ).matches;
	const cfg = window.tixalineConfig || {};
	const i18n = cfg.i18n || {};

	// 1. Entrada coreografada do Hero
	if ( document.querySelector( '.tx-hero-anim' ) ) {
		if ( reducedMotion ) {
			document.body.classList.add( 'tx-hero-ready' );
		} else {
			window.requestAnimationFrame( () => {
				window.requestAnimationFrame( () => {
					document.body.classList.add( 'tx-hero-ready' );
				} );
			} );
		}
	}

	// 2. Navbar transparente dinâmica + barra de progresso de scroll + parallax suave
	const headerWrap = document.querySelector( '.tx-header-wrap' );
	let progressBar = null;

	if ( headerWrap && ! reducedMotion ) {
		progressBar = document.createElement( 'div' );
		progressBar.className = 'tx-scroll-progress';
		progressBar.setAttribute( 'aria-hidden', 'true' );
		document.body.appendChild( progressBar );
	}

	const heroStage = document.querySelector( '.tx-hero__stage' );
	const orgLogoFrame = document.querySelector( '.tx-org__logo-frame' );
	let scrollRaf = null;
	let heroTiltX = 0;
	let heroTiltY = 0;
	let heroScrollY = 0;

	const applyHeroTransform = () => {
		if ( ! heroStage || reducedMotion ) return;
		heroStage.style.transform = `translate3d(${ heroTiltX.toFixed( 2 ) }px, ${ ( heroScrollY + heroTiltY ).toFixed( 2 ) }px, 0)`;
	};

	const updateOnScroll = () => {
		scrollRaf = null;
		const y = window.scrollY || window.pageYOffset || 0;

		// Estado de scroll da navbar transparente
		document.body.classList.toggle( 'is-scrolled', y > 24 );

		if ( reducedMotion ) {
			return;
		}

		// Progresso de leitura
		if ( progressBar ) {
			const docHeight = document.documentElement.scrollHeight - window.innerHeight;
			const ratio = docHeight > 0 ? Math.min( 1, Math.max( 0, y / docHeight ) ) : 0;
			progressBar.style.transform = `scaleX(${ ratio.toFixed( 4 ) })`;
		}

		// Parallax leve no palco do Hero (primeira dobra)
		if ( heroStage && y < window.innerHeight * 1.4 ) {
			heroScrollY = Math.min( 36, y * 0.06 );
			applyHeroTransform();
		}

		// Parallax discreto no logo da organização de e-sports
		if ( orgLogoFrame ) {
			const rect = orgLogoFrame.getBoundingClientRect();
			const vh = window.innerHeight;
			if ( rect.top < vh && rect.bottom > 0 ) {
				const offset = ( ( rect.top + rect.height / 2 ) / vh - 0.5 ) * 16;
				orgLogoFrame.style.transform = `translate3d(0, ${ offset.toFixed( 2 ) }px, 0)`;
			}
		}
	};

	const requestScrollUpdate = () => {
		if ( ! scrollRaf ) {
			scrollRaf = window.requestAnimationFrame( updateOnScroll );
		}
	};

	window.addEventListener( 'scroll', requestScrollUpdate, { passive: true } );
	updateOnScroll();

	// 3. Movimento sutil ao passar o mouse (desktop com mouse/trackpad)
	if ( ! reducedMotion && finePointer ) {
		const heroSection = document.querySelector( '.tx-hero' );
		if ( heroSection && heroStage ) {
			heroSection.addEventListener( 'mousemove', ( e ) => {
				const rect = heroSection.getBoundingClientRect();
				const nx = ( e.clientX - rect.left ) / rect.width - 0.5;
				const ny = ( e.clientY - rect.top ) / rect.height - 0.5;
				heroTiltX = nx * 12;
				heroTiltY = ny * 10;
				applyHeroTransform();
			}, { passive: true } );

			heroSection.addEventListener( 'mouseleave', () => {
				heroTiltX = 0;
				heroTiltY = 0;
				applyHeroTransform();
			} );
		}

		// Efeito magnético discreto nos botões CTA
		document.querySelectorAll( '.tx-cta-btn .wp-block-button__link' ).forEach( ( btn ) => {
			btn.addEventListener( 'mousemove', ( e ) => {
				const r = btn.getBoundingClientRect();
				const dx = ( ( e.clientX - r.left ) / r.width - 0.5 ) * 7;
				const dy = ( ( e.clientY - r.top ) / r.height - 0.5 ) * 5;
				btn.style.transform = `translate3d(${ dx.toFixed( 1 ) }px, ${ ( dy - 2 ).toFixed( 1 ) }px, 0)`;
			}, { passive: true } );

			btn.addEventListener( 'mouseleave', () => {
				btn.style.transform = '';
			} );
		} );
	}

	// 4. Reveal on scroll direcional (Homepage)
	const revealEls = document.querySelectorAll( '.tx-reveal' );
	if ( revealEls.length > 0 ) {
		if ( reducedMotion || ! ( 'IntersectionObserver' in window ) ) {
			revealEls.forEach( ( el ) => el.classList.add( 'is-visible' ) );
		} else {
			const observer = new IntersectionObserver(
				( entries ) => {
					entries.forEach( ( entry ) => {
						if ( entry.isIntersecting ) {
							entry.target.classList.add( 'is-visible' );
							observer.unobserve( entry.target );
						}
					} );
				},
				{ threshold: 0.14, rootMargin: '0px 0px -36px 0px' }
			);
			revealEls.forEach( ( el ) => observer.observe( el ) );
		}
	}

	// 5. Stagger na página /redes
	const redesShell = document.querySelector( '.tx-redes-shell' );
	if ( redesShell ) {
		if ( reducedMotion ) {
			redesShell.classList.add( 'is-ready' );
		} else {
			window.requestAnimationFrame( () => {
				redesShell.classList.add( 'is-ready' );
			} );
		}
	}

	// 6. Feedback acessível (aria-live) + cópia para área de transferência
	const statusRegion = document.querySelector( '[data-tx-status]' );
	const announce = ( message ) => {
		if ( statusRegion ) {
			statusRegion.textContent = '';
			window.setTimeout( () => {
				statusRegion.textContent = message;
			}, 30 );
		}
	};

	const copyToClipboard = async ( text ) => {
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			await navigator.clipboard.writeText( text );
			return true;
		}
		const area = document.createElement( 'textarea' );
		area.value = text;
		area.setAttribute( 'readonly', '' );
		area.style.position = 'fixed';
		area.style.opacity = '0';
		document.body.appendChild( area );
		area.select();
		const ok = document.execCommand( 'copy' );
		document.body.removeChild( area );
		return ok;
	};

	const flashButtonLabel = ( btn, tempText ) => {
		const labelEl = btn.querySelector( '.tx-util-btn__label' ) || btn;
		const original = labelEl.textContent;
		labelEl.textContent = tempText;
		window.setTimeout( () => {
			labelEl.textContent = original;
		}, 2200 );
	};

	const shareBtn = document.querySelector( '[data-tx-share]' );
	if ( shareBtn ) {
		shareBtn.addEventListener( 'click', async () => {
			const url = shareBtn.getAttribute( 'data-share-url' ) || window.location.href;

			if ( navigator.share ) {
				try {
					await navigator.share( {
						title: i18n.shareTitle || document.title,
						text: i18n.shareText || '',
						url,
					} );
					return;
				} catch ( err ) {
					if ( err && err.name === 'AbortError' ) {
						return;
					}
				}
			}

			try {
				await copyToClipboard( url );
				const msg = i18n.copied || 'Link copiado!';
				flashButtonLabel( shareBtn, msg );
				announce( msg );
			} catch ( _e ) {
				announce( i18n.copyError || 'Não foi possível copiar o link.' );
			}
		} );
	}

	document.querySelectorAll( '[data-tx-copy-url]' ).forEach( ( btn ) => {
		btn.addEventListener( 'click', async () => {
			const url = btn.getAttribute( 'data-tx-copy-url' ) || window.location.href;
			try {
				await copyToClipboard( url );
				const msg = i18n.copied || 'Link copiado!';
				flashButtonLabel( btn, msg );
				announce( msg );
			} catch ( _e ) {
				announce( i18n.copyError || 'Não foi possível copiar o link.' );
			}
		} );
	} );

	// 7. Modal acessível de QR Code
	const qrModal = document.getElementById( 'tx-qr-modal' );
	const qrOpenBtn = document.querySelector( '[data-tx-qr-open]' );
	const qrContainer = document.querySelector( '[data-tx-qr-container]' );
	let qrRendered = false;
	let lastFocused = null;

	const openQrModal = () => {
		if ( ! qrModal ) return;
		lastFocused = document.activeElement;

		if ( ! qrRendered && qrContainer && window.TixalineQR ) {
			const pageUrl = ( redesShell && redesShell.getAttribute( 'data-page-url' ) ) || window.location.href;
			qrContainer.innerHTML = window.TixalineQR.createSVG( pageUrl, '#040500', '#fdd7e6' );
			qrRendered = true;
		}

		qrModal.hidden = false;
		const closeBtn = qrModal.querySelector( '.tx-modal__close' );
		if ( closeBtn ) {
			closeBtn.focus();
		}
	};

	const closeQrModal = () => {
		if ( ! qrModal || qrModal.hidden ) return;
		qrModal.hidden = true;
		if ( lastFocused && typeof lastFocused.focus === 'function' ) {
			lastFocused.focus();
		}
	};

	if ( qrOpenBtn && qrModal ) {
		qrOpenBtn.addEventListener( 'click', openQrModal );
		qrModal.querySelectorAll( '[data-tx-qr-close]' ).forEach( ( el ) => {
			el.addEventListener( 'click', closeQrModal );
		} );
		document.addEventListener( 'keydown', ( event ) => {
			if ( event.key === 'Escape' && ! qrModal.hidden ) {
				closeQrModal();
			}
		} );
	}

	// 8. Contador de cliques nos links da /redes (sem atrasar navegação)
	const trackClick = ( redeId ) => {
		if ( ! redeId || ! cfg.clickEndpoint ) return;
		const endpoint = `${ cfg.clickEndpoint }${ encodeURIComponent( redeId ) }`;

		if ( navigator.sendBeacon ) {
			const payload = new Blob( [ '{}' ], { type: 'application/json' } );
			navigator.sendBeacon( endpoint, payload );
			return;
		}

		fetch( endpoint, {
			method: 'POST',
			keepalive: true,
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': cfg.restNonce || '',
			},
			body: '{}',
		} ).catch( () => {} );
	};

	document.querySelectorAll( '[data-tx-rede-id]' ).forEach( ( link ) => {
		link.addEventListener( 'click', () => {
			trackClick( link.getAttribute( 'data-tx-rede-id' ) );
		} );
	} );
} )();
