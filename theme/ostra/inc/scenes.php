<?php
/**
 * Journal scenes. One drawing per article, used twice: as a room in the house, and as the scene you can play with.
 * Every scene is 800 by 480 with the floor at y = 430. Moving parts have a data-m name that src/journal.js looks for.
 */
defined( 'ABSPATH' ) || exit;

function ostra_scene_wall( $id ) {
	$walls = array( 'pendant' => '#32458f', 'layers' => '#5b2b47', 'bulb' => '#7d4a34', 'screen' => '#234a3a', 'lining' => '#17505c' );
	return $walls[ $id ] ?? '#6b4e00';
}

/** Someone on a chair, facing right. The eye is at 176, 200. */
function ostra_sitter( $shirt, $skin, $hair ) {
	return '<path class="line" d="M112 236V430M112 348h92M196 348v82"/><path fill="#26343a" d="M126 318h92a18 18 0 0 1 18 18v94h-26v-82h-84z"/>'
		. sprintf( '<path fill="%1$s" d="M122 350V268c0-28 14-40 34-40s34 12 34 40v82z"/><circle cx="160" cy="198" r="27" fill="%2$s"/><path fill="%3$s" d="M131 206c-6-28 8-46 32-46 14 0 22 8 23 17-14 1-26 5-31 14-2 8-10 18-24 15z"/><circle cx="176" cy="200" r="2.600" fill="#14201f"/><path fill="%1$s" d="M160 262c22 12 40 18 66 18v14c-34 2-60-6-78-18z"/><circle cx="230" cy="287" r="8" fill="%2$s"/>', $shirt, $skin, $hair );
}

function ostra_scene( $id ) {
	$known = array( 'pendant', 'layers', 'bulb', 'screen', 'lining' );
	$id    = in_array( $id, $known, true ) ? $id : 'plain';
	$floor = '<rect class="floor" x="-3000" y="430" width="6800" height="900"/>';
	$glow  = '<defs><radialGradient id="g-' . $id . '"><stop offset="0" stop-color="#ffd58a" stop-opacity=".95"/><stop offset=".35" stop-color="#ffc46a" stop-opacity=".4"/><stop offset="1" stop-color="#ffc46a" stop-opacity="0"/></radialGradient><linearGradient id="b-' . $id . '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffdc9c" stop-opacity=".8"/><stop offset="1" stop-color="#ffdc9c" stop-opacity=".12"/></linearGradient></defs>';
	$art   = '';
	switch ( $id ) {
		case 'pendant':
			$art = $floor . '<path class="glow" data-m="beam" fill="url(#b-pendant)" d="M354 145.500h92L1042 430H-242z"/>'
				. ostra_sitter( '#e2492f', '#c98a62', '#2a1a14' ) . '<g transform="matrix(-1 0 0 1 800 0)">' . ostra_sitter( '#f4a6a0', '#8a5a3c', '#14201f' ) . '</g>'
				. '<path fill="#fff6e8" d="M205 288h390v11H205z"/><path fill="#d9cdb8" d="M240 299h13v131h-13zM547 299h13v131h-13z"/>'
				. '<path fill="#f0b62e" d="M262 279h58c-3 7-12 9-29 9s-26-2-29-9zM480 279h58c-3 7-12 9-29 9s-26-2-29-9z"/><path fill="#8fd3c8" d="M424 288v-34h5v-14h8v14h5v34z"/>'
				. '<path class="sight" data-m="look" d="M180 200H620"/><path class="sight is-bad" data-m="see" d="M180 200 396 128" visibility="hidden"/>'
				. '<g data-m="lamp" transform="translate(0 145.500)"><path class="cord-up" d="M400-56V-1400"/><circle class="bulb" cx="400" cy="-22" r="8"/><path fill="#f0b62e" d="M354 0c0-34 18-58 46-58s46 24 46 58z"/><path fill="#d79a16" d="M354-3h92v3h-92z"/></g>'
				. '<g class="measure"><path data-m="rule" d="M462 145.500V288M456 145.500h12M456 288h12"/><text data-m="cm" x="472" y="222">75 cm</text></g>';
			break;
		case 'layers':
			$art = $floor . '<g class="things"><path fill="#7a3f60" d="M330 150h84v108h-84z"/><path fill="#f4a6a0" d="M342 246c4-48 54-50 60 0z"/><circle cx="386" cy="180" r="11" fill="#f0b62e"/>'
				. '<path fill="#d79a6a" d="M150 330h170v84H150z"/><path fill="#b97c4e" d="M150 368h170v4H150zM232 330h4v84h-4z"/><path class="line" d="M166 414v16M304 414v16"/>'
				. '<path fill="#3f7fd6" d="M566 300c0-46 12-66 62-66s62 20 62 66v60H566z"/><path fill="#5c97e6" d="M552 318c0-14 28-14 28 0v26h96v-26c0-14 28-14 28 0v86H552z"/><path class="line" d="M566 404v26M690 404v26"/><path fill="#e2492f" d="M594 300l44-14 14 44-44 12z"/></g>'
				. '<rect data-m="dark" x="-3000" y="-1400" width="6800" height="2700" fill="#12060f" opacity=".34" pointer-events="none"/>'
				. '<path class="glow" data-m="ceiling" opacity="0" fill="url(#b-layers)" d="M422 92h96L1050 430H-110z"/><circle class="glow" data-m="corner" cx="222" cy="268" r="190" fill="url(#g-layers)"/><path class="glow" data-m="reading" fill="url(#b-layers)" d="M606 176h56l66 254H540z"/>'
				. '<path class="cord-up" d="M470 36V-1400"/><path fill="#f0b62e" d="M418 94c0-38 22-58 52-58s52 20 52 58z"/>'
				. '<g><path fill="#fff1dc" d="M196 312h52v18h-52zM192 290a8 8 0 0 1 8-8h44a8 8 0 0 1 0 28h-44a14 14 0 0 1-8-20zM198 262a8 8 0 0 1 8-8h32a13 13 0 0 1 0 26h-32a13 13 0 0 1-8-18zM204 238a8 8 0 0 1 8-8h20a11 11 0 0 1 0 22h-20a11 11 0 0 1-8-14z"/><path fill="#e2492f" d="M194 322h56v8h-56zM212 222h20v8h-20z"/></g>'
				. '<path class="line" stroke-width="5" d="M752 428V190c0-62-116-62-118-40"/><path fill="#2f9c86" d="M622 148h24l20 30h-64z"/><path fill="#2f9c86" d="M724 424h56v6h-56z"/>' . $floor;
			break;
		case 'bulb':
			$art = '<rect class="wall-in" x="-3000" y="-1400" width="6800" height="1830"/>' . $floor . '<circle class="glow" data-m="halo" cx="262" cy="228" r="250" fill="url(#g-bulb)"/><path fill="#e9d3b4" d="M130 330h610v14H130z"/><path fill="#c9ab84" d="M164 344h14v86h-14zM692 344h14v86h-14z"/>'
				. '<g data-m="still"><path fill="#d83a26" d="M404 268c0-20 14-30 30-26 16-4 30 6 30 26s-14 34-30 34-30-14-30-34z"/><path stroke="#3d5a22" stroke-width="4" fill="none" d="M434 243c0-9 4-14 10-17"/><path fill="#f3c31c" d="M452 270c6-16 28-22 42-14 8 1 13 5 14 10-3 18-20 28-36 26-12-1-22-10-20-22z"/><path fill="#5f9a2f" d="M368 276c0-16 8-22 12-34 2-8 14-8 16 0 4 12 14 18 14 34 0 16-10 24-22 24s-20-8-20-24z"/><path fill="#3f7fd6" d="M350 282h176c-4 34-34 48-88 48s-84-14-88-48z"/></g>'
				. '<g><path fill="#fff6e8" d="M572 178h118v152H572z"/><path fill="#e2492f" d="M572 178h118v30H572z"/><path fill="#d8c8ac" d="M690 178l18 12v128l-18 12z"/><g class="box-text"><text data-m="lm" x="584" y="240">800 lm</text><text data-m="k" x="584" y="275">2700 K</text><text data-m="cri" x="584" y="310">CRI 90</text></g></g>'
				. '<rect data-m="tint" class="tint-all" x="-3000" y="-1400" width="6800" height="2700" fill="#ffd9a8"/><rect data-m="dim" x="-3000" y="-1400" width="6800" height="2700" fill="#0d0705" opacity=".18"/>'
				. '<path fill="#f0ddc0" d="M236 290h52v40h-52z"/><circle data-m="globe" cx="262" cy="236" r="58" fill="#ffedd2"/>' . $floor;
			break;
		case 'screen':
			$art = $floor . '<path fill="#fff6e8" d="M300 300h380v11H300z"/><path fill="#d9cdb8" d="M330 311h12v119h-12zM642 311h12v119h-12z"/><path fill="#d9cdb8" d="M20 214h126v9H20zM640 214h126v9H640z"/><path fill="#8fd3c8" d="M738 214c-12 0-14-10-12-22h28c2 12 0 22-12 22z"/><path fill="#e2492f" d="M112 172h12v42h-12z"/><path fill="#f0b62e" d="M126 180h9v34h-9z"/>'
				. '<g transform="translate(66 0)">' . ostra_sitter( '#f0b62e', '#a86f4c', '#5a2d1a' ) . '</g>'
				. '<path fill="#26343a" d="M540 150h13v124h-13zM553 205h22v95h-12v-82h-10zM540 294h60v6h-60z"/><path data-m="face" fill="#a9d6ee" d="M535 154h5v116h-5z"/><path fill="#d9cdb8" d="M400 293h84v7h-84z"/>'
				. '<path class="ray" data-m="ray" d="M0 0" visibility="hidden"/><g data-m="lamp" transform="translate(500 300)"><path class="glow" data-m="cone" fill="url(#b-screen)" d="M-62-62h28L14 0h-140z"/><path class="line" stroke-width="5" d="M0-3V-84c0-34-48-34-48-10"/><path fill="#f4a6a0" d="M-54-96h12l15 34h-42z"/><path fill="#f4a6a0" d="M-20-7h40v7h-40z"/></g>';
			break;
		case 'lining':
			$art = $floor . '<path fill="#e9d3b4" d="M110 350h600v14H110z"/><path fill="#c9ab84" d="M144 364h14v66h-14zM662 364h14v66h-14z"/>'
				. '<path class="glow" data-m="beam" fill="#ffdc9c" opacity=".5" d="M252 212h296l104 138H148z"/>'
				. '<path data-m="paper" fill="#fff8ea" d="M452 344c22-16 50-16 74-4 24-12 52-12 74 4v6H452z"/><path stroke="#14201f" stroke-opacity=".4" stroke-width="2" fill="none" d="M526 340v10M468 338c14-7 28-8 44-3M540 335c16-5 30-4 44 3"/><path fill="#26343a" d="M448 348h156v5H448z"/>'
				. '<path fill="#f0b62e" d="M196 312h42v28a10 10 0 0 1-10 10h-22a10 10 0 0 1-10-10zM238 318c18-2 18 22 0 22v-6c9 0 9-10 0-10z"/>'
				. '<path fill="#e2492f" d="M384 210h32c0 84 10 104 44 126H340c34-22 44-42 44-126zM330 336h140a7 7 0 0 1 0 14H330a7 7 0 0 1 0-14z"/>'
				. '<path fill="#e2492f" d="M250 212C250 104 316 58 400 58s150 46 150 154z"/><ellipse data-m="lining" cx="400" cy="212" rx="150" ry="27" fill="#fff6e8"/><ellipse class="glow" data-m="spot" cx="400" cy="214" rx="92" ry="17" fill="#ffe2ad"/><g data-m="mirror" visibility="hidden"><ellipse cx="318" cy="211" rx="13" ry="6" fill="#fff"/><ellipse cx="482" cy="211" rx="13" ry="6" fill="#fff"/></g><circle class="bulb" cx="400" cy="211" r="17"/>';
			break;
		default:
			$art = $floor . '<path fill="#fff6e8" d="M230 330h390v12H230z"/><path fill="#d9cdb8" d="M262 342h13v88h-13zM575 342h13v88h-13z"/><path class="glow" fill="url(#b-plain)" d="M340 214h170l80 116H262z"/><path fill="#e2492f" d="M340 214c0-58 38-84 85-84s85 26 85 84zM416 214h18c0 74 6 88 28 106h-74c22-18 28-32 28-106zM382 320h86v10h-86z"/><path fill="#3f7fd6" d="M520 316h76v14h-76z"/><path fill="#f0b62e" d="M526 303h64v13h-64z"/>';
	}
	return sprintf( '<svg class="scene-art" viewBox="0 0 800 480" preserveAspectRatio="xMidYMax meet" aria-hidden="true">%s%s</svg>', $glow, $art );
}

/** The controls under a scene. They stay hidden until the script is ready, and the sentence is true for the starting position. */
function ostra_scene_tool( $id ) {
	$range = function ( $label, $name, $min, $max, $step, $value ) {
		return sprintf( '<label><span>%s</span><input type="range" name="%s" min="%s" max="%s" step="%s" value="%s"><output></output></label>', esc_html( $label ), $name, $min, $max, $step, $value );
	};
	$pill  = function ( $label, $value, $on ) {
		return sprintf( '<button type="button" data-set="%s" aria-pressed="%s">%s</button>', esc_attr( $value ), $on ? 'true' : 'false', esc_html( $label ) );
	};
	$tools = array(
		'pendant' => array( __( 'Move the lamp', 'ostra' ), '<div class="sliders">' . $range( __( 'Above the table', 'ostra' ), 'height', 30, 110, 1, 75 ) . '</div>', __( 'Just right. You see each other, not the bulb.', 'ostra' ) ),
		'layers'  => array( __( 'Switch the lamps', 'ostra' ), '<div class="pills">' . $pill( __( 'Ceiling', 'ostra' ), 'ceiling', false ) . $pill( __( 'Reading', 'ostra' ), 'reading', true ) . $pill( __( 'Corner', 'ostra' ), 'corner', true ) . '</div>', __( 'An evening. One lamp to read by, one so the room is not black.', 'ostra' ) ),
		'bulb'    => array( __( 'Change the bulb', 'ostra' ), '<div class="sliders">' . $range( __( 'Lumens', 'ostra' ), 'lm', 100, 1200, 50, 800 ) . $range( __( 'Kelvin', 'ostra' ), 'k', 2200, 6500, 100, 2700 ) . $range( 'CRI', 'cri', 70, 98, 1, 90 ) . '</div>', __( 'Warm, bright enough for dinner, and the fruit looks real.', 'ostra' ) ),
		'screen'  => array( __( 'Move the lamp', 'ostra' ), '<div class="pills">' . $pill( __( 'Behind you', 'ostra' ), 'back', false ) . $pill( __( 'Behind the screen', 'ostra' ), 'front', false ) . $pill( __( 'Beside the screen', 'ostra' ), 'side', true ) . '</div>', __( 'The light lands on your papers and stays off the screen.', 'ostra' ) ),
		'lining'  => array( __( 'Change the lining', 'ostra' ), '<div class="pills">' . $pill( __( 'Matt white', 'ostra' ), 'white', true ) . $pill( __( 'Shiny', 'ostra' ), 'shiny', false ) . $pill( __( 'Red', 'ostra' ), 'red', false ) . $pill( __( 'Black', 'ostra' ), 'black', false ) . '</div>', __( 'Bright and even. White paper looks white.', 'ostra' ) ),
	);
	if ( ! isset( $tools[ $id ] ) ) {
		return '';
	}
	return sprintf( '<figcaption class="scene-tool"><p class="verdict" data-out="verdict" aria-live="polite">%3$s</p><div class="scene-controls" role="group" aria-label="%1$s">%2$s</div></figcaption>', esc_attr( $tools[ $id ][0] ), $tools[ $id ][1], esc_html( $tools[ $id ][2] ) );
}
function ostra_minutes( $post = null ) {
	$n = max( 1, (int) round( str_word_count( wp_strip_all_tags( get_post( $post )->post_content ) ) / 200 ) );
	return sprintf( _n( '%d minute', '%d minutes', $n, 'ostra' ), $n );
}