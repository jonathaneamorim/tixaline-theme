/**
 * Background animado único do tema Tixaline (Homepage, /blog e /redes).
 *
 * 1. Malha de gradiente lenta em tons de rosa claros da paleta (#fdd7e6 -> #ffbcd9).
 * 2. Partículas pixel art configuráveis:
 *    - Modo "snow" (ativo por padrão): spritesheet 16x6 (640x240 -> 40x40 por célula)
 *      com linhas 0..4 animadas em 16 frames (rotação/tumble 3D em 3 escalas)
 *      + linha 5 com 16 variações estáticas de cristais e flocos distantes.
 *    - Modo "sakura" (guardado pronto para alternar): spritesheet 16x5 (640x200 -> 40x40).
 * 3. Pausa automática em visibilitychange e respeito a prefers-reduced-motion / dispositivos fracos.
 */
( function () {
	'use strict';

	const motionQuery = window.matchMedia( '(prefers-reduced-motion: reduce)' );

	const isLowEndDevice = () => {
		const lowCores = typeof navigator.hardwareConcurrency === 'number' && navigator.hardwareConcurrency <= 2;
		const lowMemory = typeof navigator.deviceMemory === 'number' && navigator.deviceMemory <= 2;
		const saveData = Boolean( navigator.connection && navigator.connection.saveData );
		return lowCores || lowMemory || saveData;
	};

	const shouldAnimate = () => ! motionQuery.matches && ! isLowEndDevice();

	/* =========================================================================
	   Camada 1: Malha de gradiente lenta (#tx-bg-canvas)
	   ========================================================================= */
	const initGradientMesh = () => {
		const canvas = document.getElementById( 'tx-bg-canvas' );
		if ( ! canvas || ! canvas.getContext ) {
			return null;
		}

		const ctx = canvas.getContext( '2d', { alpha: false } );
		if ( ! ctx ) {
			return null;
		}

		const nodes = [
			{
				colorInner: 'rgba(255, 188, 217, 0.92)',
				colorMid: 'rgba(255, 188, 217, 0.45)',
				cx: 0.2,
				cy: 0.22,
				rx: 0.22,
				ry: 0.2,
				radius: 0.78,
				periodMs: 32000,
				phase: 0.5,
			},
			{
				colorInner: 'rgba(254, 140, 173, 0.44)',
				colorMid: 'rgba(255, 188, 217, 0.22)',
				cx: 0.8,
				cy: 0.28,
				rx: 0.22,
				ry: 0.24,
				radius: 0.68,
				periodMs: 38000,
				phase: 2.2,
			},
			{
				colorInner: 'rgba(234, 69, 83, 0.14)',
				colorMid: 'rgba(254, 140, 173, 0.18)',
				cx: 0.54,
				cy: 0.82,
				rx: 0.26,
				ry: 0.18,
				radius: 0.64,
				periodMs: 28000,
				phase: 4.1,
			},
		];

		let width = 0;
		let height = 0;
		let lastFrame = 0;
		const frameInterval = 1000 / 24;

		const resize = () => {
			const vw = Math.max( 320, window.innerWidth );
			const vh = Math.max( 320, window.innerHeight );
			const scale = Math.min( 0.28, 360 / vw );

			width = Math.max( 160, Math.round( vw * scale ) );
			height = Math.max( 160, Math.round( vh * scale ) );

			canvas.width = width;
			canvas.height = height;
		};

		const draw = ( timestamp, force ) => {
			if ( ! force && timestamp - lastFrame < frameInterval ) {
				return;
			}
			lastFrame = timestamp;

			const baseGrad = ctx.createLinearGradient( 0, 0, width * 0.85, height );
			baseGrad.addColorStop( 0, '#fdd7e6' );
			baseGrad.addColorStop( 0.52, '#fdd7e6' );
			baseGrad.addColorStop( 1, '#ffbcd9' );
			ctx.fillStyle = baseGrad;
			ctx.fillRect( 0, 0, width, height );

			const maxDim = Math.max( width, height );

			for ( let i = 0; i < nodes.length; i++ ) {
				const n = nodes[ i ];
				const angle = ( ( timestamp % n.periodMs ) / n.periodMs ) * Math.PI * 2 + n.phase;
				const x = ( n.cx + Math.cos( angle ) * n.rx ) * width;
				const y = ( n.cy + Math.sin( angle * 0.85 ) * n.ry ) * height;
				const r = n.radius * maxDim;

				const grad = ctx.createRadialGradient( x, y, 0, x, y, r );
				grad.addColorStop( 0, n.colorInner );
				grad.addColorStop( 0.48, n.colorMid );
				grad.addColorStop( 1, 'rgba(253, 215, 230, 0)' );

				ctx.fillStyle = grad;
				ctx.fillRect( 0, 0, width, height );
			}
		};

		resize();
		draw( performance.now(), true );
		canvas.classList.add( 'is-active' );

		return { resize, draw };
	};

	/* =========================================================================
	   Camada 2: Partículas Pixel Art (#tx-sakura-canvas) — Snow (padrão) | Sakura
	   ========================================================================= */
	const initPixelParticles = () => {
		const canvas = document.getElementById( 'tx-sakura-canvas' );
		if ( ! canvas || ! canvas.getContext ) {
			return null;
		}

		const mode = canvas.getAttribute( 'data-particle-mode' ) || 'snow';
		if ( mode === 'none' ) {
			return null;
		}

		const isSnow = mode === 'snow';
		const src = isSnow
			? canvas.getAttribute( 'data-snow-src' )
			: canvas.getAttribute( 'data-sakura-src' );

		if ( ! src ) {
			return null;
		}

		const ctx = canvas.getContext( '2d' );
		if ( ! ctx ) {
			return null;
		}

		const COLS = 16;
		const ROWS = isSnow ? 6 : 5;
		const sprite = new Image();
		let spriteReady = false;
		let cellW = 40;
		let cellH = 40;

		let vw = 0;
		let vh = 0;
		let dpr = 1;
		let particles = [];
		let lastScrollY = window.scrollY || 0;
		let scrollImpulse = 0;

		const rand = ( min, max ) => min + Math.random() * ( max - min );
		const randInt = ( min, maxInclusive ) => Math.floor( rand( min, maxInclusive + 0.999 ) );

		window.addEventListener(
			'scroll',
			() => {
				const currentY = window.scrollY || 0;
				const delta = currentY - lastScrollY;
				lastScrollY = currentY;
				scrollImpulse = Math.max( -48, Math.min( 48, scrollImpulse + delta * 0.14 ) );
			},
			{ passive: true }
		);

		const createSnowflake = ( randomY ) => {
			// 3 camadas: 0 = fundo distante, 1 = intermediário, 2 = primeiro plano
			const roll = Math.random();
			const depth = roll < 0.38 ? 0 : roll < 0.76 ? 1 : 2;

			let row = 3;
			let staticCol = -1; // -1 = linha animada de 16 frames; >=0 = cristal único da linha 5
			let scale = 1;
			let speedY = 26;
			let opacity = 0.78;
			let swayAmp = 16;
			let fps = 7;
			let windFactor = 0.5;
			let scrollFactor = 0.22;

			if ( depth === 0 ) {
				// Flocos pequenos ao fundo: alterna entre linha 4 animada e cristais pequenos da linha 5 (c8..c15)
				if ( Math.random() < 0.55 ) {
					row = 4;
				} else {
					row = 5;
					staticCol = randInt( 8, 15 );
				}
				scale = 1;
				speedY = rand( 14, 24 );
				opacity = rand( 0.52, 0.72 );
				swayAmp = rand( 8, 16 );
				fps = rand( 4.5, 7 );
				windFactor = 0.35;
				scrollFactor = 0.12;
			} else if ( depth === 1 ) {
				// Flocos médios: linha 3 animada ou cristais médios variados da linha 5 (c4..c10)
				if ( Math.random() < 0.65 ) {
					row = 3;
				} else {
					row = 5;
					staticCol = randInt( 4, 10 );
				}
				scale = 1;
				speedY = rand( 22, 36 );
				opacity = rand( 0.72, 0.88 );
				swayAmp = rand( 14, 26 );
				fps = rand( 6, 9.5 );
				windFactor = 0.65;
				scrollFactor = 0.24;
			} else {
				// Cristais grandes em destaque: linhas 0, 1, 2 animadas ou cristais únicos c0..c3 da linha 5
				if ( Math.random() < 0.78 ) {
					const styleRoll = Math.random();
					row = styleRoll < 0.42 ? 0 : styleRoll < 0.74 ? 1 : 2;
				} else {
					row = 5;
					staticCol = randInt( 0, 3 );
				}
				scale = Math.random() < 0.28 ? 1.25 : 1;
				speedY = rand( 30, 46 );
				opacity = rand( 0.84, 0.98 );
				swayAmp = rand( 20, 36 );
				fps = rand( 7.5, 11 );
				windFactor = 0.95;
				scrollFactor = 0.38;
			}

			const drawSize = Math.round( cellW * scale );

			return {
				x: rand( -drawSize, vw + drawSize ),
				y: randomY ? rand( -drawSize, vh + drawSize ) : rand( -drawSize * 2.2, -drawSize * 0.4 ),
				depth,
				row,
				staticCol,
				drawSize,
				frame: rand( 0, COLS ),
				fps,
				dir: Math.random() < 0.5 ? 1 : -1,
				speedY,
				swayAmp,
				swayFreq: rand( 0.45, 1.05 ),
				swayPhase: rand( 0, Math.PI * 2 ),
				windFactor,
				scrollFactor,
				opacity,
			};
		};

		const createSakuraPetal = ( randomY ) => {
			const roll = Math.random();
			const depth = roll < 0.34 ? 0 : roll < 0.72 ? 1 : 2;

			let row = 2;
			let scale = 1;
			let speedY = 30;
			let opacity = 0.75;
			let swayAmp = 26;
			let fps = 10;
			let windFactor = 0.7;
			let scrollFactor = 0.3;

			if ( depth === 0 ) {
				row = 4;
				speedY = rand( 15, 25 );
				opacity = rand( 0.48, 0.66 );
				swayAmp = rand( 10, 20 );
				fps = rand( 6, 9 );
				windFactor = 0.45;
				scrollFactor = 0.12;
			} else if ( depth === 1 ) {
				row = 3;
				speedY = rand( 25, 40 );
				opacity = rand( 0.66, 0.84 );
				swayAmp = rand( 20, 36 );
				fps = rand( 8, 12 );
				windFactor = 0.75;
				scrollFactor = 0.25;
			} else {
				const styleRoll = Math.random();
				row = styleRoll < 0.5 ? 2 : styleRoll < 0.82 ? 1 : 0;
				scale = Math.random() < 0.35 ? 1.25 : 1;
				speedY = rand( 34, 52 );
				opacity = rand( 0.8, 0.96 );
				swayAmp = rand( 30, 52 );
				fps = rand( 10, 14 );
				windFactor = 1.05;
				scrollFactor = 0.42;
			}

			const drawSize = Math.round( cellW * scale );

			return {
				x: rand( -drawSize, vw + drawSize ),
				y: randomY ? rand( -drawSize, vh + drawSize ) : rand( -drawSize * 2.2, -drawSize * 0.4 ),
				depth,
				row,
				staticCol: -1,
				drawSize,
				frame: rand( 0, COLS ),
				fps,
				dir: Math.random() < 0.5 ? 1 : -1,
				speedY,
				swayAmp,
				swayFreq: rand( 0.75, 1.55 ),
				swayPhase: rand( 0, Math.PI * 2 ),
				windFactor,
				scrollFactor,
				opacity,
			};
		};

		const createParticle = ( randomY ) => ( isSnow ? createSnowflake( randomY ) : createSakuraPetal( randomY ) );

		const getTargetCount = () => {
			if ( vw < 640 ) {
				return isSnow ? 34 : 16;
			}
			if ( vw < 1100 ) {
				return isSnow ? 52 : 24;
			}
			return isSnow ? 72 : 32;
		};

		const resize = () => {
			vw = Math.max( 320, window.innerWidth );
			vh = Math.max( 320, window.innerHeight );
			dpr = Math.min( window.devicePixelRatio || 1, 2 );

			canvas.width = Math.round( vw * dpr );
			canvas.height = Math.round( vh * dpr );

			const target = getTargetCount();
			if ( particles.length === 0 ) {
				for ( let i = 0; i < target; i++ ) {
					particles.push( createParticle( true ) );
				}
			} else if ( particles.length < target ) {
				while ( particles.length < target ) {
					particles.push( createParticle( true ) );
				}
			} else if ( particles.length > target ) {
				particles.length = target;
			}

			particles.sort( ( a, b ) => a.depth - b.depth );
		};

		const draw = ( dtSec, timeSec, animate ) => {
			if ( ! spriteReady ) {
				return;
			}

			ctx.setTransform( dpr, 0, 0, dpr, 0, 0 );
			ctx.clearRect( 0, 0, vw, vh );
			ctx.imageSmoothingEnabled = false;

			// Neve oscila suavemente para os dois lados; Sakura tem brisa lateral contínua
			const globalWind = isSnow
				? Math.sin( timeSec * 0.21 ) * 11 + Math.sin( timeSec * 0.53 ) * 5
				: 14 + Math.sin( timeSec * 0.27 ) * 12 + Math.sin( timeSec * 0.68 ) * 6;

			const frameScrollStep = scrollImpulse * 0.14;
			scrollImpulse *= 0.86;
			if ( Math.abs( scrollImpulse ) < 0.05 ) {
				scrollImpulse = 0;
			}

			for ( let i = 0; i < particles.length; i++ ) {
				const p = particles[ i ];

				if ( animate ) {
					const swayAngle = timeSec * p.swayFreq + p.swayPhase;
					const swayVel = Math.sin( swayAngle ) * p.swayAmp;
					const flutterLift = isSnow
						? 0.88 + 0.18 * Math.abs( Math.cos( swayAngle ) )
						: 0.72 + 0.36 * Math.abs( Math.cos( swayAngle ) );

					p.x += ( globalWind * p.windFactor + swayVel ) * dtSec;
					p.y += p.speedY * flutterLift * dtSec - frameScrollStep * p.scrollFactor;

					if ( p.staticCol < 0 ) {
						p.frame = ( p.frame + p.dir * p.fps * dtSec ) % COLS;
						if ( p.frame < 0 ) {
							p.frame += COLS;
						}
					}

					if ( p.y > vh + p.drawSize + 12 ) {
						p.y = -p.drawSize - rand( 4, 48 );
						p.x = rand( -p.drawSize, vw + p.drawSize );
					} else if ( p.y < -p.drawSize * 3 ) {
						p.y = vh + p.drawSize;
						p.x = rand( -p.drawSize, vw + p.drawSize );
					}

					if ( p.x > vw + p.drawSize + 24 ) {
						p.x = -p.drawSize - rand( 4, 20 );
					} else if ( p.x < -p.drawSize - 24 ) {
						p.x = vw + p.drawSize + rand( 4, 20 );
					}
				}

				const col = p.staticCol >= 0 ? p.staticCol : Math.floor( p.frame ) % COLS;
				const sx = col * cellW;
				const sy = p.row * cellH;
				const dx = Math.round( p.x - p.drawSize / 2 );
				const dy = Math.round( p.y - p.drawSize / 2 );

				ctx.globalAlpha = p.opacity;
				ctx.drawImage( sprite, sx, sy, cellW, cellH, dx, dy, p.drawSize, p.drawSize );
			}

			ctx.globalAlpha = 1;
		};

		resize();

		sprite.decoding = 'async';
		sprite.onload = () => {
			cellW = Math.floor( sprite.naturalWidth / COLS ) || 40;
			cellH = Math.floor( sprite.naturalHeight / ROWS ) || 40;
			spriteReady = true;
			draw( 0, 0, false );
			canvas.classList.add( 'is-active' );
		};
		sprite.src = src;

		return { resize, draw };
	};

	/* =========================================================================
	   Loop único unificado (baixo custo + pausa em visibilitychange)
	   ========================================================================= */
	const mesh = initGradientMesh();
	const particlesLayer = initPixelParticles();

	if ( ! mesh && ! particlesLayer ) {
		return;
	}

	let rafId = null;
	let lastTs = 0;

	const tick = ( now ) => {
		if ( document.hidden || ! shouldAnimate() ) {
			rafId = null;
			return;
		}

		const dtMs = lastTs ? Math.min( 50, now - lastTs ) : 16.6;
		lastTs = now;

		if ( mesh ) {
			mesh.draw( now, false );
		}
		if ( particlesLayer ) {
			particlesLayer.draw( dtMs / 1000, now / 1000, true );
		}

		rafId = window.requestAnimationFrame( tick );
	};

	const start = () => {
		if ( shouldAnimate() && ! document.hidden && ! rafId ) {
			lastTs = 0;
			rafId = window.requestAnimationFrame( tick );
		}
	};

	const stop = () => {
		if ( rafId ) {
			window.cancelAnimationFrame( rafId );
			rafId = null;
		}
	};

	document.addEventListener( 'visibilitychange', () => {
		if ( document.hidden ) {
			stop();
		} else {
			start();
		}
	} );

	let resizeTimer = null;
	window.addEventListener( 'resize', () => {
		window.clearTimeout( resizeTimer );
		resizeTimer = window.setTimeout( () => {
			if ( mesh ) {
				mesh.resize();
				mesh.draw( performance.now(), true );
			}
			if ( particlesLayer ) {
				particlesLayer.resize();
				particlesLayer.draw( 0, performance.now() / 1000, false );
			}
		}, 180 );
	}, { passive: true } );

	if ( typeof motionQuery.addEventListener === 'function' ) {
		motionQuery.addEventListener( 'change', () => {
			if ( shouldAnimate() ) {
				start();
			} else {
				stop();
				if ( mesh ) mesh.draw( 0, true );
				if ( particlesLayer ) particlesLayer.draw( 0, 0, false );
			}
		} );
	}

	start();
} )();
