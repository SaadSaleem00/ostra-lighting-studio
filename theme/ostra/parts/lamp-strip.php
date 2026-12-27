<?php /** All lamps side by side as one wall. The one you point at opens up and lights. */ ?>
<div class="strip">
	<?php foreach ( $args['lamps'] as $lamp ) : ?>
		<a class="strip-lamp" href="<?php echo esc_url( $lamp['url'] ); ?>" style="--wall:<?php echo esc_attr( $lamp['wall'] ); ?>">
			<img src="<?php echo esc_url( $lamp['off'] ); ?>" alt="" width="1000" height="1000" loading="lazy" decoding="async">
			<img class="on" src="<?php echo esc_url( $lamp['on'] ); ?>" alt="" width="1000" height="1000" loading="lazy" decoding="async">
			<span class="strip-text"><strong><?php echo esc_html( $lamp['name'] ); ?></strong><span><?php echo esc_html( $lamp['type'] . ', ' . $lamp['price'] ); ?></span></span>
		</a>
	<?php endforeach; ?>
</div>