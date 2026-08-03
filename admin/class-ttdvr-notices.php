<?php
/**
 * Handles admin notices.
 *
 * The "Excellent work! ... 5-star rating" review banner has been removed.
 * This class is kept so the existing loader hooks in TTDVR_Core don't break,
 * but it no longer renders anything.
 */

// SECURITY: Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TTDVR_Notices {

	/**
	 * Display admin notices. Intentionally empty — review/upsell banners removed.
	 */
	public function display_notices() {
		// No-op.
	}

	/**
	 * AJAX dismiss handler. Kept so existing wp_ajax hook doesn't fatal; does nothing.
	 */
	public function dismiss_notice_ajax() {
		check_ajax_referer( 'ttdvr_admin_js_nonce', 'nonce' );
		wp_send_json_success();
	}
}
