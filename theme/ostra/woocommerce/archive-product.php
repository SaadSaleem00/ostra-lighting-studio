<?php
/** The collection: a 3D room you walk through, then a table to compare the lamps. */
defined( 'ABSPATH' ) || exit;
get_header();
$lamps = array();
while ( have_posts() ) { the_post(); $lamps[] = ostra_lamp(); }
$types = array_values( array_unique( array_column( $lamps, 'type' ) ) );
$title = is_product_category() ? single_term_title( '', false ) . 's' : __( 'Six lamps, one room', 'ostra' );
?>
<?php if ( $lamps ) : ?>
<div class="room" style="--wall:<?php echo esc_attr( $lamps[0]['wall'] ); ?>">
	<div class="room-view"><canvas id="room-canvas" aria-hidden="true"></canvas>
		<nav class="room-marks" aria-label="<?php esc_attr_e( 'Go to a lamp', 'ostra' ); ?>">
			<?php foreach ( $lamps as $lamp ) { printf( '<a href="#%s">%s</a>', esc_attr( $lamp['slug'] ), esc_html( $lamp['name'] ) ); } ?>
		</nav>
	</div>
	<section class="room-intro">
		<h1><?php echo esc_html( $title ); ?></h1>
		<p><?php esc_html_e( 'Scroll to walk past them, or choose one to go straight there.', 'ostra' ); ?></p>
		<?php if ( count( $types ) > 1 ) : ?>
		<div class="room-filter" role="group" aria-label="<?php esc_attr_e( 'Leave on', 'ostra' ); ?>">
			<button type="button" data-type="" aria-pressed="true"><?php esc_html_e( 'All on', 'ostra' ); ?></button>
			<?php foreach ( $types as $type ) { printf( '<button type="button" data-type="%1$s" aria-pressed="false">%2$s</button>', esc_attr( $type ), esc_html( $type . 's' ) ); } ?>
		</div>
		<?php endif; ?>
	</section>
	<?php foreach ( $lamps as $lamp ) : ?>
	<section class="room-stop" id="<?php echo esc_attr( $lamp['slug'] ); ?>" data-type="<?php echo esc_attr( $lamp['type'] ); ?>" <?php echo ostra_stage_data( $lamp ); // phpcs:ignore ?> style="--wall:<?php echo esc_attr( $lamp['wall'] ); ?>">
		<img class="room-pic" src="<?php echo esc_url( $lamp['on'] ); ?>" alt="" width="1000" height="1000" loading="lazy">
		<div class="room-text">
			<h2><a href="<?php echo esc_url( $lamp['url'] ); ?>"><?php echo esc_html( $lamp['name'] ); ?></a></h2>
			<p class="room-type"><?php echo esc_html( $lamp['type'] ); ?></p>
			<p><?php echo esc_html( $lamp['summary'] ); ?></p>
			<?php get_template_part( 'parts/buy', null, array( 'lamp' => $lamp ) ); ?>
			<a class="text-link" href="<?php echo esc_url( $lamp['url'] ); ?>"><?php echo esc_html( sprintf( __( 'More about %s', 'ostra' ), $lamp['name'] ) ); ?></a>
		</div>
	</section>
	<?php endforeach; ?>
</div>
<section class="wrap compare" aria-labelledby="compare-title">
	<h2 id="compare-title"><?php esc_html_e( 'Side by side', 'ostra' ); ?></h2>
	<div class="compare-scroll" tabindex="0" role="region" aria-labelledby="compare-title"><table>
		<thead><tr><th scope="col"><?php esc_html_e( 'Lamp', 'ostra' ); ?></th><th scope="col"><?php esc_html_e( 'Size', 'ostra' ); ?></th><th scope="col"><?php esc_html_e( 'Made of', 'ostra' ); ?></th><th scope="col"><?php esc_html_e( 'Bulb', 'ostra' ); ?></th><th scope="col"><?php esc_html_e( 'Price', 'ostra' ); ?></th></tr></thead>
		<tbody><?php foreach ( $lamps as $lamp ) : ?><tr>
			<th scope="row"><a href="<?php echo esc_url( $lamp['url'] ); ?>"><img src="<?php echo esc_url( $lamp['on'] ); ?>" alt="" width="72" height="72" loading="lazy"><span><?php echo esc_html( $lamp['name'] ); ?><small><?php echo esc_html( $lamp['type'] ); ?></small></span></a></th>
			<td data-label="<?php esc_attr_e( 'Size', 'ostra' ); ?>"><?php echo esc_html( $lamp['size'] ); ?></td><td data-label="<?php esc_attr_e( 'Made of', 'ostra' ); ?>"><?php echo esc_html( $lamp['material'] ); ?></td><td data-label="<?php esc_attr_e( 'Bulb', 'ostra' ); ?>"><?php echo esc_html( $lamp['bulb'] ); ?></td><td data-label="<?php esc_attr_e( 'Price', 'ostra' ); ?>"><?php echo esc_html( $lamp['price'] ); ?></td>
		</tr><?php endforeach; ?></tbody>
	</table></div>
</section>
<?php else : ?>
<div class="wrap page-top"><h1><?php esc_html_e( 'No lamps here', 'ostra' ); ?></h1><p><a class="button" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'See the collection', 'ostra' ); ?></a></p></div>
<?php endif; ?>
<?php get_footer(); ?>