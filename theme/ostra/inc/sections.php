<?php
/** Splits a page at its headings, so a template can design each part while the text stays editable in WordPress. */
defined( 'ABSPATH' ) || exit;
function ostra_sections() {
	$html  = apply_filters( 'the_content', get_the_content() );
	$parts = preg_split( '/(?=<h2[ >])/', $html );
	$out   = array( 'intro' => array_shift( $parts ), 'html' => $html, 'list' => array() );
	foreach ( $parts as $part ) {
		preg_match( '#<h2[^>]*>(.*?)</h2>#s', $part, $m );
		$name          = wp_strip_all_tags( $m[1] ?? '' );
		$out['list'][] = array( 'id' => sanitize_title( $name ), 'name' => $name, 'html' => preg_replace( '#<h2[^>]*>.*?</h2>#s', '', $part, 1 ) );
	}
	return $out;
}