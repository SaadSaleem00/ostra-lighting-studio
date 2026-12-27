<?php
/** One lamp on a wall bracket, five things under it. The drawings use the same shapes and line weight as the logo. */
defined( 'ABSPATH' ) || exit;
function ostra_policy_art( $slug ) {
	$things = array(
		'shipping-returns' => '<path d="M150 330h180v130H150z" fill="#d9a566"/><path d="M150 330h180l-22-34H172z" fill="#efc286"/><path d="M225 296h30v72h-30z" fill="#fff6e8"/><path d="M172 428h46M172 442h30" stroke="#7a4e1d" stroke-width="5"/>',
		'privacy-policy'   => '<path d="M205 348v-26a35 35 0 0 1 70 0v26" fill="none" stroke="#e9ece6" stroke-width="15"/><rect x="172" y="344" width="136" height="116" rx="16" fill="#f0b62e"/><circle cx="240" cy="392" r="13" fill="#14201f"/><path d="M233 394h14l5 34h-24z" fill="#14201f"/>',
		'cookies'          => '<ellipse cx="240" cy="446" rx="138" ry="15" fill="#e9ece6"/><path d="M240 298a68 68 0 1 0 68 70 22 22 0 0 1-26-24 24 24 0 0 1-26-25 23 23 0 0 1-16-21z" fill="#d9a566"/><g fill="#5a3413"><circle cx="212" cy="342" r="9"/><circle cx="246" cy="366" r="8"/><circle cx="206" cy="386" r="8"/><circle cx="256" cy="406" r="9"/><circle cx="222" cy="414" r="6"/><circle cx="282" cy="382" r="6"/></g>',
		'terms'            => '<path d="M168 290h112l36 36v134H168z" fill="#fff6e8"/><path d="M280 290v36h36z" fill="#cfc5b2"/><path d="M192 334h64M192 356h98M192 378h98M192 400h52" stroke="#8b9794" stroke-width="6"/><path d="M196 436c12-20 20-20 22-6s12 8 20-2 14 2 22 2h20" fill="none" stroke="#e2492f" stroke-width="5"/>',
		'questions'        => '<path d="M193 350c0-28 20-46 48-46s48 17 48 42c0 32-42 32-42 62" fill="none" stroke="#fff6e8" stroke-width="22"/><circle cx="247" cy="444" r="15" fill="#e2492f"/>',
	);
	return '<svg class="policy-art" viewBox="0 0 480 500" aria-hidden="true"><defs><linearGradient id="beam" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffd9a0" stop-opacity=".75"/><stop offset="1" stop-color="#ffd9a0" stop-opacity=".12"/></linearGradient></defs>'
		. '<path class="art-beam" d="M168 170h144l118 290H50z" fill="url(#beam)"/><ellipse class="art-beam" cx="240" cy="460" rx="190" ry="24" fill="#ffd9a0" opacity=".45"/>'
		. ( $things[ $slug ] ?? $things['questions'] )
		. '<path d="M2400-22H240" stroke="currentColor" stroke-width="7"/><circle cx="240" cy="-22" r="8" fill="currentColor"/><g class="art-lamp"><path d="M240-22V84" stroke="currentColor" stroke-width="3"/><path class="logo-light" d="M178 172h124a62 40 0 0 1-124 0z"/><path d="M150 166a90 84 0 0 1 180 0z" fill="var(--art)"/></g></svg>';
}