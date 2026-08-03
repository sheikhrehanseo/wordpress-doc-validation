<?php
/**
 * Provide a public-facing view for the document verification search form.
 * * This file renders the shortcode [verify_document] and handles the display of results.
 */

// SECURITY: Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// 1. RETRIEVE BRANDING & DISPLAY SETTINGS
$bg_color     = get_option( 'ttdvr_bg_color', '#088599' ); // Defaults to 24TT Teal
$btn_color    = get_option( 'ttdvr_btn_color', '#0073aa' ); // Defaults to WP Blue
$search_label = get_option( 'ttdvr_search_label', esc_html__( 'Certificate ID:', '24tt-document-verifier' ) );
$show_pdf     = get_option( 'ttdvr_show_pdf_link', 'yes' );

// 2. HANDLE SEARCH REQUEST LOGIC
$cert_id       = isset( $_POST['ttdvr_cert_id'] ) ? sanitize_text_field( $_POST['ttdvr_cert_id'] ) : '';
$result_status = null;
$document      = null;

if ( ! empty( $cert_id ) && isset( $_POST['ttdvr_verify_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ttdvr_verify_nonce'] ) ), 'ttdvr_verify_action' ) ) {
    
    global $wpdb;
    
    // Securely search the database for the exact Verification ID
    $post_id = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_ttdvr_verification_id' AND meta_value = %s LIMIT 1", $cert_id ) );

    if ( $post_id && get_post_status( $post_id ) === 'publish' ) {
        
        // Check the "Kill Switch" to see if the category is restricted
        $public_cats   = get_option( 'ttdvr_public_categories', array() );
        $doc_terms     = wp_get_post_terms( $post_id, 'ttdvr_doc_category', array( 'fields' => 'ids' ) );
        $is_restricted = false;

        // If the document has categories, check if ANY of them are allowed
        if ( ! empty( $doc_terms ) ) {
            $intersect = array_intersect( $doc_terms, $public_cats );
            if ( empty( $intersect ) ) {
                $is_restricted = true; // No overlap found, it is restricted!
            }
        }

        if ( $is_restricted ) {
            $result_status = 'restricted';
        } else {
            // Document is Valid and Public! Grab the data to display.
            $result_status = 'valid';
            $document = array(
                'id'         => $cert_id,
                'recipient'  => get_post_meta( $post_id, '_ttdvr_recipient_name', true ),
                'type'       => get_post_meta( $post_id, '_ttdvr_document_type', true ),
                'course'     => get_post_meta( $post_id, '_ttdvr_course_subject', true ),
                'date'       => get_post_meta( $post_id, '_ttdvr_issued_date', true ),
                'pdf'        => get_post_meta( $post_id, '_ttdvr_document_pdf_url', true ),
                'categories' => wp_get_post_terms( $post_id, 'ttdvr_doc_category', array( 'fields' => 'names' ) )
            );
        }
    } else {
        $result_status = 'invalid';
    }
}
?>

<style>
    .ttdvr-public-wrapper {
        background-color: <?php echo esc_attr( $bg_color ); ?>;
        padding: 40px 20px;
        display: flex;
        justify-content: center;
        font-family: Arial, sans-serif;
    }
    .ttdvr-public-card {
        background: #ffffff;
        padding: 30px;
        border-radius: 4px;
        max-width: 600px;
        width: 100%;
        box-shadow: 0 4px 10px rgba(0,0,0,0.15);
    }
    .ttdvr-public-btn {
        background-color: <?php echo esc_attr( $btn_color ); ?>;
        color: #ffffff;
        border: none;
        padding: 12px 20px;
        width: 100%;
        cursor: pointer;
        border-radius: 4px;
        font-weight: bold;
        font-size: 16px;
        margin-top: 10px;
        transition: opacity 0.3s ease;
    }
    .ttdvr-public-btn:hover {
        opacity: 0.9;
    }
    .ttdvr-public-input {
        width: 100%;
        padding: 10px;
        margin-top: 5px;
        border: 1px solid #ccc;
        border-radius: 4px;
        box-sizing: border-box;
    }
    .ttdvr-result-table td {
        padding: 10px;
        border: 1px solid #e2e8f0;
    }
</style>

<div class="ttdvr-public-wrapper">
    <div class="ttdvr-public-card">
        <h2 style="text-align: center; margin-top: 0; margin-bottom: 25px;"><?php esc_html_e( 'Verify Document', '24tt-document-verifier' ); ?></h2>
        
        <form method="post" action="">
            <?php wp_nonce_field( 'ttdvr_verify_action', 'ttdvr_verify_nonce' ); ?>
            
            <label for="ttdvr_cert_id" style="font-size: 14px; color: #333;"><?php echo esc_html( $search_label ); ?></label>
            <input type="text" id="ttdvr_cert_id" name="ttdvr_cert_id" class="ttdvr-public-input" required value="<?php echo esc_attr( $cert_id ); ?>">
            
            <button type="submit" class="ttdvr-public-btn"><?php esc_html_e( 'Verify', '24tt-document-verifier' ); ?></button>
        </form>

        <?php if ( $result_status === 'restricted' ) : ?>
            
            <div style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 4px; margin-top: 25px; text-align: center; font-weight: bold; border: 1px solid #f5c6cb;">
                <?php esc_html_e( 'This document category is restricted and not available for public verification.', '24tt-document-verifier' ); ?>
            </div>

        <?php elseif ( $result_status === 'invalid' ) : ?>
            
            <div style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 4px; margin-top: 25px; text-align: center; font-weight: bold; border: 1px solid #f5c6cb;">
                <?php esc_html_e( 'Document Not Found. Please check the ID and try again.', '24tt-document-verifier' ); ?>
            </div>

        <?php elseif ( $result_status === 'valid' && $document ) : ?>
            
            <div style="border: 1px solid #28a745; border-radius: 4px; margin-top: 25px; padding: 20px; background-color: #f0fdf4;">
                <h3 style="color: #28a745; margin-top: 0; margin-bottom: 15px;"><?php esc_html_e( 'Document Found:', '24tt-document-verifier' ); ?> <?php echo esc_html( $document['id'] ); ?></h3>
                
                <p style="margin: 5px 0;"><strong><?php esc_html_e( 'Verification Status:', '24tt-document-verifier' ); ?> <span style="color: #28a745;"><?php esc_html_e( 'VALID', '24tt-document-verifier' ); ?></span></strong></p>
                
                <?php if ( ! empty( $document['categories'] ) && ! is_wp_error( $document['categories'] ) ) : ?>
                    <p style="margin: 5px 0 15px 0; font-size: 14px;"><strong><?php esc_html_e( 'Categories:', '24tt-document-verifier' ); ?></strong> <?php echo esc_html( join( ', ', $document['categories'] ) ); ?></p>
                <?php endif; ?>
                
                <p style="margin-bottom: 5px;"><?php esc_html_e( 'Details:', '24tt-document-verifier' ); ?></p>
                <table class="ttdvr-result-table" style="width:100%; border-collapse: collapse; background: #ffffff; font-size: 14px;">
                    <tbody>
                        <tr>
                            <td style="width: 40%; color: #555;">ID:</td>
                            <td><strong><?php echo esc_html( $document['id'] ); ?></strong></td>
                        </tr>
                        <?php if ( $document['recipient'] ) : ?>
                        <tr>
                            <td style="color: #555;">Recipient Name:</td>
                            <td><?php echo esc_html( $document['recipient'] ); ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if ( $document['type'] ) : ?>
                        <tr>
                            <td style="color: #555;">Document Type:</td>
                            <td><?php echo esc_html( $document['type'] ); ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if ( $document['course'] ) : ?>
                        <tr>
                            <td style="color: #555;">Course / Subject:</td>
                            <td><?php echo esc_html( $document['course'] ); ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if ( $document['date'] ) : ?>
                        <tr>
                            <td style="color: #555;">Issued Date:</td>
                            <td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $document['date'] ) ) ); ?></td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>

                <?php if ( 'yes' === $show_pdf && $document['pdf'] ) : ?>
                    <div style="margin-top: 15px; text-align: center;">
                        <a href="<?php echo esc_url( $document['pdf'] ); ?>" target="_blank" style="color: #0073aa; text-decoration: none; font-weight: bold;">
                            <span class="dashicons dashicons-pdf" style="vertical-align: middle;"></span> <?php esc_html_e( 'View / Download Original File', '24tt-document-verifier' ); ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>

        <?php endif; ?>
    </div>
</div>