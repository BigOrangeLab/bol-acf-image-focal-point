<?php
/**
 * Plugin Name: BOL ACF Image Focal Point
 * Description: Extends ACF image fields with a focal point picker. Focal point is stored as companion post meta and exposed as CSS object-position helpers.
 * Version:     1.0.0
 * Author:      Big Orange Lab
 * License:     GPL-2.0-or-later
 * Text Domain: bol-acf-image-focal-point
 */

defined( 'ABSPATH' ) || exit;

define( 'BOL_AFIP_VERSION', '1.0.0' );
define( 'BOL_AFIP_DIR', plugin_dir_path( __FILE__ ) );
define( 'BOL_AFIP_URL', plugin_dir_url( __FILE__ ) );

// Register the custom field type once ACF's own image field class is available.
add_action( 'acf/include_field_types', function () {
	if ( ! class_exists( 'acf_field_image' ) ) {
		return;
	}
	require_once BOL_AFIP_DIR . 'includes/class-bol-acf-field-focal-point-image.php';
	new BOL_ACF_Field_Focal_Point_Image();
} );

// Enqueue the FocalPointPicker JS on any admin page that renders ACF forms.
add_action( 'acf/input/admin_enqueue_scripts', function () {
	wp_enqueue_style( 'wp-components' );
	wp_enqueue_script(
		'bol-afip-focal-point-field',
		BOL_AFIP_URL . 'assets/js/focal-point-field.js',
		array( 'wp-element', 'wp-components', 'acf-input' ),
		BOL_AFIP_VERSION,
		true
	);
	wp_add_inline_style(
		'wp-components',
		'.bol-focal-point-wrap { margin-top: 12px; }
		 .bol-focal-point-wrap .bol-focal-point-label { margin: 0 0 6px; font-weight: 600; font-size: 12px; text-transform: uppercase; color: #1e1e1e; }
		 .bol-focal-point-wrap .components-focal-point-picker-wrapper { max-width: 100%; }'
	);
} );

/**
 * Returns the stored focal point for a field as an array with 'x' and 'y'
 * keys in the 0–1 range, or null if none has been set.
 *
 * @param int|string $post_id    Post ID (or ACF-style post ID string).
 * @param string     $field_name ACF field name.
 * @return array{x:float,y:float}|null
 */
function bol_get_focal_point( $post_id, $field_name ) {
	$saved = get_post_meta( (int) $post_id, $field_name . '_focal_point', true );
	if ( is_array( $saved ) && isset( $saved['x'], $saved['y'] ) ) {
		return array(
			'x' => (float) $saved['x'],
			'y' => (float) $saved['y'],
		);
	}
	return null;
}

/**
 * Returns an inline style string suitable for an <img> rendered with
 * object-fit: cover, positioning the focal point correctly.
 *
 * Usage: <img style="<?php echo esc_attr( bol_get_focal_point_style( $post_id, 'hero_image' ) ); ?>">
 *
 * @param int|string $post_id    Post ID.
 * @param string     $field_name ACF field name.
 * @return string e.g. "object-fit:cover;object-position:30% 70%;" or empty string.
 */
function bol_get_focal_point_style( $post_id, $field_name ) {
	$fp = bol_get_focal_point( $post_id, $field_name );
	if ( ! $fp ) {
		return '';
	}
	$x = round( $fp['x'] * 100, 2 );
	$y = round( $fp['y'] * 100, 2 );
	return sprintf( 'object-fit:cover;object-position:%s%% %s%%;', $x, $y );
}
