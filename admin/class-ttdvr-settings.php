<?php
/**
 * Controller: Handles the logic for saving Global Settings.
 */

// SECURITY: Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class TTDVR_Settings {

    public function __construct() {
        add_action( 'admin_init', array( $this, 'save_global_settings' ) );
    }

    public function save_global_settings() {
        if ( isset( $_POST['ttdvr_save_settings'] ) ) {
            
            if ( isset( $_POST['ttdvr_settings_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ttdvr_settings_nonce'] ) ), 'ttdvr_save_settings_action' ) ) {
                
                if ( current_user_can( 'manage_ttdvr_documents' ) ) {
                    
                    // Save Verification Kill Switch Categories
                    $public_cats = isset( $_POST['ttdvr_public_categories'] ) ? array_map( 'intval', wp_unslash( $_POST['ttdvr_public_categories'] ) ) : array();
                    update_option( 'ttdvr_public_categories', $public_cats );

                    // Save PDF Display Preference
                    $show_pdf = isset( $_POST['ttdvr_show_pdf_link'] ) ? 'yes' : 'no';
                    update_option( 'ttdvr_show_pdf_link', $show_pdf );

                    // Save Custom Search Label
                    $custom_label = isset( $_POST['ttdvr_search_label'] ) ? sanitize_text_field( wp_unslash( $_POST['ttdvr_search_label'] ) ) : '';
                    update_option( 'ttdvr_search_label', $custom_label );

                    // Save Branding Colors
                    $bg_color = isset( $_POST['ttdvr_bg_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['ttdvr_bg_color'] ) ) : '#f4f6f9';
                    update_option( 'ttdvr_bg_color', $bg_color );

                    $btn_color = isset( $_POST['ttdvr_btn_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['ttdvr_btn_color'] ) ) : '#0e7490';
                    update_option( 'ttdvr_btn_color', $btn_color );

                    // Save Hover Color
                    $btn_hover_color = isset( $_POST['ttdvr_btn_hover_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['ttdvr_btn_hover_color'] ) ) : '#155e75';
                    update_option( 'ttdvr_btn_hover_color', $btn_hover_color );

                    // Save Per-Type Custom Field Definitions
                    if ( class_exists( 'TTDVR_Fields' ) ) {
                        $raw_fields  = isset( $_POST['ttdvr_fields'] ) ? wp_unslash( $_POST['ttdvr_fields'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized in sanitize_definitions()
                        $clean_fields = TTDVR_Fields::sanitize_definitions( $raw_fields );
                        update_option( TTDVR_Fields::OPTION_NAME, $clean_fields );
                    }

                    set_transient( 'ttdvr_settings_message', esc_html__( 'Settings & Branding successfully saved.', '24tt-document-verifier' ), 30 );
                    set_transient( 'ttdvr_settings_status', 'success', 30 );
                }
            } else {
                set_transient( 'ttdvr_settings_message', esc_html__( 'Security check failed. Please refresh and try again.', '24tt-document-verifier' ), 30 );
                set_transient( 'ttdvr_settings_status', 'error', 30 );
            }

            wp_safe_redirect( admin_url( 'admin.php?page=ttdvr-settings' ) );
            exit;
        }
    }
}

new TTDVR_Settings();