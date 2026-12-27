<?php
get_header();
$lamps = ostra_lamps();
$first = $lamps[0] ?? null;
$apart = get_theme_file_uri( 'assets/img/fungo-apart.webp' );
?>
<div class="home-page home">
<?php if ( $first ) : ?>
<div class="backdrop stage" data-mode="hero" style="--wall:<?php echo esc_attr( $first['wall'] ); ?>">
	<img class="stage-poster" src="<?php echo esc_url( $first['on'] ); ?>" alt="" width="1000" height="1000">
	<?php if ( 'fungo' === $first['shape'] && '#e2492f' === $first['shade'] && file_exists( get_theme_file_path( 'assets/img/hero-wide.webp' ) ) ) : // An exact picture of the first 3D view, so the page is complete at once. ?>
	<picture class="backdrop-first"><source media="(max-aspect-ratio: 1/1)" srcset="<?php echo esc_url( ostra_asset( 'assets/img/hero-tall.webp' ) ); ?>"><img src="<?php echo esc_url( ostra_asset( 'assets/img/hero-wide.webp' ) ); ?>" alt="" width="1600" height="1000" fetchpriority="high"></picture>
	<?php endif; ?>
	<canvas id="home-canvas" aria-hidden="true" <?php echo ostra_stage_data( $first ); // phpcs:ignore -- escaped in the function. ?>></canvas>
</div>
<section class="hero">
	<div class="hero-text">
		<h1><?php echo esc_html( ostra_home_text( 'hero_title' ) ); ?></h1>
		<p><?php echo esc_html( ostra_home_text( 'hero_text' ) ); ?></p>
		<a class="button button-light hero-link" href="<?php echo esc_url( $first['url'] ); ?>"><?php echo esc_html( 'See ' . $first['name'] ); ?></a>
	</div>
	<div class="hero-picks" role="group" aria-label="<?php esc_attr_e( 'Choose a lamp', 'ostra' ); ?>">
		<?php foreach ( $lamps as $i => $lamp ) : ?>
			<button class="hero-pick" type="button" aria-pressed="<?php echo 0 === $i ? 'true' : 'false'; ?>" data-name="<?php echo esc_attr( $lamp['name'] ); ?>" data-url="<?php echo esc_url( $lamp['url'] ); ?>" data-poster="<?php echo esc_url( $lamp['on'] ); ?>" <?php echo ostra_stage_data( $lamp ); // phpcs:ignore ?>><i style="background:<?php echo esc_attr( $lamp['shade'] ); ?>"></i><?php echo esc_html( $lamp['name'] ); ?></button>
		<?php endforeach; ?>
	</div>
</section>

<section class="family" aria-labelledby="family-title">
	<div class="family-head">
		<h2 id="family-title"><?php esc_html_e( 'Six lamps, six characters', 'ostra' ); ?></h2>
		<p><?php esc_html_e( 'They sleep during the day. Wake one up and it will introduce itself.', 'ostra' ); ?> <strong class="fam-count" role="status"><?php echo esc_html( sprintf( __( '1 of %d awake', 'ostra' ), count( $lamps ) ) ); ?></strong></p>
	</div>
	<div class="fam-shelf">
		<?php foreach ( $lamps as $i => $lamp ) : ?>
		<a class="fam <?php echo 0 === $i ? 'is-awake is-talking' : ''; ?>" href="<?php echo esc_url( $lamp['url'] ); ?>" data-slug="<?php echo esc_attr( $lamp['slug'] ); ?>" data-wall="<?php echo esc_attr( $lamp['wall'] ); ?>" style="--shade:<?php echo esc_attr( $lamp['shade'] ); ?>;--i:<?php echo (int) $i; ?>"><?php echo ostra_character( $lamp ); // phpcs:ignore -- escaped in the function. ?><span><?php echo esc_html( $lamp['name'] ); ?></span></a>
		<?php endforeach; ?>
	</div>
	<div class="fam-cards" style="--wall:<?php echo esc_attr( $first['wall'] ); ?>">
		<?php foreach ( $lamps as $i => $lamp ) : ?>
		<div class="fam-card" data-for="<?php echo esc_attr( $lamp['slug'] ); ?>" <?php echo 0 === $i ? '' : 'hidden'; ?>>
			<div><p class="fam-says"><?php echo esc_html( $lamp['says'] ? $lamp['says'] : $lamp['summary'] ); ?></p><p class="fam-who"><?php echo esc_html( $lamp['name'] . ', ' . mb_strtolower( $lamp['type'] ) ); ?>. <a class="text-link" href="<?php echo esc_url( $lamp['url'] ); ?>"><?php echo esc_html( sprintf( __( 'Get to know %s', 'ostra' ), $lamp['name'] ) ); ?></a></p></div>
			<?php get_template_part( 'parts/buy', null, array( 'lamp' => $lamp ) ); ?>
		</div>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>

<?php $street = ostra_street( $lamps ); ?>
<section class="evening is-night" aria-labelledby="evening-title" style="--sky:rgb(98 70 131);--night:.767">
	<div class="evening-text">
		<h2 id="evening-title"><?php esc_html_e( 'A lamp is two objects. One you look at all day, and one you live inside at night.', 'ostra' ); ?></h2>
	</div>
	<?php echo $street['svg']; // phpcs:ignore -- escaped in the function. ?>
	<div class="evening-tool">
		<p class="evening-now"><span class="clock">20:30</span> <span class="lamps-on"><?php echo esc_html( sprintf( __( '%d lamps are on. Dinner.', 'ostra' ), $street['count'] ) ); ?></span></p>
		<label class="sliders"><span class="sr"><?php esc_html_e( 'Time of day', 'ostra' ); ?></span><span class="evening-hint" aria-hidden="true"><?php esc_html_e( 'Drag the sun down', 'ostra' ); ?></span><input type="range" min="12" max="24" step="0.05" value="20.5"></label>
	</div>
</section>

<section class="made" aria-labelledby="made-title" data-shade="#f0b62e" data-wall="#2b3a4a" data-poster="<?php echo esc_url( $apart ); ?>">
	<div class="made-pin">
		<div class="made-text">
			<h2 id="made-title"><?php esc_html_e( 'Made to come apart', 'ostra' ); ?></h2>
			<ol>
				<?php
				$steps = array(
					array( __( 'Shade', 'ostra' ), __( 'Steel, spun by hand, then enamelled. Colour outside, white inside, because white throws the light back down.', 'ostra' ) ),
					array( __( 'Bulb', 'ostra' ), __( 'A standard E27 screw fitting. When the bulb goes, you buy another one at the corner shop.', 'ostra' ) ),
					array( __( 'Stem', 'ostra' ), __( 'One turned piece. The cable runs through the middle, so a new cable takes ten minutes to fit.', 'ostra' ) ),
					array( __( 'Base', 'ostra' ), __( 'Solid and heavy on purpose. You can knock the shade with an elbow and it stays standing.', 'ostra' ) ),
				);
				foreach ( $steps as $i => $s ) { printf( '<li class="made-step %s"><h3><button type="button">%s</button></h3><p>%s</p></li>', 0 === $i ? 'is-current' : '', esc_html( $s[0] ), esc_html( $s[1] ) ); }
				?>
			</ol>
		</div>
	</div>
</section>

<section class="rooms" aria-labelledby="rooms-title">
	<div class="rooms-head">
		<h2 id="rooms-title"><?php esc_html_e( 'Come in, the lights are on', 'ostra' ); ?></h2>
		<p><?php esc_html_e( 'Every article in our journal is a room you can play with.', 'ostra' ); ?> <a class="text-link" href="<?php echo esc_url( get_permalink( get_option( 'page_for_posts' ) ) ); ?>"><?php esc_html_e( 'See the whole house', 'ostra' ); ?></a></p>
	</div>
	<div class="floors"><?php
		$rooms = new WP_Query( array( 'posts_per_page' => 3, 'ignore_sticky_posts' => true, 'no_found_rows' => true ) );
		while ( $rooms->have_posts() ) { $rooms->the_post(); get_template_part( 'parts/nook', null, array( 'tag' => 'h3' ) ); }
		wp_reset_postdata();
	?></div>
</section>
</div>
<?php get_footer(); ?>