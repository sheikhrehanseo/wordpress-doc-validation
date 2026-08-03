<?php
/**
 * Plugin Name:       TechOrbito's Doc Validator
 * Plugin URI:        https://techorbito.com/
 * Description:       The ultimate enterprise-grade document verification system. Securely issue and verify certificates, ID cards, letters, and receipts online. Features bulk import, PDF downloads, verification shortcodes, and strict access controls to protect your institution's credibility globally.
 * Version:           1.0.0
 * Author:            TechOrbito
 * Author URI:        https://techorbito.com/
 * Text Domain:       24tt-document-verifier
 * Domain Path:       /languages
 */

// SECURITY: If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Define Plugin Constants for easy reference throughout the codebase.
 */
define( 'TTDVR_VERSION', '1.0.0' );
define( 'TTDVR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'TTDVR_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require plugin_dir_path( __FILE__ ) . 'includes/class-ttdvr-core.php';

/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 */
function run_ttdvr() {
	$plugin = new TTDVR_Core();
	$plugin->run();
}
run_ttdvr();

/**
 * Disable the "new version available / update now" banner for this plugin.
 *
 * The plugin's folder slug can match the wordpress.org repo slug, which makes
 * WordPress core flag an update against the hosted 2.2.0. Strip this plugin's
 * entry from the update transient on every load so the banner never shows.
 */
add_filter( 'site_transient_update_plugins', 'ttdvr_remove_plugin_update_notice', 20 );
function ttdvr_remove_plugin_update_notice( $transient ) {
	if ( ! is_object( $transient ) ) {
		return $transient;
	}
	$basename = plugin_basename( __FILE__ );
	if ( isset( $transient->response ) && is_array( $transient->response ) ) {
		unset( $transient->response[ $basename ] );
	}
	return $transient;
}

/**
 * Activation Hook
 * Securely sets up the required role capabilities for administrators.
 */
register_activation_hook( __FILE__, 'ttdvr_activate_plugin' );
function ttdvr_activate_plugin() {
	$role = get_role( 'administrator' );
	if ( ! empty( $role ) ) {
		$role->add_cap( 'manage_ttdvr_documents' );
	}
}

/**
 * Deactivation Hook
 * We intentionally leave capabilities in place to prevent data loss 
 * in case of accidental deactivation.
 */
register_deactivation_hook( __FILE__, 'ttdvr_deactivate_plugin' );
function ttdvr_deactivate_plugin() {
	// Future cleanup logic goes here if needed.
}