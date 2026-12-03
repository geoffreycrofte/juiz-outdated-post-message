<?php
// Prevent direct access to the plugin
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Per post options in the block editor (since 1.2.0): a native "Outdated message" panel
 * of the document sidebar, saved with the post through the REST API (post meta).
 * The classic metabox is still used by the classic editor and before WP 6.6.
 */

if ( ! function_exists( 'juiz_odpm_metabox_post_types' ) ) {
	/**
	 * Post types that get the metabox: the concerned post types (global
	 * settings) that are also public and shown in the admin UI.
	 *
	 * Must be called inside a hook callback (options helpers translate strings).
	 *
	 * @return string[]
	 */
	function juiz_odpm_metabox_post_types() {
		$options   = juiz_odpm_get_options();
		$concerned = is_array( $options['post_type_concerned'] ) ? $options['post_type_concerned'] : array();
		$available = get_post_types(
			array(
				'public'  => true,
				'show_ui' => true,
			)
		);

		return array_values( array_intersect( $concerned, $available ) );
	}
}

if ( ! function_exists( 'juiz_odpm_has_editor_panel' ) ) {
	/**
	 * Whether the block editor shows the native panel (needs `wp.editor.PluginDocumentSettingPanel`).
	 *
	 * @return bool
	 */
	function juiz_odpm_has_editor_panel() {
		return version_compare( get_bloginfo( 'version' ), '6.6', '>=' );
	}
}

if ( ! function_exists( 'juiz_odpm_register_post_meta' ) ) {
	/**
	 * Exposes the per post options to the REST API, for the editor panel.
	 * Only users who can edit the post can read or write them.
	 */
	function juiz_odpm_register_post_meta() {
		if ( ! juiz_odpm_has_editor_panel() ) {
			return;
		}

		foreach ( juiz_odpm_metabox_post_types() as $post_type ) {
			register_post_meta(
				$post_type,
				JUIZ_ODPM_POST_META,
				array(
					'type'              => 'object',
					'single'            => true,
					'default'           => juiz_odpm_get_post_meta_defaults(),
					'sanitize_callback' => 'juiz_odpm_sanitize_post_meta',
					'auth_callback'     => function ( $allowed, $meta_key, $post_id ) {
						return current_user_can( 'edit_post', $post_id );
					},
					'show_in_rest'      => array(
						'schema' => array(
							'type'       => 'object',
							'properties' => array(
								'hide'         => array(
									'type' => 'string',
									'enum' => array( 'on', 'off' ),
								),
								'custom_delay' => array(
									'type'    => 'integer',
									'minimum' => 0,
								),
							),
						),
					),
				)
			);
		}
	}
	add_action( 'init', 'juiz_odpm_register_post_meta', 20 );
}

if ( ! function_exists( 'juiz_odpm_sanitize_post_meta' ) ) {
	/**
	 * Sanitizes the per post options. Unknown keys are dropped.
	 *
	 * @param mixed $value Submitted value.
	 * @return array
	 */
	function juiz_odpm_sanitize_post_meta( $value ) {
		$value = is_array( $value ) ? $value : array();

		return array(
			'hide'         => isset( $value['hide'] ) && 'on' === $value['hide'] ? 'on' : 'off',
			'custom_delay' => isset( $value['custom_delay'] ) ? max( 0, (int) $value['custom_delay'] ) : 0,
		);
	}
}

if ( ! function_exists( 'juiz_odpm_enqueue_editor_panel' ) ) {
	/**
	 * Loads the panel in the block editor, for the concerned post types.
	 */
	function juiz_odpm_enqueue_editor_panel() {
		$options = juiz_odpm_get_options();
		$screen  = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if (
			! juiz_odpm_has_editor_panel()
			|| 'y' === $options['hide_metabox']
			|| ! $screen
			|| 'post' !== $screen->base
			|| ! in_array( $screen->post_type, juiz_odpm_metabox_post_types(), true )
		) {
			return;
		}

		$global_delay = absint( $options['delay_before_outdated'] );

		wp_enqueue_script(
			'juiz-odpm-editor-panel',
			plugins_url( 'admin/jodpm-editor-panel.js', JUIZ_ODPM_FILE ),
			array( 'wp-components', 'wp-data', 'wp-editor', 'wp-element', 'wp-plugins' ),
			JUIZ_ODPM_VERSION,
			true
		);

		// Strings translated by PHP: the plugin ships its own .mo files, not the JSON ones of JS translations.
		wp_add_inline_script(
			'juiz-odpm-editor-panel',
			'window.juizOdpmPanel = ' . wp_json_encode(
				array(
					'metaKey'   => JUIZ_ODPM_POST_META,
					'title'     => __( 'Outdated message Options', 'juiz-outdated-post-message' ),
					'hideLabel' => __( 'Never show the outdated message for this post', 'juiz-outdated-post-message' ),
					'delay'     => __( 'Custom delay for this post (days)', 'juiz-outdated-post-message' ),
					'delayHelp' => sprintf(
						/* translators: %s: global delay, e.g. "360 days". */
						__( 'Keep 0 to use the global value (%s).', 'juiz-outdated-post-message' ),
						sprintf(
							/* translators: %s: number of days. */
							_n( '%s day', '%s days', $global_delay, 'juiz-outdated-post-message' ),
							number_format_i18n( $global_delay )
						)
					),
				)
			) . ';',
			'before'
		);
	}
	add_action( 'enqueue_block_editor_assets', 'juiz_odpm_enqueue_editor_panel' );
}
