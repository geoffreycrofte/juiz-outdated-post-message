<?php
// Prevent direct access to the plugin
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 *****
 ***** Section for Metabox
 *****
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

if ( ! function_exists( 'juiz_odpm_metaboxes' ) ) {
	add_action( 'add_meta_boxes', 'juiz_odpm_metaboxes' );

	/**
	 * Register the per-post metabox for the current post type, if concerned.
	 *
	 * @param string $post_type Post type of the edited post.
	 */
	function juiz_odpm_metaboxes( $post_type = '' ) {
		$options = juiz_odpm_get_options();

		if ( 'y' === $options['hide_metabox'] ) {
			return;
		}

		if ( ! is_string( $post_type ) || ! in_array( $post_type, juiz_odpm_metabox_post_types(), true ) ) {
			return;
		}

		add_meta_box(
			'jodpm_options',
			esc_html__( 'Outdated message Options', 'juiz-outdated-post-message' ),
			'jodpm_options',
			$post_type,
			'side',
			'default',
			// Classic meta box, still supported in the block editor (compatibility mode).
			array( '__back_compat_meta_box' => false )
		);
	}
}

// build the metabox
if ( ! function_exists( 'jodpm_options' ) ) {
	/**
	 * Display the metabox fields.
	 *
	 * @param WP_Post $post Edited post.
	 */
	function jodpm_options( $post ) {
		$options      = juiz_odpm_get_options();
		$post_options = juiz_odpm_get_post_options( $post->ID );
		$custom_delay = absint( $post_options['custom_delay'] );
		$global_delay = absint( $options['delay_before_outdated'] );

		wp_nonce_field( 'jodpm_save_metabox', 'jodpm_metabox_nonce' );
		?>
		<p>
			<input id="jodpm_metabox_hide_message" type="checkbox" name="jodpm_metabox_hide_message" value="on" <?php checked( 'on', $post_options['hide'] ); ?> />
			<label for="jodpm_metabox_hide_message"><?php esc_html_e( 'Never show the outdated message for this post', 'juiz-outdated-post-message' ); ?></label>
		</p>
		<p>
			<label for="jodpm_metabox_custom_delay"><?php esc_html_e( 'Custom delay for this post (days)', 'juiz-outdated-post-message' ); ?></label><br />
			<input id="jodpm_metabox_custom_delay" class="small-text" type="number" name="jodpm_metabox_custom_delay" step="1" min="0" value="<?php echo esc_attr( $custom_delay ); ?>" aria-describedby="jodpm_metabox_custom_delay_desc" />
		</p>
		<p class="description" id="jodpm_metabox_custom_delay_desc">
			<?php
			echo esc_html(
				sprintf(
					/* translators: %s: global delay, e.g. "360 days". */
					__( 'Keep 0 to use the global value (%s).', 'juiz-outdated-post-message' ),
					sprintf(
						/* translators: %s: number of days. */
						_n( '%s day', '%s days', $global_delay, 'juiz-outdated-post-message' ),
						number_format_i18n( $global_delay )
					)
				)
			);
			?>
		</p>
		<?php
	}
}

// save datas
if ( ! function_exists( 'jodpm_save_metabox' ) ) {
	add_action( 'save_post', 'jodpm_save_metabox', 10, 2 );

	/**
	 * Save the metabox values, only when the metabox form itself was submitted.
	 *
	 * Without the nonce (cron publishing, Quick/Bulk Edit, REST saves, metabox
	 * hidden by the global option) nothing is written, so existing values are kept.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	function jodpm_save_metabox( $post_id, $post = null ) {
		if ( ! isset( $_POST['jodpm_metabox_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['jodpm_metabox_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'jodpm_save_metabox' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$post = $post instanceof WP_Post ? $post : get_post( $post_id );
		if ( ! $post || ! in_array( $post->post_type, juiz_odpm_metabox_post_types(), true ) ) {
			return;
		}

		$custom_delay = isset( $_POST['jodpm_metabox_custom_delay'] )
			? (int) sanitize_text_field( wp_unslash( $_POST['jodpm_metabox_custom_delay'] ) )
			: 0;

		// Keep any other stored key, overwrite only the fields of this form.
		$datas                 = juiz_odpm_get_post_options( $post_id );
		$datas['hide']         = isset( $_POST['jodpm_metabox_hide_message'] ) ? 'on' : 'off';
		$datas['custom_delay'] = max( 0, $custom_delay );

		update_post_meta( $post_id, JUIZ_ODPM_POST_META, $datas );
	}
}
