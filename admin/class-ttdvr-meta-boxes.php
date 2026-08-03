<?php
/**
 * Handles the creation and saving of custom meta boxes for the Document CPT.
 */

// SECURITY: Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class TTDVR_Meta_Boxes {

    /**
     * Register the meta boxes.
     */
    public function add_meta_boxes() {
        add_meta_box(
            'ttdvr_document_details',
            esc_html__( 'Document Details & Verification Data', '24tt-document-verifier' ),
            array( $this, 'render_meta_box' ),
            'ttdvr_document',
            'normal',
            'high'
        );
    }

    /**
     * Render the HTML for the meta box.
     */
    public function render_meta_box( $post ) {
        // Secure nonce field
        wp_nonce_field( 'ttdvr_save_document_details', 'ttdvr_document_nonce' );

        // Retrieve existing data
        $verification_id        = get_post_meta( $post->ID, '_ttdvr_verification_id', true );
        $recipient_name         = get_post_meta( $post->ID, '_ttdvr_recipient_name', true );
        $phone                  = get_post_meta( $post->ID, '_ttdvr_phone', true );
        $email                  = get_post_meta( $post->ID, '_ttdvr_email', true );
        $date_of_birth          = get_post_meta( $post->ID, '_ttdvr_date_of_birth', true );
        $address                = get_post_meta( $post->ID, '_ttdvr_address', true );
        $document_type          = get_post_meta( $post->ID, '_ttdvr_document_type', true );
        $document_type_other    = get_post_meta( $post->ID, '_ttdvr_document_type_other', true );
        $awarding_body          = get_post_meta( $post->ID, '_ttdvr_awarding_body', true );
        $course_subject         = get_post_meta( $post->ID, '_ttdvr_course_subject', true );
        $grade                  = get_post_meta( $post->ID, '_ttdvr_grade', true );
        $performance            = get_post_meta( $post->ID, '_ttdvr_performance', true );
        $issued_date            = get_post_meta( $post->ID, '_ttdvr_issued_date', true );
        $effective_until_date   = get_post_meta( $post->ID, '_ttdvr_effective_until_date', true );
        $document_pdf_url       = get_post_meta( $post->ID, '_ttdvr_document_pdf_url', true );
        $course_details_remarks = get_post_meta( $post->ID, '_ttdvr_course_details_remarks', true );
        $is_revoked             = get_post_meta( $post->ID, '_ttdvr_is_revoked', true );

        // Custom field defs for the currently selected type (rendered for ALL types; JS toggles visibility).
        $all_cf_defs = class_exists( 'TTDVR_Fields' ) ? TTDVR_Fields::get_all_field_definitions() : array();
        $cf_prefix   = class_exists( 'TTDVR_Fields' ) ? TTDVR_Fields::META_PREFIX : '_ttdvr_cf_';

        $document_type_options = array(
            ''                          => esc_html__( 'Select Document Type', '24tt-document-verifier' ),
            'Letter'                    => esc_html__( 'Letter', '24tt-document-verifier' ),
            'Certificate of Merit'      => esc_html__( 'Certificate of Merit', '24tt-document-verifier' ),
            'Certificate of Completion' => esc_html__( 'Certificate of Completion', '24tt-document-verifier' ),
            'Memorandum of Understanding' => esc_html__( 'Memorandum of Understanding', '24tt-document-verifier' ),
            'Proposal'                  => esc_html__( 'Proposal', '24tt-document-verifier' ),
            'Invoice'                   => esc_html__( 'Invoice', '24tt-document-verifier' ),
            'Receipt'                   => esc_html__( 'Receipt', '24tt-document-verifier' ),
            'Quotation'                 => esc_html__( 'Quotation', '24tt-document-verifier' ),
            'Contract/Agreement'        => esc_html__( 'Contract/Agreement', '24tt-document-verifier' ),
            'Company Resolution'        => esc_html__( 'Company Resolution', '24tt-document-verifier' ),
            'Offer'                     => esc_html__( 'Offer', '24tt-document-verifier' ),
            'Business Letter'           => esc_html__( 'Business Letter', '24tt-document-verifier' ),
            'Other'                     => esc_html__( 'Other (specify below)', '24tt-document-verifier' ),
        );
        ?>
        <div style="background:#f9f9f9; padding: 15px; border: 1px solid #e5e5e5; margin-bottom: 20px;">
            <p>
                <label for="ttdvr_verification_id"><strong><?php esc_html_e( 'Verification ID (Required):', '24tt-document-verifier' ); ?></strong></label><br>
                <input type="text" id="ttdvr_verification_id" name="ttdvr_verification_id" value="<?php echo esc_attr( $verification_id ); ?>" class="large-text" required style="font-size: 18px; font-weight: bold; color: #007cba;">
                <span class="description"><?php esc_html_e( 'The unique Certificate ID, Ref. No., or Receipt No. used for verification.', '24tt-document-verifier' ); ?></span>
            </p>
        </div>

        <table class="form-table">
            <tr>
                <th><label for="ttdvr_document_type"><?php esc_html_e( 'Document Type', '24tt-document-verifier' ); ?></label></th>
                <td>
                    <select id="ttdvr_document_type" name="ttdvr_document_type" class="regular-text">
                        <?php foreach ( $document_type_options as $value => $label ) : ?>
                            <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $document_type, $value ); ?>><?php echo esc_html( $label ); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" id="ttdvr_document_type_other" name="ttdvr_document_type_other" value="<?php echo esc_attr( $document_type_other ); ?>" placeholder="<?php esc_attr_e( 'Specify Document Type', '24tt-document-verifier' ); ?>" style="margin-top: 5px; <?php echo ( 'Other' !== $document_type && empty( $document_type_other ) ) ? 'display:none;' : 'display:block;'; ?>">
                </td>
            </tr>
            <tr>
                <th><label for="ttdvr_is_revoked"><?php esc_html_e( 'Revoked Status', '24tt-document-verifier' ); ?></label></th>
                <td>
                    <label style="display:inline-flex; align-items:center; gap:8px; padding:6px 12px; background:#fef2f2; border:1px solid #fee2e2; border-radius:8px;">
                        <input type="checkbox" id="ttdvr_is_revoked" name="ttdvr_is_revoked" value="1" <?php checked( $is_revoked, '1' ); ?>>
                        <span style="color:#b91c1c; font-weight:600;"><?php esc_html_e( 'Mark this document as Revoked (shows a red "Document Revoked" warning on the frontend, overriding valid/expired status)', '24tt-document-verifier' ); ?></span>
                    </label>
                </td>
            </tr>
            <tr>
                <th><label for="ttdvr_recipient_name"><?php esc_html_e( 'Recipient Name', '24tt-document-verifier' ); ?></label></th>
                <td><input type="text" id="ttdvr_recipient_name" name="ttdvr_recipient_name" value="<?php echo esc_attr( $recipient_name ); ?>" class="large-text"></td>
            </tr>
            <tr>
                <th><label for="ttdvr_course_subject"><?php esc_html_e( 'Course / Subject', '24tt-document-verifier' ); ?></label></th>
                <td><input type="text" id="ttdvr_course_subject" name="ttdvr_course_subject" value="<?php echo esc_attr( $course_subject ); ?>" class="large-text"></td>
            </tr>
            <tr>
                <th><label for="ttdvr_issued_date"><?php esc_html_e( 'Issued Date', '24tt-document-verifier' ); ?></label></th>
                <td><input type="date" id="ttdvr_issued_date" name="ttdvr_issued_date" value="<?php echo esc_attr( $issued_date ); ?>" class="regular-text"></td>
            </tr>
            <tr>
                <th><label for="ttdvr_effective_until_date"><?php esc_html_e( 'Valid Until (Expiration)', '24tt-document-verifier' ); ?></label></th>
                <td>
                    <input type="date" id="ttdvr_effective_until_date" name="ttdvr_effective_until_date" value="<?php echo esc_attr( $effective_until_date ); ?>" class="regular-text">
                    <p class="description"><?php esc_html_e( 'Leave blank if the document never expires.', '24tt-document-verifier' ); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="ttdvr_awarding_body"><?php esc_html_e( 'Awarding Body', '24tt-document-verifier' ); ?></label></th>
                <td><input type="text" id="ttdvr_awarding_body" name="ttdvr_awarding_body" value="<?php echo esc_attr( $awarding_body ); ?>" class="regular-text"></td>
            </tr>
            <tr>
                <th><label for="ttdvr_grade"><?php esc_html_e( 'Grade / Performance', '24tt-document-verifier' ); ?></label></th>
                <td>
                    <select id="ttdvr_grade" name="ttdvr_grade">
                        <option value=""><?php esc_html_e( 'Select Grade', '24tt-document-verifier' ); ?></option>
                        <?php
                        $grades = array( 'A', 'B', 'C', 'D', 'E', 'Pass', 'Distinction', 'Merit', 'Credit', 'Participation', 'Completion', 'N/A' );
                        foreach ( $grades as $g ) {
                            echo '<option value="' . esc_attr( $g ) . '" ' . selected( $grade, $g, false ) . '>' . esc_html( $g ) . '</option>';
                        }
                        ?>
                    </select>
                    <input type="number" id="ttdvr_performance" name="ttdvr_performance" value="<?php echo esc_attr( $performance ); ?>" min="0" max="100" class="small-text" placeholder="%"> %
                </td>
            </tr>
            
            <tr>
                <th><label for="ttdvr_document_pdf_url"><?php esc_html_e( 'Document File (PDF/JPG)', '24tt-document-verifier' ); ?></label></th>
                <td>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <input type="url" id="ttdvr_document_pdf_url" name="ttdvr_document_pdf_url" value="<?php echo esc_url( $document_pdf_url ); ?>" class="large-text" placeholder="https://..." style="width: 70%;">
                        <button type="button" class="button button-secondary" id="ttdvr_upload_pdf_btn">
                            <span class="dashicons dashicons-upload" style="margin-top: 3px;"></span> <?php esc_html_e( 'Upload File', '24tt-document-verifier' ); ?>
                        </button>
                    </div>
                    <p class="description"><?php esc_html_e( 'Upload a PDF or JPG file directly, or paste a link. (Optional)', '24tt-document-verifier' ); ?></p>
                </td>
            </tr>
            
            <tr>
                <th><label><?php esc_html_e( 'Contact Info', '24tt-document-verifier' ); ?></label></th>
                <td>
                    <input type="tel" id="ttdvr_phone" name="ttdvr_phone" value="<?php echo esc_attr( $phone ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Phone', '24tt-document-verifier' ); ?>">
                    <input type="email" id="ttdvr_email" name="ttdvr_email" value="<?php echo esc_attr( $email ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Email', '24tt-document-verifier' ); ?>">
                </td>
            </tr>
            <tr>
                <th><label for="ttdvr_course_details_remarks"><?php esc_html_e( 'Remarks / Details', '24tt-document-verifier' ); ?></label></th>
                <td><textarea id="ttdvr_course_details_remarks" name="ttdvr_course_details_remarks" rows="4" class="large-text"><?php echo esc_textarea( $course_details_remarks ); ?></textarea></td>
            </tr>
        </table>

        <?php if ( ! empty( $all_cf_defs ) ) : ?>
        <div id="ttdvr-custom-fields-wrap" style="display:none; margin-top:10px; border-top:1px solid #e5e5e5; padding-top:15px;">
            <h3 style="margin:0 0 4px;"><?php esc_html_e( 'Additional Fields', '24tt-document-verifier' ); ?></h3>
            <p class="description" style="margin-top:0;"><?php esc_html_e( 'These fields are specific to the selected Document Type.', '24tt-document-verifier' ); ?></p>
            <table class="form-table">
                <?php foreach ( $all_cf_defs as $cf_doc_type => $cf_fields ) : ?>
                    <?php foreach ( $cf_fields as $cf ) :
                        $input_name = 'ttdvr_cf__' . $cf['key'];
                        $meta_value = get_post_meta( $post->ID, $cf_prefix . $cf['key'], true );
                        ?>
                        <tr data-cf-doc-type="<?php echo esc_attr( $cf_doc_type ); ?>" style="display:none;">
                            <th><label for="<?php echo esc_attr( $input_name ); ?>"><?php echo esc_html( $cf['label'] ); ?></label></th>
                            <td>
                                <?php if ( 'textarea' === $cf['type'] ) : ?>
                                    <textarea id="<?php echo esc_attr( $input_name ); ?>" name="<?php echo esc_attr( $input_name ); ?>" rows="3" class="large-text"><?php echo esc_textarea( $meta_value ); ?></textarea>
                                <?php elseif ( 'select' === $cf['type'] ) : ?>
                                    <select id="<?php echo esc_attr( $input_name ); ?>" name="<?php echo esc_attr( $input_name ); ?>" class="regular-text">
                                        <option value=""><?php esc_html_e( '— Select —', '24tt-document-verifier' ); ?></option>
                                        <?php foreach ( $cf['options'] as $opt ) : ?>
                                            <option value="<?php echo esc_attr( $opt ); ?>" <?php selected( $meta_value, $opt ); ?>><?php echo esc_html( $opt ); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php elseif ( 'number' === $cf['type'] ) : ?>
                                    <input type="number" id="<?php echo esc_attr( $input_name ); ?>" name="<?php echo esc_attr( $input_name ); ?>" value="<?php echo esc_attr( $meta_value ); ?>" class="regular-text">
                                <?php elseif ( 'date' === $cf['type'] ) : ?>
                                    <input type="date" id="<?php echo esc_attr( $input_name ); ?>" name="<?php echo esc_attr( $input_name ); ?>" value="<?php echo esc_attr( $meta_value ); ?>" class="regular-text">
                                <?php else : ?>
                                    <input type="text" id="<?php echo esc_attr( $input_name ); ?>" name="<?php echo esc_attr( $input_name ); ?>" value="<?php echo esc_attr( $meta_value ); ?>" class="large-text">
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </table>
        </div>
        <?php endif; ?>
        <?php
    }

    /**
     * Save the meta box data safely.
     */
    public function save_meta_box_data( $post_id ) {
        // 1. Check Nonce
        if ( ! isset( $_POST['ttdvr_document_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ttdvr_document_nonce'] ) ), 'ttdvr_save_document_details' ) ) {
            return;
        }

        // 2. Prevent autosave looping
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        // 3. Strict Capability Check (RBAC mapped)
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        // We need the global database object for our duplicate check
        global $wpdb;

        // 4. Map inputs to meta keys
        $fields = array(
            'ttdvr_verification_id'        => '_ttdvr_verification_id',
            'ttdvr_recipient_name'         => '_ttdvr_recipient_name',
            'ttdvr_phone'                  => '_ttdvr_phone',
            'ttdvr_email'                  => '_ttdvr_email',
            'ttdvr_date_of_birth'          => '_ttdvr_date_of_birth',
            'ttdvr_address'                => '_ttdvr_address',
            'ttdvr_document_type'          => '_ttdvr_document_type',
            'ttdvr_document_type_other'    => '_ttdvr_document_type_other',
            'ttdvr_awarding_body'          => '_ttdvr_awarding_body',
            'ttdvr_course_subject'         => '_ttdvr_course_subject',
            'ttdvr_grade'                  => '_ttdvr_grade',
            'ttdvr_performance'            => '_ttdvr_performance',
            'ttdvr_issued_date'            => '_ttdvr_issued_date',
            'ttdvr_effective_until_date'   => '_ttdvr_effective_until_date',
            'ttdvr_document_pdf_url'       => '_ttdvr_document_pdf_url',
            'ttdvr_course_details_remarks' => '_ttdvr_course_details_remarks',
        );

        // 5. Sanitize and Save
        foreach ( $fields as $input_name => $meta_key ) {
            $posted_value = isset( $_POST[ $input_name ] ) ? wp_unslash( $_POST[ $input_name ] ) : '';

            // --- THE NEW SHIELD: Catch the Verification ID before it saves ---
            if ( 'ttdvr_verification_id' === $input_name ) {
                $new_value = sanitize_text_field( $posted_value );
                
                if ( ! empty( $new_value ) ) {
                    // Check if this ID exists on any OTHER document
                    $existing_post = $wpdb->get_var( $wpdb->prepare( 
                        "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_ttdvr_verification_id' AND meta_value = %s AND post_id != %d LIMIT 1", 
                        $new_value, 
                        $post_id 
                    ) );

                    // Neutralize the duplicate!
                    if ( $existing_post ) {
                        $new_value = $new_value . '-DUP-' . wp_rand( 1000, 9999 );
                        
                        // Fire a warning transient to alert the admin on the next screen load
                        set_transient( 'ttdvr_duplicate_id_warning', '<strong>Security Alert:</strong> The Document ID you entered already existed! To protect system integrity, it was automatically changed to: ' . $new_value, 45 );
                    }
                }
            } 
            // --- END NEW SHIELD ---
            
            // Standard sanitation for all other fields
            elseif ( 'ttdvr_email' === $input_name ) {
                $new_value = sanitize_email( $posted_value );
            } elseif ( 'ttdvr_document_pdf_url' === $input_name ) {
                $new_value = esc_url_raw( $posted_value );
            } elseif ( 'ttdvr_address' === $input_name || 'ttdvr_course_details_remarks' === $input_name ) {
                $new_value = sanitize_textarea_field( $posted_value );
            } elseif ( 'ttdvr_performance' === $input_name ) {
                $new_value = absint( $posted_value );
                if ( $new_value > 100 ) $new_value = 100;
            } else {
                $new_value = sanitize_text_field( $posted_value );
            }

            update_post_meta( $post_id, $meta_key, $new_value );
        }

        // 6. Save the Revoked checkbox (unchecked = '0').
        update_post_meta( $post_id, '_ttdvr_is_revoked', isset( $_POST['ttdvr_is_revoked'] ) ? '1' : '0' );

        // 7. Save all per-type custom field values.
        if ( class_exists( 'TTDVR_Fields' ) ) {
            $cf_prefix    = TTDVR_Fields::META_PREFIX;
            $all_cf_defs  = TTDVR_Fields::get_all_field_definitions();

            foreach ( $all_cf_defs as $cf_doc_type => $cf_fields ) {
                foreach ( $cf_fields as $cf ) {
                    $input_name = 'ttdvr_cf__' . $cf['key'];
                    $meta_key   = $cf_prefix . $cf['key'];

                    // Skip if the field wasn't present in the form (protects against partial submissions).
                    if ( ! isset( $_POST[ $input_name ] ) ) {
                        continue;
                    }

                    $raw_value = wp_unslash( $_POST[ $input_name ] );

                    switch ( $cf['type'] ) {
                        case 'textarea':
                            $clean_value = sanitize_textarea_field( $raw_value );
                            break;
                        case 'number':
                            $clean_value = is_numeric( $raw_value ) ? $raw_value + 0 : '';
                            break;
                        case 'date':
                            $clean_value = sanitize_text_field( $raw_value );
                            break;
                        case 'select':
                            $clean_value = in_array( $raw_value, $cf['options'], true ) ? $raw_value : '';
                            break;
                        case 'text':
                        default:
                            $clean_value = sanitize_text_field( $raw_value );
                            break;
                    }

                    update_post_meta( $post_id, $meta_key, $clean_value );
                }
            }
        }
    }
}
