<?php
/** Colour choice and buy button for one lamp. Works without JavaScript as a normal WooCommerce form. */
$lamp = $args['lamp'];
if ( ! $lamp['colours'] && ! $lamp['id'] ) { return; }
if ( ! $lamp['colours'] ) : // A simple product: nothing to choose, only a button. ?>
<form class="buy" method="post" action="<?php echo esc_url( wc_get_cart_url() ); ?>">
	<input type="hidden" name="add-to-cart" value="<?php echo esc_attr( $lamp['id'] ); ?>">
	<?php if ( ! empty( $args['count'] ) ) : ?><div class="buy-count"><button type="button" data-step="-1" aria-label="<?php esc_attr_e( 'One less', 'ostra' ); ?>" disabled>&minus;</button><input type="number" name="quantity" value="1" min="1" max="99" inputmode="numeric" aria-label="<?php esc_attr_e( 'How many', 'ostra' ); ?>"><button type="button" data-step="1" aria-label="<?php esc_attr_e( 'One more', 'ostra' ); ?>">+</button></div><?php endif; ?>
	<button class="button button-light" type="submit"><?php echo esc_html( sprintf( __( 'Add to cart, %s', 'ostra' ), $lamp['price'] ) ); ?></button>
</form>
	<?php
	return;
endif;
$now  = current( array_filter( $lamp['colours'], function ( $c ) use ( $lamp ) { return $c['hex'] === $lamp['shade']; } ) );
$now  = $now ? $now : $lamp['colours'][0];
?>
<form class="buy" method="post" action="<?php echo esc_url( wc_get_cart_url() ); ?>">
	<fieldset class="swatches">
		<legend class="sr"><?php echo esc_html( sprintf( __( 'Colour for %s', 'ostra' ), $lamp['name'] ) ); ?></legend>
		<?php foreach ( $lamp['colours'] as $c ) : ?>
			<label class="swatch" title="<?php echo esc_attr( $c['name'] ); ?>"><input type="radio" name="add-to-cart" value="<?php echo esc_attr( $c['id'] ); ?>" data-color="<?php echo esc_attr( $c['hex'] ); ?>" data-name="<?php echo esc_attr( $c['name'] ); ?>" data-note="<?php echo esc_attr( $c['note'] ); ?>" <?php checked( $c['id'], $now['id'] ); ?>><i style="background:<?php echo esc_attr( $c['hex'] ); ?>"></i><span class="sr"><?php echo esc_html( $c['name'] ); ?></span></label>
		<?php endforeach; ?>
	</fieldset>
	<p class="buy-note" aria-live="polite"><?php echo esc_html( $now['name'] . '. ' . $now['note'] ); ?></p>
	<?php if ( ! empty( $args['count'] ) ) : ?><div class="buy-count"><button type="button" data-step="-1" aria-label="<?php esc_attr_e( 'One less', 'ostra' ); ?>" disabled>&minus;</button><input type="number" name="quantity" value="1" min="1" max="99" inputmode="numeric" aria-label="<?php esc_attr_e( 'How many', 'ostra' ); ?>"><button type="button" data-step="1" aria-label="<?php esc_attr_e( 'One more', 'ostra' ); ?>">+</button></div><?php endif; ?>
	<button class="button button-light" type="submit"><?php echo esc_html( sprintf( __( 'Add to cart, %s', 'ostra' ), $lamp['price'] ) ); ?></button>
</form>