<?php
/*
Plugin Name: Juiz OutDated Post Message
Description: Add a message when your post is out to date (according to your own criteria)
Author: Geoffrey Crofte
Version: 1.2.1
Requires at least: 5.0
Requires PHP: 7.4
Author URI: https://geoffrey.crofte.fr
License: GPLv2 or later
Text Domain: juiz-outdated-post-message
Domain Path: /languages

Copyright 2014  Geoffrey Crofte  (email : support@creativejuiz.com)

This program is free software; you can redistribute it and/or
modify it under the terms of the GNU General Public License
as published by the Free Software Foundation; either version 2
of the License, or (at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program; if not, write to the Free Software
Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA  02110-1301, USA.
*/

// Prevent direct access to the plugin
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'JUIZ_ODPM_PLUGIN_NAME', 'Juiz Outdated Post Message' );
define( 'JUIZ_ODPM_VERSION', '1.2.1' );
define( 'JUIZ_ODPM_FILE', __FILE__ );
define( 'JUIZ_ODPM_DIRNAME', basename( __DIR__ ) );
define( 'JUIZ_ODPM_SLUG', 'juiz-outdated-post-message' );
define( 'JUIZ_ODPM_SETTING_NAME', 'jodpm_settings' );
define( 'JUIZ_ODPM_POST_META', '_jodpm_metabox_options' );

require_once __DIR__ . '/includes/jodpm-options.php';
require_once __DIR__ . '/includes/jodpm-editor.php';

/*
 * Translations.
 * WordPress only auto-loads translations from wp-content/languages, but this
 * plugin ships its own .mo files in /languages, so load them explicitly.
 */
if ( ! function_exists( 'juiz_odpm_load_textdomain' ) ) {
	function juiz_odpm_load_textdomain() {
		load_plugin_textdomain( 'juiz-outdated-post-message', false, JUIZ_ODPM_DIRNAME . '/languages' );
	}
	add_action( 'init', 'juiz_odpm_load_textdomain' );
}

if ( is_admin() ) {
	require_once __DIR__ . '/admin/jodpm-admin.inc.php';
	require_once __DIR__ . '/admin/jodpm-metabox.inc.php';
}

/**
 * Enqueue the front-end stylesheet, unless deactivated with the
 * `juiz_odpm_deactivate_styles` filter.
 */
if ( ! function_exists( 'juiz_odpm_enqueue_styles' ) ) {
	function juiz_odpm_enqueue_styles() {
		if ( false !== apply_filters( 'juiz_odpm_deactivate_styles', false ) ) {
			return;
		}
		wp_enqueue_style( 'juiz_outdated_post_message', plugins_url( 'css/juiz-odpm-styles.css', JUIZ_ODPM_FILE ), array(), JUIZ_ODPM_VERSION, 'all' );
	}
}

// add styles (only on singular views; the shortcode enqueues them itself elsewhere)
if ( ! function_exists( 'juiz_odpm_add_styles' ) ) {
	function juiz_odpm_add_styles() {
		if ( is_singular() ) {
			juiz_odpm_enqueue_styles();
		}
	}
	add_action( 'wp_enqueue_scripts', 'juiz_odpm_add_styles' );
}

/**
 * Turn one or more space-separated class strings into a safe class list.
 *
 * @param string[] $class_strings Class strings (possibly containing several classes each).
 * @return string Sanitized, space-separated classes (not yet attribute-escaped).
 */
if ( ! function_exists( 'juiz_odpm_sanitize_classes' ) ) {
	function juiz_odpm_sanitize_classes( $class_strings ) {
		$classes = array();
		foreach ( (array) $class_strings as $class_string ) {
			foreach ( preg_split( '/\s+/', (string) $class_string, -1, PREG_SPLIT_NO_EMPTY ) as $class ) {
				$class = sanitize_html_class( $class );
				if ( '' !== $class ) {
					$classes[] = $class;
				}
			}
		}
		return implode( ' ', array_unique( $classes ) );
	}
}

// function to get the message
if ( ! function_exists( 'get_odpm_outdated_message' ) ) {
	/**
	 * Build the outdated message markup for a post.
	 *
	 * @param bool             $shortcode Whether the message is requested by the shortcode.
	 * @param int|WP_Post|null $post      Post to check. Defaults to the current post.
	 * @return array|null Array of escaped HTML strings, or null when no message applies.
	 */
	function get_odpm_outdated_message( $shortcode = false, $post = null ) {
		$post = get_post( $post );

		if ( ! $post instanceof WP_Post ) {
			return null;
		}

		$post_options = juiz_odpm_get_post_options( $post->ID );

		// hide option is checked for this post
		if ( 'on' === $post_options['hide'] ) {
			return null;
		}

		$options = juiz_odpm_get_options();

		$where = in_array( $options['where_to_display'], juiz_odpm_get_display_positions(), true ) ? $options['where_to_display'] : 'top';

		if ( 'nowhere' === $where && ! $shortcode ) {
			return null;
		}

		$post_types = is_array( $options['post_type_concerned'] ) ? $options['post_type_concerned'] : array( 'post' );

		if ( ! in_array( $post->post_type, $post_types, true ) ) {
			return null;
		}

		$custom_delay = absint( $post_options['custom_delay'] );
		$delay        = $custom_delay > 0 ? $custom_delay : absint( $options['delay_before_outdated'] );

		// Both values are UTC timestamps, so no timezone offset sneaks in.
		$date_article = (int) get_post_time( 'U', true, $post );
		$now          = time();

		if ( $date_article <= 0 ) {
			return null;
		}

		$days_between = (int) floor( ( $now - $date_article ) / DAY_IN_SECONDS );

		if ( $days_between < $delay ) {
			return null;
		}

		$tag = tag_escape( (string) apply_filters( 'juiz_odpm_container', 'div' ) );
		$tag = '' !== $tag ? $tag : 'div';

		$extra_classes = apply_filters( 'juiz_odpm_container_classes', '' );
		$classes_sc    = juiz_odpm_sanitize_classes( array( 'juiz-outdated-message', $extra_classes ) );
		$classes_top   = juiz_odpm_sanitize_classes( array( 'juiz-outdated-message', $extra_classes, apply_filters( 'juiz_odpm_container_classes_top', 'jodpm-top' ) ) );
		$classes_bott  = juiz_odpm_sanitize_classes( array( 'juiz-outdated-message', $extra_classes, apply_filters( 'juiz_odpm_container_classes_bottom', 'jodpm-bottom' ) ) );

		$id_top  = trim( (string) apply_filters( 'juiz_odpm_container_id_top', '' ) );
		$id_bott = trim( (string) apply_filters( 'juiz_odpm_container_id_bottom', '' ) );

		// Never output the same id twice when the message is shown at the top and the bottom.
		if ( 'both' === $where && '' !== $id_bott && $id_bott === $id_top ) {
			$id_bott .= '-bottom';
		}

		$id_top  = '' !== $id_top ? ' id="' . esc_attr( $id_top ) . '"' : '';
		$id_bott = '' !== $id_bott ? ' id="' . esc_attr( $id_bott ) . '"' : '';

		// Developer-provided HTML.
		$before = wp_kses_post( (string) apply_filters( 'juiz_odpm_before_message', '' ) );
		$after  = wp_kses_post( (string) apply_filters( 'juiz_odpm_after_message', '' ) );

		// The global message is plain text.
		$message = esc_html( trim( wp_strip_all_tags( (string) $options['outdated_message'] ) ) );
		$message = str_replace( '##', esc_html( human_time_diff( $date_article, $now ) ), $message );
		$inner   = $before . '<p class="juiz-outdated-message__text">' . $message . '</p>' . $after;

		$message_sc   = '<' . $tag . ' class="' . esc_attr( $classes_sc ) . '" role="note">' . $inner . '</' . $tag . '>';
		$message_top  = '<' . $tag . ' class="' . esc_attr( $classes_top ) . '"' . $id_top . ' role="note">' . $inner . '</' . $tag . '>';
		$message_bott = '<' . $tag . ' class="' . esc_attr( $classes_bott ) . '"' . $id_bott . ' role="note">' . $inner . '</' . $tag . '>';

		return array(
			'message_top'    => $message_top,
			'message_bottom' => $message_bott,
			'message_sc'     => $message_sc,
			'where'          => $where,
		);
	}
}

/**
 * Whether the message should be injected into the content being filtered.
 *
 * @param WP_Post $post Current post.
 * @return bool
 */
if ( ! function_exists( 'juiz_odpm_should_display' ) ) {
	function juiz_odpm_should_display( $post ) {
		$is_rest = function_exists( 'wp_is_serving_rest_request' )
			? wp_is_serving_rest_request()
			: ( defined( 'REST_REQUEST' ) && REST_REQUEST );

		$display = ! is_feed()
			&& ! $is_rest
			&& ! doing_filter( 'get_the_excerpt' )
			&& is_singular()
			&& is_main_query()
			&& (int) $post->ID === (int) get_queried_object_id();

		return (bool) apply_filters( 'juiz_odpm_should_display', $display, $post );
	}
}

// add outdated message
if ( ! function_exists( 'juiz_odpm_add_outdated_message' ) ) {
	function juiz_odpm_add_outdated_message( $content ) {
		$post = get_post();

		if ( ! $post instanceof WP_Post || ! juiz_odpm_should_display( $post ) ) {
			return $content;
		}

		// `null` if:
		// * hide option for the current post is activated
		// * is not outdated thanks to criteria
		// * is not the right type of post
		$outdated_message = get_odpm_outdated_message( false, $post );

		if ( null === $outdated_message ) {
			return $content;
		}

		$where = $outdated_message['where'];

		if ( 'top' === $where || 'both' === $where ) {
			$content = $outdated_message['message_top'] . $content;
		}
		if ( 'bottom' === $where || 'both' === $where ) {
			$content = $content . $outdated_message['message_bottom'];
		}

		return $content;
	}
	add_filter( 'the_content', 'juiz_odpm_add_outdated_message' );
}

// create new shortcode
if ( ! function_exists( 'juiz_odpm_shortcode' ) ) {
	function juiz_odpm_shortcode( $atts ) {
		$message = get_odpm_outdated_message( true );

		if ( null === $message ) {
			return '';
		}

		// The shortcode may be used outside singular views, where styles are not enqueued.
		juiz_odpm_enqueue_styles();

		return apply_filters( 'juiz_odpm_shortcode', $message['message_sc'] );
	}
	add_shortcode( 'outdated', 'juiz_odpm_shortcode' );
}

// template function
if ( ! function_exists( 'get_juiz_odpm_message' ) ) {
	function get_juiz_odpm_message() {
		return do_shortcode( '[outdated]' );
	}
}
if ( ! function_exists( 'juiz_odpm_message' ) ) {
	function juiz_odpm_message() {
		echo get_juiz_odpm_message(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML escaped in get_odpm_outdated_message().
	}
}
