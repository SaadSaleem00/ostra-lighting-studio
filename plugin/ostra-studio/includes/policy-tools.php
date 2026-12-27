<?php
/** Small working tools for the policy pages. Each one is a shortcode, so it can be placed on any page. */
defined( 'ABSPATH' ) || exit;

/* [ostra_delivery] When will it arrive, and what does it cost? */
add_shortcode(
	'ostra_delivery',
	function () {
		$regions = ostra_delivery_regions();
		ob_start();
		?>
		<div class="tool tool-delivery" data-regions="<?php echo esc_attr( wp_json_encode( $regions ) ); ?>">
			<h3><?php esc_html_e( 'When would mine arrive?', 'ostra-studio' ); ?></h3>
			<div class="tool-fields">
				<p><label for="d-region"><?php esc_html_e( 'Deliver to', 'ostra-studio' ); ?></label>
				<select id="d-region"><?php foreach ( $regions as $id => $region ) { printf( '<option value="%s">%s</option>', esc_attr( $id ), esc_html( $region['name'] ) ); } ?></select></p>
				<p><label for="d-colour"><?php esc_html_e( 'Colour', 'ostra-studio' ); ?></label>
				<select id="d-colour"><option value="stock"><?php esc_html_e( 'The colour in the photo', 'ostra-studio' ); ?></option><option value="order"><?php esc_html_e( 'Another colour', 'ostra-studio' ); ?></option></select></p>
			</div>
			<ol class="route" aria-live="polite">
				<li><span><?php esc_html_e( 'You order', 'ostra-studio' ); ?></span><strong data-out="today"></strong></li>
				<li><span><?php esc_html_e( 'It leaves the studio', 'ostra-studio' ); ?></span><strong data-out="leaves"></strong></li>
				<li><span><?php esc_html_e( 'It arrives', 'ostra-studio' ); ?></span><strong data-out="arrives"></strong></li>
			</ol>
			<p class="tool-result" data-out="cost" aria-live="polite"></p>
		</div>
		<?php
		return ob_get_clean();
	}
);

/* [ostra_data] What do we know about you? Depends on what you did. */
add_shortcode(
	'ostra_data',
	function () {
		$know = array(
			array( __( 'Light on or off', 'ostra-studio' ), __( 'So the room looks the way you left it.', 'ostra-studio' ), __( 'Stays in your browser. We never see it.', 'ostra-studio' ), 'browse message order' ),
			array( __( 'What is in your cart', 'ostra-studio' ), __( 'So it is still there on the next page.', 'ostra-studio' ), __( 'About two days', 'ostra-studio' ), 'order' ),
			array( __( 'Your name and email', 'ostra-studio' ), __( 'So we can answer you.', 'ostra-studio' ), __( 'Until we delete it, or you ask us to', 'ostra-studio' ), 'message order' ),
			array( __( 'Your letter: the text, topic, lamp, room size or order number', 'ostra-studio' ), __( 'So we know what to answer.', 'ostra-studio' ), __( 'Until we delete it, or you ask us to. An unfinished letter: ten minutes.', 'ostra-studio' ), 'message' ),
			array( __( 'Your address and phone', 'ostra-studio' ), __( 'So the parcel finds you.', 'ostra-studio' ), __( 'As long as we keep the order', 'ostra-studio' ), 'order' ),
			array( __( 'What you bought', 'ostra-studio' ), __( 'So we can send the right spare parts later.', 'ostra-studio' ), __( 'As long as we keep the order', 'ostra-studio' ), 'order' ),
			array( __( 'Your internet address', 'ostra-studio' ), __( 'To stop spam and fake orders.', 'ostra-studio' ), __( 'Ten minutes for messages. With the order, if you buy.', 'ostra-studio' ), 'message order' ),
		);
		$tabs = array( 'browse' => __( 'I only looked around', 'ostra-studio' ), 'message' => __( 'I sent a message', 'ostra-studio' ), 'order' => __( 'I bought a lamp', 'ostra-studio' ) );
		ob_start();
		?>
		<div class="tool tool-data">
			<h3><?php esc_html_e( 'What do you know about me?', 'ostra-studio' ); ?></h3>
			<div class="choices" role="group" aria-label="<?php esc_attr_e( 'What did you do here?', 'ostra-studio' ); ?>">
				<?php foreach ( $tabs as $id => $label ) { printf( '<button type="button" data-show="%s" aria-pressed="false">%s</button>', esc_attr( $id ), esc_html( $label ) ); } ?>
			</div>
			<table><thead><tr><th scope="col"><?php esc_html_e( 'What', 'ostra-studio' ); ?></th><th scope="col"><?php esc_html_e( 'Why', 'ostra-studio' ); ?></th><th scope="col"><?php esc_html_e( 'How long', 'ostra-studio' ); ?></th></tr></thead><tbody>
				<?php foreach ( $know as $row ) { printf( '<tr data-when="%s"><th scope="row">%s</th><td>%s</td><td>%s</td></tr>', esc_attr( $row[3] ), esc_html( $row[0] ), esc_html( $row[1] ), esc_html( $row[2] ) ); } ?>
			</tbody></table>
		</div>
		<?php
		return ob_get_clean();
	}
);

/* [ostra_cookie_jar] Reads this browser's real cookies and saved settings, and explains each one. */
add_shortcode(
	'ostra_cookie_jar',
	function () {
		return '<div class="tool tool-jar"><h3>' . esc_html__( 'Your jar, right now', 'ostra-studio' ) . '</h3><p>' . esc_html__( 'This list is read from your own browser as you look at it. It is not sent anywhere.', 'ostra-studio' ) . '</p><ul class="jar" aria-live="polite"><li>' . esc_html__( 'Turn on JavaScript to look inside.', 'ostra-studio' ) . '</li></ul></div>';
	}
);