<?php
/**
 * Provide a dashboard view for the Global Settings.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// DISPLAY FEEDBACK MESSAGES
$message = get_transient( 'ttdvr_settings_message' );
$status  = get_transient( 'ttdvr_settings_status' );

if ( $message ) {
    echo '<div class="notice ttdvr-notice notice-' . esc_attr( $status ) . ' is-dismissible" style="margin-left:0; margin-bottom: 20px;"><p><strong>' . esc_html( $message ) . '</strong></p></div>';
    delete_transient( 'ttdvr_settings_message' );
    delete_transient( 'ttdvr_settings_status' );
}

// RETRIEVE CURRENT SETTINGS
$all_categories = get_terms( array( 'taxonomy' => 'ttdvr_doc_category', 'hide_empty' => false ) );
$default_cats   = array();
if ( ! empty( $all_categories ) && ! is_wp_error( $all_categories ) ) {
    foreach ( $all_categories as $cat ) {
        $default_cats[] = $cat->term_id;
    }
}

$active_cats  = get_option( 'ttdvr_public_categories', $default_cats );
$show_pdf     = get_option( 'ttdvr_show_pdf_link', 'yes' );
$search_label = get_option( 'ttdvr_search_label', 'Document ID / Reference Number / Certificate ID' );

// Retrieve Color Settings
$bg_color        = get_option( 'ttdvr_bg_color', '#f4f6f9' );
$btn_color       = get_option( 'ttdvr_btn_color', '#0e7490' );
$btn_hover_color = get_option( 'ttdvr_btn_hover_color', '#155e75' );

// Retrieve Custom Field Definitions + doc types for the builder
$ttdvr_doc_types    = class_exists( 'TTDVR_Fields' ) ? TTDVR_Fields::get_document_types() : array();
$ttdvr_custom_fields = class_exists( 'TTDVR_Fields' ) ? TTDVR_Fields::get_all_field_definitions() : array();
?>

<div class="wrap ttdvr-admin-wrap">
    <div class="ttdvr-dashboard-header">
        <h1><?php esc_html_e( 'Global Settings', '24tt-document-verifier' ); ?></h1>
        <p class="about-text"><?php esc_html_e( 'Configure the security, visibility, and branding of your document verification system.', '24tt-document-verifier' ); ?></p>
    </div>

    <div class="ttdvr-dashboard-layout">
        
        <div class="ttdvr-dashboard-main">
            <form method="post" action="">
                <?php wp_nonce_field( 'ttdvr_save_settings_action', 'ttdvr_settings_nonce' ); ?>

                <div class="ttdvr-card">
                    <h2><?php esc_html_e( 'Verification "Kill Switch" (Category Access)', '24tt-document-verifier' ); ?></h2>
                    <p class="description" style="margin-bottom: 20px;">
                        <?php esc_html_e( 'Select which document categories are allowed to be verified publicly.', '24tt-document-verifier' ); ?>
                    </p>
                    <table class="form-table" style="border-top: 1px solid #f0f0f1; padding-top: 10px;">
                        <tbody>
                            <?php if ( ! empty( $all_categories ) && ! is_wp_error( $all_categories ) ) : ?>
                                <?php foreach ( $all_categories as $category ) : ?>
                                    <tr>
                                        <th scope="row" style="padding: 10px 0;"><strong><?php echo esc_html( $category->name ); ?></strong></th>
                                        <td style="padding: 10px 10px;">
                                            <label>
                                                <input type="checkbox" name="ttdvr_public_categories[]" value="<?php echo esc_attr( $category->term_id ); ?>" <?php checked( in_array( $category->term_id, $active_cats ) ); ?>>
                                                <span style="color: #28a745; font-weight: 500;"><?php esc_html_e( 'Publicly Verifiable', '24tt-document-verifier' ); ?></span>
                                            </label>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="ttdvr-card">
                    <h2><?php esc_html_e( 'Frontend Appearance & Branding', '24tt-document-verifier' ); ?></h2>
                    <p class="description" style="margin-bottom: 20px;">
                        <?php esc_html_e( 'Customize the colors and labels of the public verification portal to match your institution\'s branding.', '24tt-document-verifier' ); ?>
                    </p>
                    
                    <table class="form-table" style="border-top: 1px solid #f0f0f1; padding-top: 10px;">
                        <tr>
                            <th scope="row" style="padding: 10px 0;">
                                <label for="ttdvr_search_label"><strong><?php esc_html_e( 'Search Input Label', '24tt-document-verifier' ); ?></strong></label>
                            </th>
                            <td style="padding: 10px 10px;">
                                <input type="text" id="ttdvr_search_label" name="ttdvr_search_label" value="<?php echo esc_attr( $search_label ); ?>" class="regular-text" style="width: 100%;">
                            </td>
                        </tr>
                        <tr>
                            <th scope="row" style="padding: 10px 0;">
                                <label for="ttdvr_bg_color"><strong><?php esc_html_e( 'Background Color', '24tt-document-verifier' ); ?></strong></label>
                            </th>
                            <td style="padding: 10px 10px;">
                                <input type="color" id="ttdvr_bg_color" name="ttdvr_bg_color" value="<?php echo esc_attr( $bg_color ); ?>">
                                <span class="description" style="margin-left: 10px;"><?php esc_html_e( 'The main background color behind the verification box.', '24tt-document-verifier' ); ?></span>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row" style="padding: 10px 0;">
                                <label for="ttdvr_btn_color"><strong><?php esc_html_e( 'Primary Button Color', '24tt-document-verifier' ); ?></strong></label>
                            </th>
                            <td style="padding: 10px 10px;">
                                <input type="color" id="ttdvr_btn_color" name="ttdvr_btn_color" value="<?php echo esc_attr( $btn_color ); ?>">
                                <span class="description" style="margin-left: 10px;"><?php esc_html_e( 'The color of the "Verify" button.', '24tt-document-verifier' ); ?></span>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row" style="padding: 10px 0;">
                                <label for="ttdvr_btn_hover_color"><strong><?php esc_html_e( 'Button Hover Color', '24tt-document-verifier' ); ?></strong></label>
                            </th>
                            <td style="padding: 10px 10px;">
                                <input type="color" id="ttdvr_btn_hover_color" name="ttdvr_btn_hover_color" value="<?php echo esc_attr( $btn_hover_color ); ?>">
                                <span class="description" style="margin-left: 10px;"><?php esc_html_e( 'The color the button changes to when a mouse hovers over it.', '24tt-document-verifier' ); ?></span>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row" style="padding: 10px 0;"><strong><?php esc_html_e( 'Document File (PDF/JPG)', '24tt-document-verifier' ); ?></strong></th>
                            <td style="padding: 10px 10px;">
                                <label>
                                    <input type="checkbox" name="ttdvr_show_pdf_link" value="yes" <?php checked( $show_pdf, 'yes' ); ?>>
                                    <?php esc_html_e( 'Show the "Download / View File" link on the success results page.', '24tt-document-verifier' ); ?>
                                </label>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="ttdvr-card">
                    <h2><?php esc_html_e( 'Custom Fields per Document Type', '24tt-document-verifier' ); ?></h2>
                    <p class="description" style="margin-bottom: 20px;">
                        <?php esc_html_e( 'Define extra fields that only appear when a document uses a specific type (e.g. "Parties Involved" for contracts). These fields show on the document editor and on the public verification result.', '24tt-document-verifier' ); ?>
                    </p>

                    <style>
                        .ttdvr-cf-table { width:100%; border-collapse:collapse; margin-bottom:14px; }
                        .ttdvr-cf-table th, .ttdvr-cf-table td { text-align:left; padding:8px 6px; border-bottom:1px solid #f0f0f1; vertical-align:middle; }
                        .ttdvr-cf-table th { font-size:12px; text-transform:uppercase; letter-spacing:.04em; color:#787c82; }
                        .ttdvr-cf-table select, .ttdvr-cf-table input { width:100%; margin:0; }
                        .ttdvr-cf-remove { color:#d63638 !important; }
                        .ttdvr-cf-badge { display:inline-block; background:#eef2f7; color:#475569; border:1px solid #e2e8f0; border-radius:999px; padding:2px 9px; font-size:11px; font-weight:600; }
                    </style>

                    <table class="ttdvr-cf-table" id="ttdvr-custom-fields-table">
                        <thead>
                            <tr>
                                <th style="width:22%"><?php esc_html_e( 'Document Type', '24tt-document-verifier' ); ?></th>
                                <th style="width:26%"><?php esc_html_e( 'Field Label', '24tt-document-verifier' ); ?></th>
                                <th style="width:16%"><?php esc_html_e( 'Field Type', '24tt-document-verifier' ); ?></th>
                                <th style="width:26%"><?php esc_html_e( 'Options (if Dropdown)', '24tt-document-verifier' ); ?></th>
                                <th style="width:10%"></th>
                            </tr>
                        </thead>
                        <tbody id="ttdvr-custom-fields-body">
                            <!-- Rows injected by JS -->
                        </tbody>
                    </table>

                    <button type="button" class="button button-secondary" id="ttdvr-add-field-rule">
                        + <?php esc_html_e( 'Add Field Rule', '24tt-document-verifier' ); ?>
                    </button>
                    <p class="description" style="margin-top:10px;">
                        <?php esc_html_e( 'Tip: For Dropdown fields, enter options as a comma-separated list (e.g. "Draft, Signed, Archived").', '24tt-document-verifier' ); ?>
                    </p>

                    <script type="text/template" id="ttdvr-cf-row-template">
                        <tr class="ttdvr-cf-row">
                            <td>
                                <select class="ttdvr-cf-type-select" data-name="doc_type">
                                    <?php foreach ( $ttdvr_doc_types as $dt_value => $dt_label ) : ?>
                                        <option value="<?php echo esc_attr( $dt_value ); ?>"><?php echo esc_html( $dt_label ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="text" class="ttdvr-cf-label" data-name="label" placeholder="<?php esc_attr_e( 'e.g. Parties Involved', '24tt-document-verifier' ); ?>"></td>
                            <td>
                                <select class="ttdvr-cf-fieldtype" data-name="type">
                                    <option value="text"><?php esc_html_e( 'Text', '24tt-document-verifier' ); ?></option>
                                    <option value="number"><?php esc_html_e( 'Number', '24tt-document-verifier' ); ?></option>
                                    <option value="date"><?php esc_html_e( 'Date', '24tt-document-verifier' ); ?></option>
                                    <option value="textarea"><?php esc_html_e( 'Textarea', '24tt-document-verifier' ); ?></option>
                                    <option value="select"><?php esc_html_e( 'Dropdown', '24tt-document-verifier' ); ?></option>
                                </select>
                            </td>
                            <td><input type="text" class="ttdvr-cf-options" data-name="options" placeholder="<?php esc_attr_e( 'Comma-separated', '24tt-document-verifier' ); ?>"></td>
                            <td><button type="button" class="button button-small button-link-delete ttdvr-cf-remove"><?php esc_html_e( 'Remove', '24tt-document-verifier' ); ?></button></td>
                        </tr>
                    </script>
                </div>

                <p class="submit">
                    <input type="submit" name="ttdvr_save_settings" id="submit" class="button button-primary button-large" value="<?php esc_attr_e( 'Save Settings', '24tt-document-verifier' ); ?>">
                </p>
            </form>
        </div>

    </div>
</div>