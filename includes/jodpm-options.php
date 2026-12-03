<?php
// Prevent direct access to the plugin
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Single source of truth for the plugin settings shape and defaults.
 *
 * Note: the default message is translated, so these helpers must only be
 * called on/after `init` (WP 6.7+ warns about translations loaded too early).
 */

/** Allowed values for the "where_to_display" setting. */
function juiz_odpm_get_display_positions() {
	return array( 'top', 'bottom', 'both', 'nowhere' );
}

/** Allowed values for the "hide_metabox" setting. */
function juiz_odpm_get_yes_no_values() {
	return array( 'y', 'n' );
}

/** Default global settings. */
function juiz_odpm_get_defaults() {
	return array(
		'delay_before_outdated' => 360,
		'post_type_concerned'   => array( 'post' ),
		'where_to_display'      => 'top',
		'hide_metabox'          => 'n',
		/* translators: ## is replaced by the time elapsed since publication, e.g. "2 years". */
		'outdated_message'      => __( 'This content was published ## ago. Please read it keeping its age in mind.', 'juiz-outdated-post-message' ),
	);
}

/** Global settings merged with defaults (never returns a non-array). */
function juiz_odpm_get_options() {
	$options = get_option( JUIZ_ODPM_SETTING_NAME );
	return wp_parse_args( is_array( $options ) ? $options : array(), juiz_odpm_get_defaults() );
}

/** Default per-post metabox values. */
function juiz_odpm_get_post_meta_defaults() {
	return array(
		'hide'         => 'off',
		'custom_delay' => 0,
	);
}

/** Per-post settings merged with defaults. */
function juiz_odpm_get_post_options( $post_id ) {
	$meta = get_post_meta( $post_id, JUIZ_ODPM_POST_META, true );
	return wp_parse_args( is_array( $meta ) ? $meta : array(), juiz_odpm_get_post_meta_defaults() );
}
