<?php
/**
 * The Ostra logo. The "o" is a lamp: a solid shade on top, a half circle of light below.
 * The other letters use one line weight, drawn by hand as paths.
 */
defined( 'ABSPATH' ) || exit;

function ostra_logo_letters() {
	// x is the point each letter hangs from in the footer, top is where its cord ends.
	return array(
		'o' => array( 'x' => 34, 'top' => 0, 'art' => '<path d="M2 32a32 32 0 0 1 64 0z" fill="currentColor"/><path class="logo-light" d="M5 38h58a29.6 29.6 0 0 1-58 0z"/>' ),
		's' => array( 'x' => 103, 'top' => 0, 'art' => '<path d="M122 17.5C118 10.500 111.500 7.500 103 7.500c-10 0-15.500 4.500-15.500 11.500C87.500 28.500 96 30 104 31.700c9 1.900 17 4.300 17 13.300 0 8-7 11.500-17 11.500-8.500 0-15-3.500-19-10.500"/>' ),
		't' => array( 'x' => 150, 'top' => -20, 'art' => '<path d="M150-20v60c0 11 5 16.500 15 16.500h5M137 7.500h32"/>' ),
		'r' => array( 'x' => 193, 'top' => 0, 'art' => '<path d="M193 64V0M193 32c0-16 8-24.500 25-24.500"/>' ),
		'a' => array( 'x' => 261, 'top' => 0, 'art' => '<circle cx="253" cy="32" r="24.500"/><path d="M277.500 0v64"/>' ),
	);
}

/** $hang = true gives every letter its own cord, for the footer. */
function ostra_logo( $hang = false ) {
	$out = sprintf( '<svg class="logo%s" viewBox="0 %d 287 %d" role="img" aria-label="Ostra" fill="none" stroke="none">', $hang ? ' is-hung' : '', $hang ? -78 : -22, $hang ? 146 : 88 );
	foreach ( ostra_logo_letters() as $key => $l ) {
		$art = 'o' === $key ? $l['art'] : '<g stroke="currentColor" stroke-width="15">' . $l['art'] . '</g>';
		if ( $hang ) {
			// A clear shape behind each letter makes it easy to push with the pointer.
			$out .= sprintf( '<g class="hang hang-%s" data-x="%d"><path class="hang-cord" d="M%2$d-150V%3$d" stroke="currentColor" stroke-width="2"/><rect x="%4$d" y="-22" width="56" height="88" fill="transparent"/>%5$s</g>', $key, $l['x'], $l['top'] + 2, $l['x'] - 28, $art );
		} else {
			$out .= $art;
		}
	}
	return $out . '</svg>';
}