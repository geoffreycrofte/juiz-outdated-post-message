<?php
// Prevent direct access to the plugin
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Uninstall is handled by uninstall.php (removes the option and all post meta).
 */

// Activation hook: store defaults only if the option does not exist yet.
register_activation_hook( JUIZ_ODPM_FILE, 'juiz_odpm_activation' );
function juiz_odpm_activation() {
	// The plugin is not loaded before its own activation: load translations for the default message.
	if ( function_exists( 'juiz_odpm_load_textdomain' ) ) {
		juiz_odpm_load_textdomain();
	}
	// add_option() is a no-op when the option already exists.
	add_option( JUIZ_ODPM_SETTING_NAME, juiz_odpm_get_defaults() );
}

// Settings link in the plugins list.
if ( ! function_exists( 'juiz_odpm_plugin_action_links' ) ) {
	add_filter( 'plugin_action_links_' . plugin_basename( JUIZ_ODPM_FILE ), 'juiz_odpm_plugin_action_links', 10, 2 );
	function juiz_odpm_plugin_action_links( $links, $file ) {
		$links[] = '<a href="' . esc_url( admin_url( 'options-general.php?page=' . JUIZ_ODPM_SLUG ) ) . '">' . esc_html__( 'Settings' ) . '</a>';
		return $links;
	}
}

/*
 * Options page
 */
// Settings page in admin menu
if ( ! function_exists( 'add_juiz_odpm_settings_page' ) ) {

	add_action( 'admin_menu', 'add_juiz_odpm_settings_page' );

	function add_juiz_odpm_settings_page() {
		add_submenu_page(
			'options-general.php',
			__( 'Outdated Post Message', 'juiz-outdated-post-message' ),
			__( 'Outdated Post Message', 'juiz-outdated-post-message' ),
			'manage_options',
			JUIZ_ODPM_SLUG,
			'juiz_odpm_settings_page'
		);
	}
}

// Styles and script for the settings page only.
if ( ! function_exists( 'juiz_odpm_admin_enqueue_styles' ) ) {
	add_action( 'admin_enqueue_scripts', 'juiz_odpm_admin_enqueue_styles' );
	function juiz_odpm_admin_enqueue_styles( $hook_suffix ) {
		if ( 'settings_page_' . JUIZ_ODPM_SLUG !== $hook_suffix ) {
			return;
		}
		// Front-end stylesheet first, so the preview looks like the real message.
		wp_enqueue_style( 'juiz_outdated_post_message', plugins_url( 'css/juiz-odpm-styles.css', JUIZ_ODPM_FILE ), array(), JUIZ_ODPM_VERSION );
		wp_enqueue_style( 'juiz-odpm-admin', plugins_url( 'css/juiz-odpm-admin.css', JUIZ_ODPM_FILE ), array( 'dashicons', 'juiz_outdated_post_message' ), JUIZ_ODPM_VERSION );

		wp_enqueue_script( 'juiz-odpm-settings', plugins_url( 'admin/jodpm-settings.js', JUIZ_ODPM_FILE ), array(), JUIZ_ODPM_VERSION, true );
		wp_localize_script(
			'juiz-odpm-settings',
			'jodpmSettings',
			array(
				'copied'     => __( 'Shortcode copied to the clipboard.', 'juiz-outdated-post-message' ),
				'copyFailed' => __( 'Copy failed: select the shortcode and copy it manually.', 'juiz-outdated-post-message' ),
			)
		);
	}
}

/**
 * Arguments wrapping a settings section in a card (ignored before WP 5.8).
 *
 * @param string $modifier Card modifier, used for its icon.
 */
function juiz_odpm_card_section_args( $modifier ) {
	return array(
		'before_section' => '<section class="jodpm-card %s">',
		'after_section'  => '</section>',
		'section_class'  => 'jodpm-card--' . sanitize_html_class( $modifier ),
	);
}

/*
 *****
 ***** Sections and fields for settings
 *****
 */

function add_juiz_odpm_plugin_options() {

	// All options in a single registration, as an array.
	register_setting(
		JUIZ_ODPM_SETTING_NAME,
		JUIZ_ODPM_SETTING_NAME,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'juiz_odpm_sanitize',
			'default'           => juiz_odpm_get_defaults(),
		)
	);

	add_settings_section( 'juiz_odpm_plugin_basics', __( 'General Settings', 'juiz-outdated-post-message' ), 'juiz_odpm_section_text_basics', JUIZ_ODPM_SLUG, juiz_odpm_card_section_args( 'basics' ) );
	add_settings_field( 'juiz_odpm_delay', __( 'Delay before outdated:', 'juiz-outdated-post-message' ), 'juiz_odpm_setting_delay', JUIZ_ODPM_SLUG, 'juiz_odpm_plugin_basics', array( 'label_for' => 'juiz_odpm_delay' ) );
	add_settings_field( 'juiz_odpm_message', __( 'Your message:', 'juiz-outdated-post-message' ), 'juiz_odpm_setting_message', JUIZ_ODPM_SLUG, 'juiz_odpm_plugin_basics', array( 'label_for' => 'juiz_odpm_message' ) );

	add_settings_section( 'juiz_odpm_plugin_display_in', __( 'Display settings', 'juiz-outdated-post-message' ), 'juiz_odpm_section_text_display', JUIZ_ODPM_SLUG, juiz_odpm_card_section_args( 'display' ) );
	add_settings_field( 'juiz_odpm_display_in_types', __( 'Display message in:', 'juiz-outdated-post-message' ), 'juiz_odpm_setting_checkbox_content_type', JUIZ_ODPM_SLUG, 'juiz_odpm_plugin_display_in' );
	add_settings_field( 'juiz_odpm_display_where', __( 'Display message to the:', 'juiz-outdated-post-message' ), 'juiz_odpm_setting_radio_where', JUIZ_ODPM_SLUG, 'juiz_odpm_plugin_display_in' );

	add_settings_section( 'juiz_odpm_plugin_metaboxes', __( 'Metabox Settings', 'juiz-outdated-post-message' ), 'juiz_odpm_section_text_metaboxes', JUIZ_ODPM_SLUG, juiz_odpm_card_section_args( 'metabox' ) );
	add_settings_field( 'juiz_odpm_hide_metabox', __( 'Hide the metabox?', 'juiz-outdated-post-message' ), 'juiz_odpm_setting_hide_metabox', JUIZ_ODPM_SLUG, 'juiz_odpm_plugin_metaboxes' );
}
add_action( 'admin_init', 'add_juiz_odpm_plugin_options' );

/**
 * Post types the message can be attached to (name => WP_Post_Type).
 */
function juiz_odpm_get_available_post_types() {
	return get_post_types( array( 'public' => true, 'show_ui' => true ), 'objects' );
}

/**
 * Opening markup for a group of related fields (core pattern).
 */
function juiz_odpm_fieldset_open( $legend ) {
	echo '<fieldset><legend class="screen-reader-text"><span>' . esc_html( $legend ) . '</span></legend>';
}

/*
 * Basics section text
 */
if ( ! function_exists( 'juiz_odpm_section_text_basics' ) ) {
	function juiz_odpm_section_text_basics() {
		echo '<p class="juiz_odpm_section_intro">' . esc_html__( 'Set general options for your outdated message.', 'juiz-outdated-post-message' ) . '</p>';
	}
}

if ( ! function_exists( 'juiz_odpm_setting_delay' ) ) {
	function juiz_odpm_setting_delay() {
		$options = juiz_odpm_get_options();

		echo '<input type="number" name="' . esc_attr( JUIZ_ODPM_SETTING_NAME ) . '[delay_before_outdated]" id="juiz_odpm_delay" value="' . absint( $options['delay_before_outdated'] ) . '" class="small-text" step="1" min="1" aria-describedby="juiz_odpm_delay_unit"> ';
		echo '<span id="juiz_odpm_delay_unit" class="jodpm-unit">' . esc_html__( 'days', 'juiz-outdated-post-message' ) . '</span>';
	}
}

if ( ! function_exists( 'juiz_odpm_setting_message' ) ) {
	function juiz_odpm_setting_message() {
		$options = juiz_odpm_get_options();

		echo '<textarea class="large-text" rows="4" name="' . esc_attr( JUIZ_ODPM_SETTING_NAME ) . '[outdated_message]" id="juiz_odpm_message" aria-describedby="juiz_odpm_message_desc">' . esc_textarea( $options['outdated_message'] ) . '</textarea>';
		echo '<p class="description" id="juiz_odpm_message_desc">' . sprintf(
			/* translators: %s: the "##" placeholder, displayed as code. */
			esc_html__( 'Use %s to insert the time elapsed since the publication date.', 'juiz-outdated-post-message' ),
			'<code>##</code>'
		) . '</p>';
	}
}

/*
 * Display section text
 */
if ( ! function_exists( 'juiz_odpm_section_text_display' ) ) {
	function juiz_odpm_section_text_display() {
		echo '<p class="juiz_odpm_section_intro">' . esc_html__( 'Choose where you want to display the outdated message on your posts', 'juiz-outdated-post-message' ) . '</p>';
	}
}

/**
 * Decorative icon markup for a post type (empty string if none usable).
 */
function juiz_odpm_get_post_type_icon( $post_type ) {
	$builtin_icons = array(
		'post'       => 'dashicons-admin-post',
		'page'       => 'dashicons-admin-page',
		'attachment' => 'dashicons-admin-media',
	);

	$icon = is_string( $post_type->menu_icon ) ? trim( $post_type->menu_icon ) : '';

	if ( '' === $icon || 'none' === $icon || 'div' === $icon ) {
		$icon = isset( $builtin_icons[ $post_type->name ] ) ? $builtin_icons[ $post_type->name ] : 'dashicons-admin-post';
	}

	if ( 0 === strpos( $icon, 'dashicons-' ) ) {
		return '<span class="dashicons ' . esc_attr( sanitize_html_class( $icon ) ) . ' jodpm-pt-icon" aria-hidden="true"></span>';
	}

	if ( 0 === strpos( $icon, 'data:image/svg+xml;base64,' ) || 0 === strpos( $icon, 'http' ) ) {
		$src = esc_url( $icon, array( 'http', 'https', 'data' ) );
		if ( '' !== $src ) {
			return '<img class="jodpm-pt-icon" alt="" src="' . $src . '">';
		}
	}

	return '';
}

// Checkboxes for type of content
if ( ! function_exists( 'juiz_odpm_setting_checkbox_content_type' ) ) {
	function juiz_odpm_setting_checkbox_content_type() {
		$options  = juiz_odpm_get_options();
		$selected = is_array( $options['post_type_concerned'] ) ? $options['post_type_concerned'] : array();

		juiz_odpm_fieldset_open( __( 'Display message in:', 'juiz-outdated-post-message' ) );
		echo '<div class="jodpm-tiles jodpm-tiles--types">';

		foreach ( juiz_odpm_get_available_post_types() as $post_type ) {
			$id = 'jodpm_pt_' . $post_type->name;

			echo '<label class="jodpm-tile" for="' . esc_attr( $id ) . '">';
			echo '<input type="checkbox" name="' . esc_attr( JUIZ_ODPM_SETTING_NAME ) . '[post_type_concerned][]" id="' . esc_attr( $id ) . '" value="' . esc_attr( $post_type->name ) . '"' . checked( in_array( $post_type->name, $selected, true ), true, false ) . '>';
			echo juiz_odpm_get_post_type_icon( $post_type ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup is escaped in its builder.
			echo '<span class="jodpm-tile__label">' . esc_html( $post_type->label ) . '</span>';
			echo '</label>';
		}

		echo '</div></fieldset>';
	}
}

/**
 * Renders a group of radio buttons inside a fieldset.
 *
 * @param string $legend  Group name.
 * @param string $key     Option key.
 * @param array  $choices id => array( value, label ).
 * @param string $variant Tiles modifier: 'positions' adds a decorative layout sketch per value.
 */
function juiz_odpm_render_radio_group( $legend, $key, $choices, $variant = 'inline' ) {
	$options = juiz_odpm_get_options();
	$current = isset( $options[ $key ] ) ? (string) $options[ $key ] : '';

	juiz_odpm_fieldset_open( $legend );
	echo '<div class="jodpm-tiles jodpm-tiles--' . esc_attr( sanitize_html_class( $variant ) ) . '">';

	foreach ( $choices as $id => $choice ) {
		echo '<label class="jodpm-tile" for="' . esc_attr( $id ) . '">';
		echo '<input id="' . esc_attr( $id ) . '" value="' . esc_attr( $choice[0] ) . '" name="' . esc_attr( JUIZ_ODPM_SETTING_NAME . '[' . $key . ']' ) . '" type="radio"' . checked( $current, $choice[0], false ) . '>';
		if ( 'positions' === $variant ) {
			echo '<span class="jodpm-sketch jodpm-sketch--' . esc_attr( sanitize_html_class( $choice[0] ) ) . '" aria-hidden="true"><span></span><span></span><span></span></span>';
		}
		echo '<span class="jodpm-tile__label">' . esc_html( $choice[1] ) . '</span>';
		echo '</label>';
	}

	echo '</div></fieldset>';
}

// Where to display the message
if ( ! function_exists( 'juiz_odpm_setting_radio_where' ) ) {
	function juiz_odpm_setting_radio_where() {
		juiz_odpm_render_radio_group(
			__( 'Display message to the:', 'juiz-outdated-post-message' ),
			'where_to_display',
			array(
				'jodpm_w_b' => array( 'bottom', __( 'Content bottom', 'juiz-outdated-post-message' ) ),
				'jodpm_w_t' => array( 'top', __( 'Content top', 'juiz-outdated-post-message' ) ),
				'jodpm_w_2' => array( 'both', __( 'Both', 'juiz-outdated-post-message' ) ),
				'jodpm_w_0' => array( 'nowhere', __( 'I\'m a ninja, I want to use the shortcode only!', 'juiz-outdated-post-message' ) ),
			),
			'positions'
		);
	}
}

/*
 * Metaboxes section text
 */
if ( ! function_exists( 'juiz_odpm_section_text_metaboxes' ) ) {
	function juiz_odpm_section_text_metaboxes() {
		echo '<p class="juiz_odpm_section_intro">' . esc_html__( 'You can hide metabox added by this plugin in your posts\' edition pages', 'juiz-outdated-post-message' ) . '</p>';
	}
}

// Hide the metabox?
if ( ! function_exists( 'juiz_odpm_setting_hide_metabox' ) ) {
	function juiz_odpm_setting_hide_metabox() {
		juiz_odpm_render_radio_group(
			__( 'Hide the metabox?', 'juiz-outdated-post-message' ),
			'hide_metabox',
			array(
				'jodpm_hide_y' => array( 'y', __( 'Yes', 'juiz-outdated-post-message' ) ),
				'jodpm_hide_n' => array( 'n', __( 'No', 'juiz-outdated-post-message' ) ),
			)
		);
	}
}

/*
 * Sanitize posted data
 */
function juiz_odpm_sanitize( $input ) {
	static $error_added = false;

	$input    = is_array( $input ) ? $input : array();
	$previous = juiz_odpm_get_options();
	$output   = array();

	$output['outdated_message'] = isset( $input['outdated_message'] )
		? sanitize_textarea_field( $input['outdated_message'] ) // Already unslashed by options.php.
		: $previous['outdated_message'];

	$output['delay_before_outdated'] = isset( $input['delay_before_outdated'] )
		? absint( max( 1, (int) $input['delay_before_outdated'] ) ) // absint() alone would turn -5 into 5.
		: absint( max( 1, (int) $previous['delay_before_outdated'] ) );

	$output['where_to_display'] = isset( $input['where_to_display'] ) && in_array( $input['where_to_display'], juiz_odpm_get_display_positions(), true )
		? $input['where_to_display']
		: $previous['where_to_display'];

	$output['hide_metabox'] = isset( $input['hide_metabox'] ) && in_array( $input['hide_metabox'], juiz_odpm_get_yes_no_values(), true )
		? $input['hide_metabox']
		: $previous['hide_metabox'];

	$allowed_types = get_post_types( array( 'public' => true, 'show_ui' => true ) );
	$post_types    = array();
	if ( isset( $input['post_type_concerned'] ) && is_array( $input['post_type_concerned'] ) ) {
		$post_types = array_values( array_intersect( array_map( 'sanitize_key', $input['post_type_concerned'] ), $allowed_types ) );
	}

	if ( empty( $post_types ) ) {
		// Keep the previous selection and explain why.
		$output['post_type_concerned'] = $previous['post_type_concerned'];

		// The callback can run twice on the first save (update_option → add_option).
		if ( ! $error_added ) {
			$error_added = true;
			$first_type  = reset( $allowed_types );
			$message     = esc_html__( 'You must choose at least one type of content.', 'juiz-outdated-post-message' );
			if ( $first_type ) {
				$message = '<a href="#' . esc_attr( 'jodpm_pt_' . $first_type ) . '">' . $message . '</a>';
			}
			$message .= ' ' . esc_html__( 'Your previous selection has been kept.', 'juiz-outdated-post-message' );
			$message .= ' ' . esc_html__( 'If you want to deactivate the outdated message, be a ninja!', 'juiz-outdated-post-message' );

			add_settings_error( JUIZ_ODPM_SETTING_NAME, 'jodpm_no_post_type', $message, 'error' );
		}
	} else {
		$output['post_type_concerned'] = $post_types;
	}

	return $output;
}

/*
 *****
 ***** Settings page
 *****
 */
if ( ! function_exists( 'juiz_odpm_settings_page' ) ) {
	function juiz_odpm_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// Settings errors/notices are printed by core (options-head.php) for Settings subpages.

		// Preview: the message as shown on a post exactly as old as the delay (same rendering as the front end).
		$options = juiz_odpm_get_options();
		$now     = time();
		$elapsed = human_time_diff( $now - absint( $options['delay_before_outdated'] ) * DAY_IN_SECONDS, $now );
		$preview = str_replace( '##', esc_html( $elapsed ), esc_html( trim( wp_strip_all_tags( (string) $options['outdated_message'] ) ) ) );
		?>
		<div id="juiz-odpm" class="wrap jodpm">
			<header class="jodpm-header">
				<span class="jodpm-header__logo dashicons dashicons-clock" aria-hidden="true"></span>
				<div class="jodpm-header__text">
					<h1><?php esc_html_e( 'Manage Juiz Outdated Post Message', 'juiz-outdated-post-message' ); ?></h1>
					<p class="jodpm-version">
						<?php
						/* translators: %s: plugin version number. */
						printf( esc_html__( 'Version %s', 'juiz-outdated-post-message' ), esc_html( JUIZ_ODPM_VERSION ) );
						?>
					</p>
				</div>
			</header>
			<hr class="wp-header-end">

			<div class="jodpm-layout">
				<form class="jodpm-main" method="post" action="options.php">
					<?php
					settings_fields( JUIZ_ODPM_SETTING_NAME );
					do_settings_sections( JUIZ_ODPM_SLUG );
					?>
					<div class="jodpm-actions">
						<?php submit_button( null, 'primary large', 'submit', false ); ?>
					</div>
				</form>

				<div class="jodpm-sidebar">
					<section class="jodpm-card jodpm-card--preview" aria-labelledby="jodpm-preview-title">
						<h2 id="jodpm-preview-title"><?php esc_html_e( 'Preview', 'juiz-outdated-post-message' ); ?></h2>
						<p class="jodpm-card__intro"><?php esc_html_e( 'Your message on a post that has just become outdated. It updates as you type; your theme may style it differently.', 'juiz-outdated-post-message' ); ?></p>
						<div class="jodpm-preview">
							<span class="jodpm-preview__line" aria-hidden="true"></span>
							<div class="juiz-outdated-message">
								<p class="juiz-outdated-message__text" id="jodpm-preview-text" data-elapsed="<?php echo esc_attr( $elapsed ); ?>"><?php echo $preview; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- both parts escaped above. ?></p>
							</div>
							<span class="jodpm-preview__line" aria-hidden="true"></span>
							<span class="jodpm-preview__line jodpm-preview__line--short" aria-hidden="true"></span>
						</div>
					</section>

					<section class="jodpm-card jodpm-card--shortcode" aria-labelledby="jodpm-shortcode-title">
						<h2 id="jodpm-shortcode-title"><?php esc_html_e( 'Shortcode', 'juiz-outdated-post-message' ); ?></h2>
						<p class="jodpm-card__intro">
							<?php
							printf(
								/* translators: %s: the [outdated] shortcode, displayed as code. */
								esc_html__( 'You can use the %s shortcode to display the outdated message.', 'juiz-outdated-post-message' ),
								'<code>[outdated]</code>'
							);
							?>
							<?php esc_html_e( 'The shortcode uses the settings of this page, and respects each post\'s own options (hide message, custom delay).', 'juiz-outdated-post-message' ); ?>
						</p>
						<div class="jodpm-copy">
							<code class="jodpm-copy__code" id="jodpm-shortcode">[outdated]</code>
							<button type="button" class="button jodpm-copy__button" data-copy-target="jodpm-shortcode" hidden>
								<span class="dashicons dashicons-clipboard" aria-hidden="true"></span>
								<?php esc_html_e( 'Copy the shortcode', 'juiz-outdated-post-message' ); ?>
							</button>
						</div>
						<p class="jodpm-copy__status" role="status"></p>
					</section>

					<section class="jodpm-card jodpm-card--support" aria-labelledby="jodpm-support-title">
						<h2 id="jodpm-support-title"><?php esc_html_e( 'Like it? Support this plugin! Thank you.', 'juiz-outdated-post-message' ); ?></h2>
						<ul class="jodpm-support-links">
							<li><a class="button button-secondary" href="<?php echo esc_url( 'https://www.paypal.com/cgi-bin/webscr?cmd=_donations&business=P39NJPCWVXGDY&lc=FR&item_name=Juiz%20Outdated%20Post%20Message%20%2d%20WP%20Plugin&item_number=%23wp%2djodpm&currency_code=EUR&bn=PP%2dDonationsBF%3abtn_donate_SM%2egif%3aNonHosted' ); ?>"><span class="dashicons dashicons-heart" aria-hidden="true"></span> <?php esc_html_e( 'Donate via PayPal', 'juiz-outdated-post-message' ); ?></a></li>
							<li><a class="button button-secondary" href="<?php echo esc_url( 'https://revolut.me/crofte?note=' . rawurlencode( 'WP Plugin Outdated post message' ) ); ?>"><span class="dashicons dashicons-heart" aria-hidden="true"></span> <?php esc_html_e( 'Donate via Revolut', 'juiz-outdated-post-message' ); ?></a></li>
							<li><a class="button button-secondary" href="<?php echo esc_url( 'https://wordpress.org/support/plugin/juiz-outdated-post-message/reviews/' ); ?>"><span class="dashicons dashicons-star-filled" aria-hidden="true"></span> <?php esc_html_e( 'Rate it', 'juiz-outdated-post-message' ); ?></a></li>
						</ul>
					</section>
				</div>
			</div>
		</div>
		<?php
	}
}
