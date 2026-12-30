<?php
/** The Studio page. The words come from the page in WordPress: an intro, then one design for each heading in order. */
get_header();
the_post();
$page = ostra_sections();
$part = $page['list'];
preg_match_all( '#<p[^>]*>(.*?)</p>#s', $page['intro'], $lead );
$lead    = array_map( 'wp_strip_all_tags', $lead[1] );
$presets = array( 'none' => __( 'No shade', 'ostra' ), 'fungo' => __( 'Like Fungo', 'ostra' ), 'piatto' => __( 'Like Piatto', 'ostra' ), 'campana' => __( 'Like Campana', 'ostra' ) );
$ranges  = array( 'width' => array( __( 'Width', 'ostra' ), 16, 76, 1, 40 ), 'height' => array( __( 'Height', 'ostra' ), 10, 44, 1, 22 ), 'drop' => array( __( 'Below the bulb', 'ostra' ), 0, 26, 1, 9 ), 'curve' => array( __( 'Shape', 'ostra' ), 0, 1, 0.01, 1 ) );
?>
<article class="studio">
	<section class="shade-room stage" style="--wall:#32458f">
		<img class="stage-poster" src="<?php echo esc_url( get_theme_file_uri( 'assets/img/piatto-on.webp' ) ); ?>" alt="" width="1000" height="1000">
		<canvas id="shade-canvas" aria-hidden="true" data-shade="#f0b62e" data-wall="#32458f"></canvas>
		<div class="shade-text">
			<h1><?php echo esc_html( $lead[0] ?? get_the_title() ); ?></h1>
			<?php foreach ( array_slice( $lead, 1 ) as $text ) { printf( '<p>%s</p>', esc_html( $text ) ); } ?>
			<div class="shade-tool" role="group" aria-label="<?php esc_attr_e( 'Shape a lampshade', 'ostra' ); ?>">
				<div class="pills"><?php foreach ( $presets as $id => $label ) { printf( '<button type="button" data-preset="%s" aria-pressed="false">%s</button>', esc_attr( $id ), esc_html( $label ) ); } ?></div>
				<div class="sliders"><?php foreach ( $ranges as $id => $r ) { printf( '<label><span>%1$s</span><input type="range" name="%2$s" min="%3$s" max="%4$s" step="%5$s" value="%6$s"><output></output></label>', esc_html( $r[0] ), esc_attr( $id ), esc_attr( $r[1] ), esc_attr( $r[2] ), esc_attr( $r[3] ), esc_attr( $r[4] ) ); } ?></div>
				<p class="verdict" data-out="verdict" aria-live="polite"></p>
				<dl><div><dt><?php esc_html_e( 'Light on the table', 'ostra' ); ?></dt><dd data-out="pool"></dd></div><div><dt><?php esc_html_e( 'Can you see the bulb?', 'ostra' ); ?></dt><dd data-out="bulb"></dd></div></dl>
				<a class="button button-light shade-send" data-base="<?php echo esc_url( home_url( '/contact/' ) ); ?>" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Send us this shape', 'ostra' ); ?></a>
			</div>
		</div>
	</section>

	<?php if ( isset( $part[0] ) ) : ?>
	<section class="wrap why"><h2><?php echo esc_html( $part[0]['name'] ); ?></h2><div class="prose"><?php echo $part[0]['html']; // phpcs:ignore -- filtered post content. ?></div></section>
	<?php endif; ?>

	<?php if ( isset( $part[1] ) ) : ?>
	<section class="scale" aria-labelledby="<?php echo esc_attr( $part[1]['id'] ); ?>">
		<div class="wrap scale-head"><h2 id="<?php echo esc_attr( $part[1]['id'] ); ?>"><?php echo esc_html( $part[1]['name'] ); ?></h2><div class="prose"><?php echo $part[1]['html']; // phpcs:ignore ?></div></div>
		<p class="wrap scale-hint"><?php esc_html_e( 'Swipe to see all six', 'ostra' ); ?> <span aria-hidden="true">&rarr;</span></p>
		<div class="scale-scroll" tabindex="0" role="region" aria-labelledby="<?php echo esc_attr( $part[1]['id'] ); ?>"><?php echo ostra_scale_drawing( ostra_lamps() ); // phpcs:ignore -- escaped in the function. ?></div>
	</section>
	<?php endif; ?>

	<?php if ( isset( $part[2] ) ) : ?>
	<section class="repair">
		<div class="repair-text">
			<h2><?php echo esc_html( $part[2]['name'] ); ?></h2>
			<div class="prose"><?php echo $part[2]['html']; // phpcs:ignore ?></div>
			<?php foreach ( ostra_repairs() as $i => $r ) : ?>
			<details name="repair" data-part="<?php echo esc_attr( $r[0] ); ?>" <?php echo 0 === $i ? 'open' : ''; ?>>
				<summary><?php echo esc_html( $r[1] ); ?></summary>
				<p><?php echo esc_html( $r[2] ); ?></p>
				<p class="repair-need"><strong><?php echo esc_html( $r[3] ); ?></strong> <strong><?php echo esc_html( $r[4] ); ?></strong></p>
			</details>
			<?php endforeach; ?>
		</div>
		<?php echo ostra_repair_drawing(); // phpcs:ignore -- fixed SVG. ?>
	</section>
	<?php endif; ?>

	<?php if ( isset( $part[3] ) ) : ?>
	<section class="built">
		<div class="wrap built-head"><h2><?php echo esc_html( $part[3]['name'] ); ?></h2><div class="prose"><?php echo $part[3]['html']; // phpcs:ignore ?></div></div>
		<div class="split stage" style="--wall:#17505c">
			<img class="stage-poster" src="<?php echo esc_url( get_theme_file_uri( 'assets/img/fungo-on.webp' ) ); ?>" alt="" width="1000" height="1000" loading="lazy">
			<canvas id="split-canvas" aria-hidden="true" data-shade="#e2492f" data-wall="#17505c"></canvas>
			<input class="split-range" type="range" min="4" max="96" value="55" aria-label="<?php esc_attr_e( 'Move between the finished lamp and its wireframe', 'ostra' ); ?>">
			<p class="split-left"><?php esc_html_e( 'What you see', 'ostra' ); ?></p>
			<p class="split-right"><?php esc_html_e( 'What the computer draws', 'ostra' ); ?></p>
		</div>
		<dl class="wrap facts">
			<div><dd data-out="triangles">–</dd><dt><?php esc_html_e( 'triangles drawn for the view above', 'ostra' ); ?></dt></div>
			<div><dd>0</dd><dt><?php esc_html_e( '3D model files. Every lamp is built by code in your browser.', 'ostra' ); ?></dt></div>
			<div><dd>0</dd><dt><?php esc_html_e( 'page builders. The theme and the plugin are custom.', 'ostra' ); ?></dt></div>
		</dl>
	</section>
	<?php endif; ?>

	<?php foreach ( array_slice( $part, 4 ) as $more ) : ?>
	<section class="wrap why"><h2><?php echo esc_html( $more['name'] ); ?></h2><div class="prose"><?php echo $more['html']; // phpcs:ignore ?></div></section>
	<?php endforeach; ?>
</article>
<?php get_footer(); ?>