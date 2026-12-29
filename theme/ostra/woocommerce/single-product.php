<?php
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
$lamp  = ostra_lamp();
$specs = array( __( 'Size', 'ostra' ) => $lamp['size'], __( 'Material', 'ostra' ) => $lamp['material'], __( 'Bulb', 'ostra' ) => $lamp['bulb'], __( 'Cable', 'ostra' ) => $lamp['cable'] );
?>
<section class="viewer stage" style="--wall:<?php echo esc_attr( $lamp['wall'] ); ?>">
	<img class="stage-poster" src="<?php echo esc_url( $lamp['on'] ); ?>" alt="" width="1000" height="1000">
	<canvas id="viewer-canvas" tabindex="0" role="img" aria-label="<?php echo esc_attr( sprintf( __( '3D view of %s. Drag or use the arrow keys to look around it.', 'ostra' ), $lamp['name'] ) ); ?>" <?php echo ostra_stage_data( $lamp ); // phpcs:ignore ?>></canvas>
	<div class="viewer-text">
		<h1><?php echo esc_html( $lamp['name'] ); ?></h1>
		<p class="viewer-type"><?php echo esc_html( $lamp['type'] ); ?></p>
		<p><?php echo esc_html( $lamp['summary'] ); ?></p>
		<?php get_template_part( 'parts/buy', null, array( 'lamp' => $lamp, 'count' => true ) ); ?>
	</div>
	<p class="viewer-hint"><?php esc_html_e( 'Drag to look around', 'ostra' ); ?></p>
</section>
<div class="wrap lamp-detail">
	<div class="prose"><?php the_content(); ?><p><a href="<?php echo esc_url( add_query_arg( 'about', $lamp['slug'], home_url( '/contact/' ) ) ); ?>"><?php echo esc_html( sprintf( __( 'Ask the studio about %s', 'ostra' ), $lamp['name'] ) ); ?></a></p></div>
	<dl class="specs">
		<?php foreach ( array_filter( $specs ) as $label => $value ) : ?><div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div><?php endforeach; ?>
	</dl>
</div>
<section aria-labelledby="more-title">
	<div class="wrap section-head"><h2 id="more-title"><?php esc_html_e( 'Next to it on the wall', 'ostra' ); ?></h2></div>
	<?php get_template_part( 'parts/lamp-strip', null, array( 'lamps' => array_values( array_filter( ostra_lamps(), function ( $l ) use ( $lamp ) { return $l['slug'] !== $lamp['slug']; } ) ) ) ); ?>
</section>
<?php get_footer(); ?>