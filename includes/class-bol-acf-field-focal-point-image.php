<?php

defined( 'ABSPATH' ) || exit;

/**
 * ACF field type: Image with Focal Point
 *
 * Extends the built-in ACF image field.  The image ID is stored identically
 * to a regular image field so existing ACF JSON field definitions can be
 * switched to this type without touching the stored data.  The focal point
 * is stored as a companion post-meta key: {field_name}_focal_point => ['x'=>…,'y'=>…].
 */
class BOL_ACF_Field_Focal_Point_Image extends acf_field_image {

	public function initialize() {
		parent::initialize();
		$this->name        = 'bol_focal_point_image';
		$this->label       = __( 'Image (with Focal Point)', 'bol-acf-image-focal-point' );
		$this->description = __( 'An image field with a visual focal point picker for use with object-fit: cover layouts.', 'bol-acf-image-focal-point' );
	}

	/**
	 * Render the image uploader (via parent) then append the focal point picker mount.
	 */
	public function render_field( $field ) {
		parent::render_field( $field );

		// Load any previously-saved focal point for this post.
		$focal_point = array( 'x' => 0.5, 'y' => 0.5 );
		$post_id     = $this->get_current_post_id();
		if ( $post_id ) {
			$saved = get_post_meta( $post_id, $field['name'] . '_focal_point', true );
			if ( is_array( $saved ) && isset( $saved['x'], $saved['y'] ) ) {
				$focal_point = array(
					'x' => (float) $saved['x'],
					'y' => (float) $saved['y'],
				);
			}
		}
		?>
		<div class="bol-focal-point-wrap"
		     data-focal-point="<?php echo esc_attr( wp_json_encode( $focal_point ) ); ?>">
			<input
				type="hidden"
				name="_bol_fp[<?php echo esc_attr( $field['key'] ); ?>]"
				class="bol-focal-point-value"
				value="<?php echo esc_attr( wp_json_encode( $focal_point ) ); ?>"
			/>
			<div class="bol-focal-point-picker-mount"></div>
		</div>
		<?php
	}

	/**
	 * When the field is saved, persist the focal point in companion post meta.
	 */
	public function update_value( $value, $post_id, $field ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- ACF already verifies its own nonce.
		$raw = isset( $_POST['_bol_fp'][ $field['key'] ] )
			? sanitize_text_field( wp_unslash( $_POST['_bol_fp'][ $field['key'] ] ) )
			: '';

		if ( $raw ) {
			$decoded = json_decode( $raw, true );
			if (
				is_array( $decoded )
				&& isset( $decoded['x'], $decoded['y'] )
				&& is_numeric( $decoded['x'] )
				&& is_numeric( $decoded['y'] )
			) {
				update_post_meta(
					$post_id,
					$field['name'] . '_focal_point',
					array(
						'x' => max( 0.0, min( 1.0, (float) $decoded['x'] ) ),
						'y' => max( 0.0, min( 1.0, (float) $decoded['y'] ) ),
					)
				);
			}
		} elseif ( empty( $value ) ) {
			// Image was cleared — remove the orphaned focal point.
			delete_post_meta( $post_id, $field['name'] . '_focal_point' );
		}

		return parent::update_value( $value, $post_id, $field );
	}

	/**
	 * Clean up companion meta when the field value is fully deleted.
	 */
	public function delete_value( $post_id, $key, $field ) {
		delete_post_meta( $post_id, $field['name'] . '_focal_point' );
		parent::delete_value( $post_id, $key, $field );
	}

	/**
	 * Resolve the current post ID from ACF form data or global $post.
	 *
	 * @return int|false
	 */
	private function get_current_post_id() {
		if ( function_exists( 'acf_get_form_data' ) ) {
			$post_id = acf_get_form_data( 'post_id' );
			if ( $post_id ) {
				return (int) $post_id;
			}
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['post'] ) ) {
			return (int) $_GET['post'];
		}
		global $post;
		return $post ? (int) $post->ID : false;
	}
}
