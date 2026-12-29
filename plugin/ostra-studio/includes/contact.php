<?php
defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		register_post_type(
			'enquiry',
			array(
				'labels'          => array( 'name' => __( 'Enquiries', 'ostra-studio' ), 'singular_name' => __( 'Enquiry', 'ostra-studio' ), 'edit_item' => __( 'Read enquiry', 'ostra-studio' ), 'not_found' => __( 'No enquiries yet. Messages from the contact form appear here.', 'ostra-studio' ) ),
				'public'          => false,
				'show_ui'         => true,
				'menu_icon'       => 'dashicons-email-alt',
				'supports'        => array( 'title', 'editor' ),
				'capability_type' => 'page',
				'map_meta_cap'    => true,
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			)
		);
	}
);

function ostra_topics() {
	return array(
		'choose' => __( 'Choosing a lamp', 'ostra-studio' ),
		'repair' => __( 'A repair', 'ostra-studio' ),
		'order'  => __( 'An order', 'ostra-studio' ),
		'other'  => __( 'Something else', 'ostra-studio' ),
	);
}
function ostra_room_uses() {
	return array( 'eating' => __( 'eating', 'ostra-studio' ), 'relaxing' => __( 'relaxing', 'ostra-studio' ), 'reading' => __( 'reading', 'ostra-studio' ), 'working' => __( 'working', 'ostra-studio' ) );
}

/** What the letter shows first: a returned draft, or what the link that led here already knows. */
function ostra_contact_start() {
	$start = array( 'name' => '', 'email' => '', 'topic' => 'choose', 'lamp' => '', 'width' => '4', 'length' => '3.5', 'use' => 'eating', 'order' => '', 'message' => '', 'bad' => array() );
	// phpcs:disable WordPress.Security.NonceVerification -- only reads what to show.
	if ( isset( $_GET['draft'] ) ) {
		$draft = get_transient( 'ostra_draft_' . sanitize_key( $_GET['draft'] ) );
		if ( is_array( $draft ) ) {
			return array_merge( $start, $draft );
		}
	}
	if ( isset( $_GET['about'] ) ) {
		$start['lamp'] = sanitize_title( wp_unslash( $_GET['about'] ) );
	}
	if ( isset( $_GET['topic'] ) && array_key_exists( sanitize_key( $_GET['topic'] ), ostra_topics() ) ) {
		$start['topic'] = sanitize_key( $_GET['topic'] );
	}
	// A shade drawn on the Studio page arrives as ?shade=width x height x drop, in centimetres.
	if ( isset( $_GET['shade'] ) && preg_match( '/^(\d{1,2})x(\d{1,2})x(\d{1,2})$/', sanitize_text_field( wp_unslash( $_GET['shade'] ) ), $cm ) ) {
		$start['topic']   = 'other';
		$start['message'] = sprintf( __( "I drew a shade in the studio: %1\$d cm wide, %2\$d cm high, ending %3\$d cm below the bulb.\n\nIt is for ", 'ostra-studio' ), $cm[1], $cm[2], $cm[3] );
	}
	// phpcs:enable
	return $start;
}

/* Contact form: [ostra_contact]. It is a letter. Which lines it shows depends on the topic, in CSS, so it needs no script. */
add_shortcode(
	'ostra_contact',
	function () {
		$status = isset( $_GET['sent'] ) ? sanitize_key( $_GET['sent'] ) : '';
		if ( 'yes' === $status ) {
			return sprintf( '<p class="form-note is-good" role="status">%s</p><p><a class="text-link" href="%s">%s</a></p>', esc_html__( 'Your message is saved. We reply within two working days.', 'ostra-studio' ), esc_url( home_url( '/contact/' ) ), esc_html__( 'Write another letter', 'ostra-studio' ) );
		}
		$v     = ostra_contact_start();
		$notes = array(
			'missing' => __( 'Your letter was not sent yet. Everything you wrote is still here. Look at the lines marked in red.', 'ostra-studio' ),
			'expired' => __( 'This page was open for too long, so the letter was not sent. Use the back button to copy your text, then send it from here.', 'ostra-studio' ),
			'slow'    => __( 'You have just sent several messages. Your text is still here. Wait ten minutes, then send it.', 'ostra-studio' ),
		);
		$errors = array( 'name' => __( 'Add your name, so we know who to answer.', 'ostra-studio' ), 'email' => __( 'This address is not complete. It should look like name@example.com.', 'ostra-studio' ), 'message' => __( 'The letter is empty. One sentence is enough.', 'ostra-studio' ) );
		$bad    = function ( $field ) use ( $v, $errors ) {
			return in_array( $field, $v['bad'], true ) ? sprintf( '<span class="field-error" id="e-%s">%s</span>', $field, esc_html( $errors[ $field ] ) ) : '';
		};
		$mark   = function ( $field ) use ( $v ) {
			return in_array( $field, $v['bad'], true ) ? sprintf( 'aria-invalid="true" aria-describedby="e-%s"', $field ) : '';
		};
		ob_start();
		if ( isset( $notes[ $status ] ) ) {
			printf( '<p class="form-note is-bad" role="alert">%s</p>', esc_html( $notes[ $status ] ) );
		}
		?>
		<form class="letter" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ostra_contact">
			<?php wp_nonce_field( 'ostra_contact', 'ostra_nonce' ); ?>
			<p class="hp" aria-hidden="true"><label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
			<p class="letter-date"><?php echo esc_html( wp_date( get_option( 'date_format' ) ) ); ?></p>
			<p class="letter-dear"><?php esc_html_e( 'Dear Ostra,', 'ostra-studio' ); ?></p>
			<fieldset class="topics"><legend><?php esc_html_e( 'I am writing about', 'ostra-studio' ); ?></legend>
				<?php foreach ( ostra_topics() as $id => $label ) { printf( '<label><input type="radio" name="c_topic" value="%s" %s><span>%s</span></label>', esc_attr( $id ), checked( $v['topic'], $id, false ), esc_html( $label ) ); } ?>
			</fieldset>
			<p class="line"><label for="c-lamp"><?php esc_html_e( 'The lamp is', 'ostra-studio' ); ?></label>
			<select id="c-lamp" name="c_lamp">
				<option value=""><?php esc_html_e( 'not chosen yet', 'ostra-studio' ); ?></option>
				<?php foreach ( get_posts( array( 'post_type' => 'product', 'numberposts' => 50, 'orderby' => 'menu_order', 'order' => 'ASC' ) ) as $lamp ) : ?>
					<option value="<?php echo esc_attr( $lamp->post_name ); ?>" <?php selected( $v['lamp'], $lamp->post_name ); ?>><?php echo esc_html( $lamp->post_title ); ?></option>
				<?php endforeach; ?>
			</select></p>
			<div class="for-choose room-size">
				<p class="line"><label for="c-width"><?php esc_html_e( 'My room is', 'ostra-studio' ); ?></label> <input id="c-width" name="c_width" type="number" min="1" max="15" step="0.1" value="<?php echo esc_attr( $v['width'] ); ?>"> <label for="c-length"><?php esc_html_e( 'by', 'ostra-studio' ); ?></label> <input id="c-length" name="c_length" type="number" min="1" max="15" step="0.1" value="<?php echo esc_attr( $v['length'] ); ?>"> <?php esc_html_e( 'metres.', 'ostra-studio' ); ?> <label for="c-use"><?php esc_html_e( 'I use it for', 'ostra-studio' ); ?></label>
				<select id="c-use" name="c_use"><?php foreach ( ostra_room_uses() as $id => $label ) { printf( '<option value="%s" %s>%s</option>', esc_attr( $id ), selected( $v['use'], $id, false ), esc_html( $label ) ); } ?></select></p>
				<svg class="plan" viewBox="0 0 200 150" aria-hidden="true"></svg>
			</div>
			<p class="line for-order"><label for="c-order"><?php esc_html_e( 'My order number is', 'ostra-studio' ); ?></label> <input id="c-order" name="c_order" type="text" inputmode="numeric" maxlength="20" value="<?php echo esc_attr( $v['order'] ); ?>"></p>
			<div class="letter-message">
				<label for="c-message"><span class="for-choose"><?php esc_html_e( 'What bothers you about the light now?', 'ostra-studio' ); ?></span><span class="for-repair"><?php esc_html_e( 'What broke, and how did it happen?', 'ostra-studio' ); ?></span><span class="for-order"><?php esc_html_e( 'What should we look up or change?', 'ostra-studio' ); ?></span><span class="for-other"><?php esc_html_e( 'What is on your mind?', 'ostra-studio' ); ?></span></label>
				<textarea id="c-message" name="c_message" rows="4" maxlength="3000" required <?php echo $mark( 'message' ); // phpcs:ignore -- fixed attributes. ?>><?php echo esc_textarea( $v['message'] ); ?></textarea>
				<?php echo $bad( 'message' ); // phpcs:ignore -- escaped above. ?>
			</div>
			<div class="letter-sign">
				<p><label for="c-name"><?php esc_html_e( 'Your name', 'ostra-studio' ); ?></label><input id="c-name" name="c_name" type="text" autocomplete="name" maxlength="100" required value="<?php echo esc_attr( $v['name'] ); ?>" <?php echo $mark( 'name' ); // phpcs:ignore ?>><?php echo $bad( 'name' ); // phpcs:ignore ?></p>
				<p><label for="c-email"><?php esc_html_e( 'Your email address', 'ostra-studio' ); ?></label><input id="c-email" name="c_email" type="email" autocomplete="email" maxlength="150" required value="<?php echo esc_attr( $v['email'] ); ?>" <?php echo $mark( 'email' ); // phpcs:ignore ?>><?php echo $bad( 'email' ); // phpcs:ignore ?></p>
			</div>
			<p class="letter-send"><button class="button" type="submit"><?php esc_html_e( 'Send message', 'ostra-studio' ); ?></button></p>
		</form>
		<?php
		return ob_get_clean();
	}
);

function ostra_handle_contact() {
	$go = function ( $status, $args = array() ) {
		wp_safe_redirect( add_query_arg( array_merge( array( 'sent' => $status ), $args ), home_url( '/contact/' ) ) . '#contact-form' );
		exit;
	};
	if ( ! isset( $_POST['ostra_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['ostra_nonce'] ), 'ostra_contact' ) ) {
		$go( 'expired' );
	}
	if ( ! empty( $_POST['website'] ) ) {
		$go( 'yes' ); // Spam bot filled the hidden field: pretend it worked, save nothing.
	}
	$text  = function ( $key ) { return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : ''; };
	$size  = function ( $key ) use ( $text ) { return (string) round( min( 15, max( 1, (float) $text( $key ) ) ), 1 ); };
	$topic = sanitize_key( $text( 'c_topic' ) );
	$use   = sanitize_key( $text( 'c_use' ) );
	$slug  = sanitize_title( $text( 'c_lamp' ) );
	$lamp  = $slug ? get_page_by_path( $slug, OBJECT, 'product' ) : null; // An empty name would match an unfinished product.
	$v     = array(
		'name'    => mb_substr( $text( 'c_name' ), 0, 100 ),
		'email'   => mb_substr( $text( 'c_email' ), 0, 150 ),
		'topic'   => array_key_exists( $topic, ostra_topics() ) ? $topic : 'other',
		'lamp'    => $lamp ? $lamp->post_name : '',
		'width'   => $size( 'c_width' ),
		'length'  => $size( 'c_length' ),
		'use'     => array_key_exists( $use, ostra_room_uses() ) ? $use : 'eating',
		'order'   => mb_substr( preg_replace( '/[^0-9A-Za-z-]/', '', $text( 'c_order' ) ), 0, 20 ),
		'message' => isset( $_POST['c_message'] ) && is_string( $_POST['c_message'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['c_message'] ) ), 0, 3000 ) : '',
	);
	// If the letter comes back, everything in it is kept for ten minutes under a random name.
	$return = function ( $status, $bad ) use ( $go, $v ) {
		$id = strtolower( wp_generate_password( 24, false ) );
		set_transient( "ostra_draft_$id", array_merge( $v, array( 'bad' => $bad ) ), 10 * MINUTE_IN_SECONDS );
		$go( $status, array( 'draft' => $id ) );
	};
	$bad = array_keys( array_filter( array( 'name' => '' === $v['name'], 'email' => ! is_email( $v['email'] ), 'message' => '' === $v['message'] ) ) );
	if ( $bad ) {
		$return( 'missing', $bad );
	}
	$key  = 'ostra_rate_' . md5( $_SERVER['REMOTE_ADDR'] ?? '' );
	$sent = (int) get_transient( $key );
	if ( $sent >= 5 ) {
		$return( 'slow', array() );
	}
	set_transient( $key, $sent + 1, 10 * MINUTE_IN_SECONDS );

	$lines = array( "From: {$v['name']}", "Email: {$v['email']}", 'About: ' . ostra_topics()[ $v['topic'] ], 'Lamp: ' . ( $lamp ? $lamp->post_title : 'not chosen' ) );
	if ( 'choose' === $v['topic'] ) {
		$lines[] = "Room: {$v['width']} by {$v['length']} m, for " . ostra_room_uses()[ $v['use'] ];
	}
	if ( 'order' === $v['topic'] && $v['order'] ) {
		$lines[] = "Order: {$v['order']}";
	}
	$body = implode( "\n", $lines ) . "\n\n{$v['message']}";
	$id   = wp_insert_post(
		wp_slash(
			array(
				'post_type'    => 'enquiry',
				'post_status'  => 'private',
				'post_title'   => $lamp ? "{$v['name']} about {$lamp->post_title}" : $v['name'],
				'post_content' => $body,
				'meta_input'   => array( 'ostra_topic' => $v['topic'], 'ostra_email' => $v['email'] ),
			)
		)
	);
	if ( ! $id ) {
		$return( 'missing', array() );
	}
	/* translators: %s: the topic. */
	wp_mail( get_option( 'admin_email' ), sprintf( __( 'New letter: %s', 'ostra-studio' ), ostra_topics()[ $v['topic'] ] ), $body, array( "Reply-To: {$v['email']}" ) );
	$go( 'yes', $lamp ? array( 'about' => $lamp->post_name ) : array() );
}
add_action( 'admin_post_ostra_contact', 'ostra_handle_contact' );
add_action( 'admin_post_nopriv_ostra_contact', 'ostra_handle_contact' );

/* Show the topic and the address in the list of enquiries. */
add_filter( 'manage_enquiry_posts_columns', function ( $columns ) {
	return array_slice( $columns, 0, 2, true ) + array( 'topic' => __( 'About', 'ostra-studio' ), 'email' => __( 'Reply to', 'ostra-studio' ) ) + $columns;
} );
add_action( 'manage_enquiry_posts_custom_column', function ( $column, $id ) {
	if ( 'topic' === $column ) {
		echo esc_html( ostra_topics()[ get_post_meta( $id, 'ostra_topic', true ) ] ?? '' );
	}
	if ( 'email' === $column && is_email( get_post_meta( $id, 'ostra_email', true ) ) ) {
		$email = get_post_meta( $id, 'ostra_email', true );
		printf( '<a href="%s">%s</a>', esc_url( "mailto:$email" ), esc_html( $email ) );
	}
}, 10, 2 );