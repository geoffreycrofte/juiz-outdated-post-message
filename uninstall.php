<?php
/**
 * Uninstall Juiz Outdated Post Message: remove the settings and all per-post options.
 *
 * The main plugin file is not loaded here, so the option and meta keys are literal
 * (they match JUIZ_ODPM_SETTING_NAME and JUIZ_ODPM_POST_META).
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( is_multisite() ) {
	// One pass per site is unavoidable: each site has its own tables.
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $jodpm_site_id ) {
		switch_to_blog( $jodpm_site_id );
		delete_option( 'jodpm_settings' );
		delete_post_meta_by_key( '_jodpm_metabox_options' ); // Single DELETE statement.
		restore_current_blog();
	}
} else {
	delete_option( 'jodpm_settings' );
	delete_post_meta_by_key( '_jodpm_metabox_options' ); // Single DELETE statement.
}
