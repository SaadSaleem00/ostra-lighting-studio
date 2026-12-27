<?php
/** Journal fields: which scene opens an article, and which lamps it talks about. */
defined( 'ABSPATH' ) || exit;

function ostra_scene_names() {
	return array(
		''        => __( 'A lamp on a table', 'ostra-studio' ),
		'pendant' => __( 'Pendant over a table (move it up and down)', 'ostra-studio' ),
		'layers'  => __( 'Living room (switch three lamps)', 'ostra-studio' ),
		'bulb'    => __( 'Bulb box (brightness, warmth, colour)', 'ostra-studio' ),
		'screen'  => __( 'Desk with a screen (move the lamp)', 'ostra-studio' ),
		'lining'  => __( 'Inside of a shade (change the lining)', 'ostra-studio' ),
	);
}
add_action( 'add_meta_boxes_post', function () {
	add_meta_box( 'ostra-journal', __( 'Journal', 'ostra-studio' ), 'ostra_journal_box', 'post', 'side' );
} );
function ostra_journal_box( $post ) {
	wp_nonce_field( 'ostra_journal', 'ostra_journal_nonce' );
	$scene  = get_post_meta( $post->ID, 'ostra_scene', true );
	$chosen = array_map( 'intval', (array) get_post_meta( $post->ID, 'ostra_lamps', true ) );
	echo '<p><label for="ostra-scene"><strong>' . esc_html__( 'Opening scene', 'ostra-studio' ) . '</strong></label><br><select id="ostra-scene" name="ostra_scene" style="width:100%">';
	foreach ( ostra_scene_names() as $id => $name ) {
		printf( '<option value="%s" %s>%s</option>', esc_attr( $id ), selected( $scene, $id, false ), esc_html( $name ) );
	}
	echo '</select></p><fieldset><legend><strong>' . esc_html__( 'Lamps in this article', 'ostra-studio' ) . '</strong></legend>';
	foreach ( get_posts( array( 'post_type' => 'product', 'numberposts' => -1, 'orderby' => 'menu_order', 'order' => 'ASC' ) ) as $lamp ) {
		printf( '<p style="margin:.4em 0"><label><input type="checkbox" name="ostra_lamps[]" value="%d" %s> %s</label></p>', (int) $lamp->ID, checked( in_array( $lamp->ID, $chosen, true ), true, false ), esc_html( $lamp->post_title ) );
	}
	echo '</fieldset>';
}
add_action( 'save_post_post', function ( $id ) {
	if ( ! isset( $_POST['ostra_journal_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['ostra_journal_nonce'] ), 'ostra_journal' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$scene = isset( $_POST['ostra_scene'] ) ? sanitize_key( $_POST['ostra_scene'] ) : '';
	update_post_meta( $id, 'ostra_scene', array_key_exists( $scene, ostra_scene_names() ) ? $scene : '' );
	update_post_meta( $id, 'ostra_lamps', isset( $_POST['ostra_lamps'] ) ? array_map( 'absint', (array) $_POST['ostra_lamps'] ) : array() );
} );