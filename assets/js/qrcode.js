/**
 * Gerador de QR Code em SVG puro conforme ISO/IEC 18004 (Byte Mode, Nível L, versões 1–10).
 * Zero dependências externas, zero requisições a serviços de terceiros.
 * Expõe window.TixalineQR.createSVG(text, fgColor, bgColor).
 */
( function ( global ) {
	'use strict';

	// Parâmetros ISO/IEC 18004 (Nível L) por versão (1 a 10):
	// [version, totalCodewords, ecPerBlock, blocksG1, dataG1, blocksG2, dataG2, alignmentCenters]
	const VERSIONS = [
		null,
		[ 1, 26, 7, 1, 19, 0, 0, [] ],
		[ 2, 44, 10, 1, 34, 0, 0, [ 6, 18 ] ],
		[ 3, 70, 15, 1, 55, 0, 0, [ 6, 22 ] ],
		[ 4, 100, 20, 1, 80, 0, 0, [ 6, 26 ] ],
		[ 5, 134, 26, 1, 108, 0, 0, [ 6, 30 ] ],
		[ 6, 172, 18, 2, 68, 0, 0, [ 6, 34 ] ],
		[ 7, 196, 20, 2, 78, 0, 0, [ 6, 22, 38 ] ],
		[ 8, 242, 24, 2, 97, 0, 0, [ 6, 24, 42 ] ],
		[ 9, 292, 30, 2, 116, 0, 0, [ 6, 26, 46 ] ],
		[ 10, 346, 18, 2, 68, 2, 69, [ 6, 28, 50 ] ],
	];

	// Tabelas GF(256) com polinômio primitivo 0x11d
	const GF_EXP = new Uint8Array( 512 );
	const GF_LOG = new Uint8Array( 256 );
	( function initGF() {
		let x = 1;
		for ( let i = 0; i < 255; i++ ) {
			GF_EXP[ i ] = x;
			GF_LOG[ x ] = i;
			x <<= 1;
			if ( x & 0x100 ) {
				x ^= 0x11d;
			}
		}
		for ( let i = 255; i < 512; i++ ) {
			GF_EXP[ i ] = GF_EXP[ i - 255 ];
		}
	} )();

	const gfMul = ( a, b ) => ( a === 0 || b === 0 ? 0 : GF_EXP[ GF_LOG[ a ] + GF_LOG[ b ] ] );

	const rsGeneratorPoly = ( degree ) => {
		let poly = [ 1 ];
		for ( let i = 0; i < degree; i++ ) {
			const next = new Array( poly.length + 1 ).fill( 0 );
			for ( let j = 0; j < poly.length; j++ ) {
				next[ j ] ^= poly[ j ];
				next[ j + 1 ] ^= gfMul( poly[ j ], GF_EXP[ i ] );
			}
			poly = next;
		}
		return poly;
	};

	const rsEncode = ( data, ecLen ) => {
		const gen = rsGeneratorPoly( ecLen );
		const out = new Array( ecLen ).fill( 0 );
		for ( let i = 0; i < data.length; i++ ) {
			const factor = data[ i ] ^ out.shift();
			out.push( 0 );
			if ( factor !== 0 ) {
				for ( let j = 0; j < ecLen; j++ ) {
					out[ j ] ^= gfMul( gen[ j + 1 ], factor );
				}
			}
		}
		return out;
	};

	const utf8Bytes = ( str ) => {
		if ( typeof TextEncoder !== 'undefined' ) {
			return Array.from( new TextEncoder().encode( str ) );
		}
		const bytes = [];
		for ( let i = 0; i < str.length; i++ ) {
			bytes.push( str.charCodeAt( i ) & 0xff );
		}
		return bytes;
	};

	const pickVersion = ( byteLen ) => {
		for ( let v = 1; v <= 10; v++ ) {
			const info = VERSIONS[ v ];
			const totalData = info[ 3 ] * info[ 4 ] + info[ 5 ] * info[ 6 ];
			const charCountBits = v < 10 ? 8 : 16;
			const maxBytes = Math.floor( ( totalData * 8 - 4 - charCountBits ) / 8 );
			if ( byteLen <= maxBytes ) {
				return v;
			}
		}
		return 10;
	};

	const buildCodewords = ( bytes, version ) => {
		const info = VERSIONS[ version ];
		const totalData = info[ 3 ] * info[ 4 ] + info[ 5 ] * info[ 6 ];
		const bits = [];

		const pushBits = ( val, len ) => {
			for ( let i = len - 1; i >= 0; i-- ) {
				bits.push( ( val >>> i ) & 1 );
			}
		};

		// Modo Byte (0100)
		pushBits( 0b0100, 4 );
		pushBits( bytes.length, version < 10 ? 8 : 16 );
		for ( let i = 0; i < bytes.length; i++ ) {
			pushBits( bytes[ i ], 8 );
		}

		// Terminator + padding de bits até múltiplo de 8
		const capacityBits = totalData * 8;
		pushBits( 0, Math.min( 4, capacityBits - bits.length ) );
		while ( bits.length % 8 !== 0 ) {
			bits.push( 0 );
		}

		const dataBytes = [];
		for ( let i = 0; i < bits.length; i += 8 ) {
			let b = 0;
			for ( let j = 0; j < 8; j++ ) {
				b = ( b << 1 ) | bits[ i + j ];
			}
			dataBytes.push( b );
		}

		const pad = [ 0xec, 0x11 ];
		let padIdx = 0;
		while ( dataBytes.length < totalData ) {
			dataBytes.push( pad[ padIdx++ & 1 ] );
		}

		// Blocos de dados + correção Reed-Solomon intercalados
		const ecLen = info[ 2 ];
		const blocks = [];
		const ecBlocks = [];
		let offset = 0;

		const addGroup = ( count, size ) => {
			for ( let b = 0; b < count; b++ ) {
				const slice = dataBytes.slice( offset, offset + size );
				offset += size;
				blocks.push( slice );
				ecBlocks.push( rsEncode( slice, ecLen ) );
			}
		};

		addGroup( info[ 3 ], info[ 4 ] );
		addGroup( info[ 5 ], info[ 6 ] );

		const interleaved = [];
		const maxBlockLen = Math.max( info[ 4 ], info[ 6 ] );
		for ( let i = 0; i < maxBlockLen; i++ ) {
			for ( let b = 0; b < blocks.length; b++ ) {
				if ( i < blocks[ b ].length ) {
					interleaved.push( blocks[ b ][ i ] );
				}
			}
		}
		for ( let i = 0; i < ecLen; i++ ) {
			for ( let b = 0; b < ecBlocks.length; b++ ) {
				interleaved.push( ecBlocks[ b ][ i ] );
			}
		}

		return interleaved;
	};

	const computeFormatBits = ( mask ) => {
		// Nível L = 01
		const data = ( 0b01 << 3 ) | mask;
		let rem = data << 10;
		for ( let i = 14; i >= 10; i-- ) {
			if ( ( rem >>> i ) & 1 ) {
				rem ^= 0x537 << ( i - 10 );
			}
		}
		return ( ( data << 10 ) | rem ) ^ 0x5412;
	};

	const computeVersionBits = ( version ) => {
		let rem = version << 12;
		for ( let i = 17; i >= 12; i-- ) {
			if ( ( rem >>> i ) & 1 ) {
				rem ^= 0x1f25 << ( i - 12 );
			}
		}
		return ( version << 12 ) | rem;
	};

	const maskFunctions = [
		( r, c ) => ( r + c ) % 2 === 0,
		( r ) => r % 2 === 0,
		( _r, c ) => c % 3 === 0,
		( r, c ) => ( r + c ) % 3 === 0,
		( r, c ) => ( Math.floor( r / 2 ) + Math.floor( c / 3 ) ) % 2 === 0,
		( r, c ) => ( ( r * c ) % 2 ) + ( ( r * c ) % 3 ) === 0,
		( r, c ) => ( ( ( r * c ) % 2 ) + ( ( r * c ) % 3 ) ) % 2 === 0,
		( r, c ) => ( ( ( r + c ) % 2 ) + ( ( r * c ) % 3 ) ) % 2 === 0,
	];

	const placeFormatBits = ( grid, size, mask ) => {
		const fmt = computeFormatBits( mask );
		// Bit 14 (MSB) -> Bit 0 (LSB), conforme ISO/IEC 18004 Figura 25
		const bit = ( idx ) => ( fmt >>> idx ) & 1;

		// Cópia 1: ao redor do finder superior-esquerdo (bit 14 em (8,0) até bit 0 em (0,8))
		grid[ 8 ][ 0 ] = bit( 14 );
		grid[ 8 ][ 1 ] = bit( 13 );
		grid[ 8 ][ 2 ] = bit( 12 );
		grid[ 8 ][ 3 ] = bit( 11 );
		grid[ 8 ][ 4 ] = bit( 10 );
		grid[ 8 ][ 5 ] = bit( 9 );
		grid[ 8 ][ 7 ] = bit( 8 );
		grid[ 8 ][ 8 ] = bit( 7 );
		grid[ 7 ][ 8 ] = bit( 6 );
		grid[ 5 ][ 8 ] = bit( 5 );
		grid[ 4 ][ 8 ] = bit( 4 );
		grid[ 3 ][ 8 ] = bit( 3 );
		grid[ 2 ][ 8 ] = bit( 2 );
		grid[ 1 ][ 8 ] = bit( 1 );
		grid[ 0 ][ 8 ] = bit( 0 );

		// Cópia 2: 7 bits à esquerda inferior (bit 14..8) + 8 bits à direita superior (bit 7..0)
		// Preserva o Dark Module obrigatório em (size - 8, 8) = 1.
		for ( let i = 0; i < 7; i++ ) {
			grid[ size - 1 - i ][ 8 ] = bit( 14 - i );
		}
		grid[ size - 8 ][ 8 ] = 1;
		for ( let i = 0; i < 8; i++ ) {
			grid[ 8 ][ size - 8 + i ] = bit( 7 - i );
		}
	};

	const penaltyScore = ( grid, size ) => {
		let score = 0;

		// Regra 1: sequências >= 5 módulos iguais por linha/coluna
		for ( let r = 0; r < size; r++ ) {
			let runRow = 1;
			let runCol = 1;
			for ( let c = 1; c < size; c++ ) {
				if ( grid[ r ][ c ] === grid[ r ][ c - 1 ] ) {
					runRow++;
					if ( runRow === 5 ) score += 3;
					else if ( runRow > 5 ) score += 1;
				} else {
					runRow = 1;
				}

				if ( grid[ c ][ r ] === grid[ c - 1 ][ r ] ) {
					runCol++;
					if ( runCol === 5 ) score += 3;
					else if ( runCol > 5 ) score += 1;
				} else {
					runCol = 1;
				}
			}
		}

		// Regra 2: blocos 2x2 da mesma cor
		for ( let r = 0; r < size - 1; r++ ) {
			for ( let c = 0; c < size - 1; c++ ) {
				const v = grid[ r ][ c ];
				if ( v === grid[ r ][ c + 1 ] && v === grid[ r + 1 ][ c ] && v === grid[ r + 1 ][ c + 1 ] ) {
					score += 3;
				}
			}
		}

		// Regra 4: equilíbrio escuro/claro
		let dark = 0;
		for ( let r = 0; r < size; r++ ) {
			for ( let c = 0; c < size; c++ ) {
				if ( grid[ r ][ c ] === 1 ) dark++;
			}
		}
		const pct = ( dark * 100 ) / ( size * size );
		score += Math.floor( Math.abs( pct - 50 ) / 5 ) * 10;

		return score;
	};

	const buildMatrix = ( text ) => {
		const bytes = utf8Bytes( text );
		const version = pickVersion( bytes.length );
		const size = version * 4 + 17;
		const codewords = buildCodewords( bytes, version );

		const baseGrid = Array.from( { length: size }, () => new Int8Array( size ).fill( 0 ) );
		const isFunc = Array.from( { length: size }, () => new Uint8Array( size ) );

		const setFunc = ( r, c, val ) => {
			if ( r >= 0 && r < size && c >= 0 && c < size ) {
				baseGrid[ r ][ c ] = val ? 1 : 0;
				isFunc[ r ][ c ] = 1;
			}
		};

		const drawFinder = ( row, col ) => {
			for ( let dr = -1; dr <= 7; dr++ ) {
				for ( let dc = -1; dc <= 7; dc++ ) {
					const r = row + dr;
					const c = col + dc;
					if ( r < 0 || r >= size || c < 0 || c >= size ) {
						continue;
					}
					const inOuter = dr >= 0 && dr <= 6 && dc >= 0 && dc <= 6;
					const onBorder = dr === 0 || dr === 6 || dc === 0 || dc === 6;
					const inCore = dr >= 2 && dr <= 4 && dc >= 2 && dc <= 4;
					setFunc( r, c, inOuter && ( onBorder || inCore ) );
				}
			}
		};

		drawFinder( 0, 0 );
		drawFinder( 0, size - 7 );
		drawFinder( size - 7, 0 );

		// Timing patterns
		for ( let i = 8; i < size - 8; i++ ) {
			setFunc( 6, i, i % 2 === 0 );
			setFunc( i, 6, i % 2 === 0 );
		}

		// Alignment patterns (pula apenas os 3 cantos ocupados por finder patterns)
		const align = VERSIONS[ version ][ 7 ];
		for ( let i = 0; i < align.length; i++ ) {
			for ( let j = 0; j < align.length; j++ ) {
				const isFinderCorner =
					( i === 0 && j === 0 ) ||
					( i === 0 && j === align.length - 1 ) ||
					( i === align.length - 1 && j === 0 );
				if ( isFinderCorner ) {
					continue;
				}
				const r = align[ i ];
				const c = align[ j ];
				for ( let dr = -2; dr <= 2; dr++ ) {
					for ( let dc = -2; dc <= 2; dc++ ) {
						const dist = Math.max( Math.abs( dr ), Math.abs( dc ) );
						setFunc( r + dr, c + dc, dist !== 1 );
					}
				}
			}
		}

		// Reserva das áreas de Format Info + Dark Module
		for ( let i = 0; i <= 8; i++ ) {
			if ( ! isFunc[ 8 ][ i ] ) setFunc( 8, i, 0 );
			if ( ! isFunc[ i ][ 8 ] ) setFunc( i, 8, 0 );
		}
		for ( let i = 0; i < 8; i++ ) {
			setFunc( 8, size - 8 + i, 0 );
			setFunc( size - 8 + i, 8, 0 );
		}
		setFunc( size - 8, 8, 1 );

		// Version info (versões >= 7)
		if ( version >= 7 ) {
			const vBits = computeVersionBits( version );
			for ( let i = 0; i < 18; i++ ) {
				const b = ( vBits >>> i ) & 1;
				const a = Math.floor( i / 3 );
				const pos = size - 11 + ( i % 3 );
				setFunc( a, pos, b );
				setFunc( pos, a, b );
			}
		}

		// Escrita dos bits de dados em zigue-zague (sem máscara ainda)
		let bitIdx = 0;
		const totalBits = codewords.length * 8;
		let upward = true;

		for ( let col = size - 1; col >= 1; col -= 2 ) {
			if ( col === 6 ) {
				col = 5;
			}
			for ( let step = 0; step < size; step++ ) {
				const row = upward ? size - 1 - step : step;
				for ( let dx = 0; dx < 2; dx++ ) {
					const c = col - dx;
					if ( isFunc[ row ][ c ] ) {
						continue;
					}
					let b = 0;
					if ( bitIdx < totalBits ) {
						b = ( codewords[ bitIdx >>> 3 ] >>> ( 7 - ( bitIdx & 7 ) ) ) & 1;
						bitIdx++;
					}
					baseGrid[ row ][ c ] = b;
				}
			}
			upward = ! upward;
		}

		// Avalia as 8 máscaras oficiais e seleciona a de menor penalidade
		let bestGrid = null;
		let bestScore = Infinity;

		for ( let m = 0; m < 8; m++ ) {
			const fn = maskFunctions[ m ];
			const candidate = baseGrid.map( ( row ) => Int8Array.from( row ) );

			for ( let r = 0; r < size; r++ ) {
				for ( let c = 0; c < size; c++ ) {
					if ( ! isFunc[ r ][ c ] && fn( r, c ) ) {
						candidate[ r ][ c ] ^= 1;
					}
				}
			}

			placeFormatBits( candidate, size, m );
			const score = penaltyScore( candidate, size );
			if ( score < bestScore ) {
				bestScore = score;
				bestGrid = candidate;
			}
		}

		return bestGrid;
	};

	const createSVG = ( text, fgColor, bgColor ) => {
		const fg = fgColor || '#040500';
		const bg = bgColor || '#fdd7e6';
		const grid = buildMatrix( String( text || '' ) );
		const size = grid.length;
		const quiet = 4; // Quiet zone obrigatória de 4 módulos (ISO/IEC 18004)
		const full = size + quiet * 2;
		const paths = [];

		for ( let r = 0; r < size; r++ ) {
			for ( let c = 0; c < size; c++ ) {
				if ( grid[ r ][ c ] === 1 ) {
					paths.push( `M${ c + quiet },${ r + quiet }h1v1h-1z` );
				}
			}
		}

		return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${ full } ${ full }" shape-rendering="crispEdges" role="img" aria-label="QR Code"><rect width="${ full }" height="${ full }" fill="${ bg }"/><path d="${ paths.join( '' ) }" fill="${ fg }"/></svg>`;
	};

	global.TixalineQR = { createSVG };
} )( window );
