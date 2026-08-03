<?php
/**
 * The public-facing functionality of the plugin.
 *
 * Defines the stylesheets and scripts used on the frontend of the site.
 */

// SECURITY: Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TTDVR_Public {

	/**
	 * The ID of this plugin.
	 *
	 * @var string $plugin_name
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @var string $version
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @param string $plugin_name The name of the plugin.
	 * @param string $version     The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Register the stylesheets for the public-facing side of the site.
	 */
	public function enqueue_styles() {
		// PRO-DEVELOPER FIX: Dynamic Versioning. 
		// This forces browsers and caching plugins (like SpeedyCache) to instantly load the newest CSS file.
		$css_file_path = TTDVR_PLUGIN_DIR . 'assets/css/frontend-style.css';
		$css_version   = file_exists( $css_file_path ) ? filemtime( $css_file_path ) : $this->version;

		// Google Fonts: Inter (UI) + JetBrains Mono (IDs / reference numbers).
		wp_enqueue_style(
			'ttdvr-google-fonts',
			'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600&display=swap',
			array(),
			null
		);

		wp_enqueue_style( 'ttdvr-document-verifier-frontend', TTDVR_PLUGIN_URL . 'assets/css/frontend-style.css', array( 'ttdvr-google-fonts' ), $css_version, 'all' );
	}

	/**
	 * Register the JavaScript for the public-facing side of the site.
	 */
	public function enqueue_scripts() {
		// If we ever need frontend JS, we load it here.
	}
}