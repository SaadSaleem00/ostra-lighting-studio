<?php
/** Drawings for the home page: lamps with faces, and a street in the evening. */
defined( 'ABSPATH' ) || exit;

/** A lamp as a character, at its real size from WooCommerce. Asleep until it gets the class is-awake. */
function ostra_character( $lamp ) {
	preg_match_all( '/(\d+)\s*cm/', $lamp['size'], $m );
	list( $h, $w ) = count( $m[1] ) > 1 ? array_map( 'intval', $m[1] ) : array( 40, 40 );
	$k     = min( 1.6, 100 / max( 1, $w ), 84 / max( 1, $h ) );
	$w    *= $k;
	$h    *= $k;
	$hangs = in_array( $lamp['shape'], array( 'piatto', 'campana' ), true );
	$x     = 60 - $w / 2;
	$y     = $hangs ? 32 : 130 - $h;
	// Where the face is, in percent of the outline, and how big the eyes are.
	$faces = array( 'fungo' => array( 34, 66, 27, 5 ), 'piatto' => array( 41, 59, 72, 5 ), 'perla' => array( 32, 68, 33, 5 ), 'gancio' => array( 76, 89, 52, 3.3 ), 'pila' => array( 34, 66, 57, 4.6 ), 'campana' => array( 39, 61, 50, 5 ) );
	$f     = $faces[ $lamp['shape'] ] ?? $faces['fungo'];
	$px    = function ( $p ) use ( $x, $w ) { return round( $x + $w * $p / 100, 1 ); };
	$py    = function ( $p ) use ( $y, $h ) { return round( $y + $h * $p / 100, 1 ); };
	$r     = $f[3];
	$rims  = array( 'fungo' => array( 0, 100, 42 ), 'piatto' => array( 0, 100, 100 ), 'campana' => array( 0, 100, 100 ), 'gancio' => array( 64, 100, 62 ) );
	if ( isset( $rims[ $lamp['shape'] ] ) ) {
		$rim  = $rims[ $lamp['shape'] ];
		$glow = sprintf( '<path class="fam-glow" d="M%s %sH%sL%s 130H%sz"/>', $px( $rim[0] ), $py( $rim[2] ), $px( $rim[1] ), $px( $rim[1] ) + 16, $px( $rim[0] ) - 16 );
	} else {
		$glow = sprintf( '<circle class="fam-glow" cx="60" cy="%s" r="58"/>', $py( 38 ) );
	}
	$face = '';
	foreach ( array( $f[0], $f[1] ) as $e ) {
		$cx    = $px( $e );
		$cy    = $py( $f[2] );
		$face .= sprintf( '<path class="fam-lid" d="M%1$s %2$sq%3$s %4$s %5$s 0"/><g class="fam-eye"><circle cx="%6$s" cy="%2$s" r="%7$s" fill="#fff"/><circle class="fam-pupil" cx="%6$s" cy="%2$s" r="%8$s"/></g>', $cx - $r, $cy, $r, $r * .9, $r * 2, $cx, $r, $r * .52 );
	}
	$mid   = ( $px( $f[0] ) + $px( $f[1] ) ) / 2;
	$face .= sprintf( '<path class="fam-mouth" d="M%s %sq%s %s %s 0"/>', $mid - $r * .7, $py( $f[2] ) + $r * 1.1, $r * .7, $r * .9, $r * 1.4 );
	return '<span class="fam-stage fam-' . ( $hangs ? 'hangs' : 'stands' ) . '" aria-hidden="true"><svg viewBox="0 0 120 130">' . $glow
		. ( $hangs ? sprintf( '<path class="fam-cord" d="M60-400V%s"/>', $y + 1 ) : '' )
		. sprintf( '<g class="fam-body fam-%s"><svg x="%s" y="%s" width="%s" height="%s" viewBox="0 0 100 100" preserveAspectRatio="none" overflow="visible">%s</svg>%s</g>', esc_attr( $lamp['shape'] ), $x, $y, $w, $h, ostra_outline( $lamp['shape'] ), $face )
		. sprintf( '</svg><i class="fam-z" style="left:%s%%;top:%s%%">z</i><i class="fam-z" style="left:%s%%;top:%s%%">z</i></span>', round( ( $px( $f[1] ) + 6 ) / 1.2, 1 ), round( ( $py( $f[2] ) - 16 ) / 1.3, 1 ), round( ( $px( $f[1] ) + 13 ) / 1.2, 1 ), round( ( $py( $f[2] ) - 25 ) / 1.3, 1 ) );
}

/** Seven houses. Every window knows when its lamp goes on and off. The first six ground floor windows show the real lamps. */
function ostra_street( $lamps, $hour = 20.5 ) {
	$houses = array(
		array( 30, 210, 270, '#e2492f', 'gable', 2, 2 ), array( 240, 170, 390, '#f4a6a0', 'flat', 2, 3 ), array( 410, 250, 250, '#3f7fd6', 'gable', 3, 1 ),
		array( 660, 190, 420, '#f0b62e', 'slope', 2, 4 ), array( 850, 280, 300, '#2f9c86', 'gable', 3, 2 ), array( 1130, 180, 400, '#b8593f', 'flat', 2, 3 ), array( 1310, 250, 260, '#e9d3b4', 'gable', 3, 1 ),
	);
	$count = 0;
	$out   = '';
	$win   = function ( $x, $y, $w, $h, $on, $off, $in = '' ) use ( $hour, &$count ) {
		$lit    = $hour >= $on && $hour < $off;
		$count += $lit ? 1 : 0;
		return sprintf( '<g class="win%s" data-on="%s" data-off="%s"><rect class="pane" x="%s" y="%s" width="%s" height="%s"/>%s<path class="sill" d="M%s %sh%s"/></g>', $lit ? ' is-lit' : '', $on, $off, $x, $y, $w, $h, $in, $x - 5, $y + $h + 3, $w + 10 );
	};
	foreach ( $houses as $i => $s ) {
		list( $x, $w, $h, $c, $roof, $cols, $rows ) = $s;
		$top  = 590 - $h;
		$out .= sprintf( '<g class="house" style="--c:%s"><path class="wall" d="M%s 590V%sh%sV590z"/>', $c, $x, $top, $w );
		if ( 'gable' === $roof ) {
			$out .= sprintf( '<path class="roof-shape" d="M%s %sL%s %sL%s %sz"/>', $x - 12, $top + 1, $x + $w / 2, $top - 84, $x + $w + 12, $top + 1 );
		} elseif ( 'slope' === $roof ) {
			$out .= sprintf( '<path class="roof-shape" d="M%s %sl26-58h%sl26 58z"/><path class="roof-shape" d="M%s %sv-46h22v46z"/>', $x - 6, $top + 1, $w - 40, $x + 30, $top - 50 );
		} else {
			$out .= sprintf( '<path class="roof-shape" d="M%s %sh%sv-16h-%sz"/>', $x - 7, $top + 1, $w + 14, $w + 14 );
		}
		// Upper windows.
		$gap = $w / $cols;
		for ( $r = 0; $r < $rows; $r++ ) {
			for ( $n = 0; $n < $cols; $n++ ) {
				$seed = ( $i * 7 + $r * 13 + $n * 29 ) % 17;
				$out .= $win( round( $x + $gap * ( $n + .5 ) - 18 ), $top + 28 + $r * 78, 36, 48, 17.3 + $seed * .21, 21.6 + ( ( $seed * 5 ) % 9 ) * .27 );
			}
		}
		// Ground floor: a big window with a lamp, and a door.
		$in   = '';
		$gx   = $x + ( $w < 200 ? 14 : 26 );
		$lamp = $lamps[ $i ] ?? null;
		if ( $lamp ) {
			$in = sprintf( '<svg class="house-lamp" style="--shade:%s" x="%s" y="%s" width="46" height="50" viewBox="0 0 100 100" preserveAspectRatio="xMidYMax meet" overflow="visible">%s</svg>', esc_attr( $lamp['shade'] ), $gx + 22, in_array( $lamp['shape'], array( 'piatto', 'campana' ), true ) ? 516 : 527, ostra_outline( $lamp['shape'] ) );
		} else {
			$in = sprintf( '<g class="cat" transform="translate(%s 577)"><path d="M0 0c-3-22 4-34 16-36l-2-13 9 7h8l9-7-1 14c8 6 6 20 3 27 6 0 10-6 9-16l5 1c2 16-6 23-16 23z"/><circle cx="21" cy="-34" r="2.200"/><circle cx="31" cy="-34" r="2.200"/></g>', $gx + 20 );
		}
		$out .= $win( $gx, 505, 90, 72, $lamp ? 16.9 + $i * .37 : 18.5, $lamp ? 22.9 + ( $i % 3 ) * .3 : 30, $in );
		$out .= sprintf( '<path class="door" d="M%1$s 590v-62a17 17 0 0 1 34 0v62z"/><circle class="knob" cx="%2$s" cy="560" r="2.500"/></g>', $x + $w - 58, $x + $w - 31 );
	}
	$post = '';
	foreach ( array( 6, 645, 1122, 1580 ) as $x ) {
		$post .= sprintf( '<g class="post-lamp"><path d="M%1$s 592v-120"/><path class="post-beam" d="M%2$s 474h20l30 118h-80z"/><circle cx="%1$s" cy="466" r="10"/></g>', $x, $x - 10 );
	}
	$stars = '';
	for ( $n = 0; $n < 46; $n++ ) {
		$stars .= sprintf( '<circle cx="%d" cy="%d" r="%s"/>', ( $n * 347 ) % 1600, 10 + ( $n * 149 ) % 330, 1 + $n % 3 * .6 );
	}
	return array(
		'count' => $count,
		'svg'   => '<svg class="street-view" viewBox="0 0 1600 640" preserveAspectRatio="xMidYMax slice" aria-hidden="true"><g class="stars">' . $stars . '</g><g class="sun" transform="translate(680 560)"><circle r="96" class="sun-touch"/><circle r="62" class="sun-ring"/><circle r="46" class="sun-ball"/></g><g class="moon" transform="translate(800 440)"><circle r="36"/><circle r="6" cx="-10" cy="-9"/><circle r="9" cx="11" cy="8"/></g>'
			. $out . $post . '<path class="pavement" d="M-2000 590h5600v600h-5600z"/></svg>',
	);
}