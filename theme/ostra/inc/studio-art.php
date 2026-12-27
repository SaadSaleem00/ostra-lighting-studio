<?php
/** Line drawings for the Studio page. */
defined( 'ABSPATH' ) || exit;

/** Outlines in a 100 by 100 box. They are stretched to each lamp's real size from WooCommerce. */
function ostra_outline( $shape ) {
	$art = array(
		'fungo'   => '<path class="tint" d="M0 42C0 12 24 0 50 0s50 12 50 42z"/><path d="M42 42c0 34-4 44-22 51h60c-18-7-22-17-22-51z"/><path d="M16 93h68v7H16z"/>',
		'piatto'  => '<path class="tint" d="M0 100 37 38l5-26h16l5 26 37 62z"/>',
		'perla'   => '<path class="tint" d="M19 72h62v28H19z"/><path d="M50 0c28 0 50 16 50 37 0 16-13 29-31 35H31C13 66 0 53 0 37 0 16 22 0 50 0z"/>',
		'gancio'  => '<path d="M20 94V26C20-7 80-10 82 30"/><path class="tint" d="M0 94h56v6H0z"/><path class="tint" d="M77 30h11l12 32H64z"/>',
		'pila'    => '<path class="tint" d="M14 88h72v12H14zM36 0h28v8H36z"/><rect x="0" y="67" width="100" height="21" rx="16"/><rect x="5" y="47" width="90" height="20" rx="15"/><rect x="11" y="27.500" width="78" height="19.500" rx="14"/><rect x="17" y="8" width="66" height="19.500" rx="13"/>',
		'campana' => '<path class="tint" d="M0 100c14-9 20-29 22-54C24 15 36 0 50 0s26 15 28 46c2 25 8 45 22 54z"/>',
	);
	return $art[ $shape ] ?? $art['fungo'];
}

/** Every lamp on one sheet, 1 unit = 1 centimetre. Sizes are read from the products, so the drawing is never out of date. */
function ostra_scale_drawing( $lamps ) {
	$x    = 16;
	$out  = '';
	$desk = 92;
	foreach ( $lamps as $lamp ) {
		if ( ! preg_match_all( '/(\d+)\s*cm/', $lamp['size'], $m ) || count( $m[1] ) < 2 ) {
			continue;
		}
		list( $h, $w ) = array_map( 'intval', $m[1] );
		$hangs = in_array( $lamp['shape'], array( 'piatto', 'campana' ), true );
		$top   = $hangs ? 22 : $desk - $h;
		$mid   = $x + $w / 2;
		$out  .= sprintf( '<a href="%s" class="drawn" style="--tint:%s" aria-label="%s">', esc_url( $lamp['url'] ), esc_attr( $lamp['shade'] ), esc_attr( $lamp['name'] . ', ' . $lamp['size'] ) );
		$out  .= sprintf( '<rect x="%s" y="0" width="%s" height="112" fill="transparent"/>', $x - 4, $w + 10 );
		if ( $hangs ) {
			$out .= sprintf( '<path class="ink" pathLength="1" d="M%1$s 0V%2$s"/>', $mid, $top );
		}
		$out .= sprintf( '<svg class="ink" x="%s" y="%s" width="%s" height="%s" viewBox="0 0 100 100" preserveAspectRatio="none" overflow="visible">%s</svg>', $x, $top, $w, $h, str_replace( array( '<path ', '<rect ' ), array( '<path pathLength="1" ', '<rect pathLength="1" ' ), ostra_outline( $lamp['shape'] ) ) );
		// Size lines: height on the right, width underneath.
		$out .= sprintf( '<path class="size" d="M%1$s %2$sV%3$sM%4$s %2$sh3M%4$s %3$sh3"/>', $x + $w + 3, $top, $top + $h, $x + $w + 1.5 );
		$out .= sprintf( '<text class="cm" x="%s" y="%s">%d</text>', $x + $w + 4.6, $top + $h / 2 + 1.1, $h );
		$under = $hangs ? $top + $h + 3 : $desk + 3.6;
		$out  .= sprintf( '<path class="size" d="M%1$s %3$sH%2$sM%1$s %4$sv3M%2$s %4$sv3"/>', $x, $x + $w, $under, $under - 1.5 );
		$out  .= sprintf( '<text class="cm" x="%s" y="%s" text-anchor="middle">%d</text><text class="name" x="%s" y="107.500" text-anchor="middle">%s</text></a>', $mid, $under + 4.4, $w, $mid, esc_html( $lamp['name'] ) );
		$x += $w + 19;
	}
	$cup = $x;
	$end = $x + 16;
	return sprintf( '<svg class="sheet" viewBox="0 0 %1$s 112" role="group" aria-label="%2$s"><defs><pattern id="ten" width="10" height="10" patternUnits="userSpaceOnUse" y="2"><path d="M10 0H0v10" class="grid"/></pattern></defs><rect width="%1$s" height="100" fill="url(#ten)"/><path class="desk" d="M0 %3$sH%1$s"/>', $end, esc_attr__( 'All lamps drawn to the same scale', 'ostra' ), $desk )
		. $out
		. sprintf( '<svg class="ink" x="%s" y="%s" width="11" height="8" viewBox="0 0 110 80" overflow="visible"><path pathLength="1" d="M4 0h76c0 46-10 80-38 80S4 46 4 0z"/><path pathLength="1" d="M79 14c36-6 36 38-9 38"/></svg><text class="cm" x="%s" y="107.500" text-anchor="middle">%s</text></svg>', $cup, $desk - 8, $cup + 4, esc_html__( 'A cup', 'ostra' ) );
}

/** Fungo, taken apart. Each group is one part you can replace. */
function ostra_repair_drawing() {
	return '<svg class="repair-art" viewBox="0 0 420 640" aria-hidden="true">'
		. '<path class="axis" d="M210 20V600"/>'
		. '<g data-part="shade"><path d="M50 160C50 70 120 30 210 30s160 40 160 130z"/><path d="M50 160h320" /></g>'
		. '<g data-part="bulb"><path d="M210 190c26 0 44 18 44 42 0 22-20 30-22 50h-44c-2-20-22-28-22-50 0-24 18-42 44-42z"/><path d="M190 282h40v9h-40zM192 291h36v9h-36zM196 300h28l-6 9h-16z"/></g>'
		. '<g data-part="holder"><path d="M178 332h64v34h-64zM188 366h44v14h-44z"/></g>'
		. '<g data-part="stem"><path d="M188 404h44c0 84 6 104 58 128H130c52-24 58-44 58-128z"/></g>'
		. '<g data-part="base"><path d="M108 556h204a10 10 0 0 1 10 10v12a10 10 0 0 1-10 10H108a10 10 0 0 1-10-10v-12a10 10 0 0 1 10-10z"/></g>'
		. '<g data-part="cable"><path class="wire" d="M322 574c40 0 58-14 58-44s-30-34-30-62"/><rect x="334" y="420" width="32" height="50" rx="9"/><path class="wire" d="M350 420c0-30 40-30 40-70"/></g></svg>';
}
function ostra_repairs() {
	return array(
		array( 'bulb', __( 'The bulb is dead', 'ostra' ), __( 'Let it cool, unscrew it, and screw in a new one. Any E27 bulb up to 8 W LED fits.', 'ostra' ), __( '1 minute', 'ostra' ), __( 'No tools', 'ostra' ) ),
		array( 'shade', __( 'The shade is dented', 'ostra' ), __( 'Lift the shade straight up. It rests on the stem and has no screws. Put the new one on the same way.', 'ostra' ), __( '1 minute', 'ostra' ), __( 'No tools', 'ostra' ) ),
		array( 'cable', __( 'The cable or switch is broken', 'ostra' ), __( 'Unplug the lamp and stop using it. The cable and switch come as one part. Ask an electrician if you have never fitted one.', 'ostra' ), __( '10 minutes', 'ostra' ), __( 'Screwdriver', 'ostra' ) ),
		array( 'holder', __( 'It flickers', 'ostra' ), __( 'Try another bulb first, because that is usually the reason. If it still flickers, unplug it and replace the bulb holder.', 'ostra' ), __( '10 minutes', 'ostra' ), __( 'Screwdriver', 'ostra' ) ),
		array( 'base', __( 'It wobbles', 'ostra' ), __( 'One screw under the base holds the stem. Turn the lamp over and tighten it.', 'ostra' ), __( '2 minutes', 'ostra' ), __( 'Screwdriver', 'ostra' ) ),
	);
}