<?php
/**
 * Handles the frontend shortcodes and public verification logic.
 */

// SECURITY: Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class TTDVR_Shortcodes {

    public function register_shortcodes() {
        add_shortcode( 'ttdvr_verify_document', array( $this, 'render_verification_form' ) );
    }

    public function render_verification_form( $atts ) {
        $atts = shortcode_atts( array(
            'category' => '',
        ), $atts, 'ttdvr_verify_document' );

        // Retrieve dynamic settings
        $custom_label    = get_option( 'ttdvr_search_label', 'Document ID / Reference Number / Certificate ID' );
        $bg_color        = get_option( 'ttdvr_bg_color', '#f4f6f9' );
        $btn_color       = get_option( 'ttdvr_btn_color', '#0e7490' );
        $btn_hover_color = get_option( 'ttdvr_btn_hover_color', '#155e75' );

        // Inject CSS custom properties for dynamic branding
        $custom_css = sprintf(
            ':root { --ttdvr-bg-color: %s; --ttdvr-btn-color: %s; --ttdvr-btn-hover-color: %s; }',
            esc_attr( $bg_color ),
            esc_attr( $btn_color ),
            esc_attr( $btn_hover_color )
        );
        wp_add_inline_style( 'ttdvr-document-verifier-frontend', $custom_css );

        ob_start();
        ?>
        <div class="ttdvr-page">
            <div class="ttdvr-wrap">

                <div class="ttdvr-card">
                    <!-- Header -->
                    <div class="ttdvr-card-head">
                        <div class="ttdvr-head-icon">
                            <svg fill="none" stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12l2 2 4-4"/><path d="M12 3l7 3v5c0 4.97-3.5 8.5-7 10-3.5-1.5-7-5.03-7-10V6l7-3z"/></svg>
                        </div>
                        <h2 class="ttdvr-card-title"><?php esc_html_e( 'Verify Document', '24tt-document-verifier' ); ?></h2>
                        <p class="ttdvr-card-subtitle"><?php esc_html_e( "Enter the document's unique ID to confirm its authenticity.", '24tt-document-verifier' ); ?></p>
                    </div>

                    <!-- Search form + results -->
                    <div class="ttdvr-card-body">
                        <form id="ttdvr-document-verification-form" class="ttdvr-verify-form" method="post" action="" autocomplete="off">
                            <?php wp_nonce_field( 'ttdvr_verify_document_nonce', 'ttdvr_verify_document_nonce_field' ); ?>
                            <input type="hidden" name="ttdvr_shortcode_category" value="<?php echo esc_attr( $atts['category'] ); ?>">

                            <label for="ttdvr_verification_id_input" class="ttdvr-field-label"><?php echo esc_html( $custom_label ); ?></label>
                            <div class="ttdvr-search-row">
                                <input type="text" id="ttdvr_verification_id_input" name="ttdvr_verification_id" class="ttdvr-search-input" required
                                       placeholder="<?php esc_attr_e( 'e.g. 24TT-2024-00123', '24tt-document-verifier' ); ?>"
                                       value="<?php echo isset( $_POST['ttdvr_verification_id'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['ttdvr_verification_id'] ) ) ) : ''; ?>">
                                <button type="submit" name="ttdvr_verify_submit" class="ttdvr-btn ttdvr-btn-primary">
                                    <?php esc_html_e( 'Verify', '24tt-document-verifier' ); ?>
                                    <svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                                </button>
                            </div>
                        </form>

                        <?php if ( isset( $_POST['ttdvr_verify_submit'] ) ) : ?>
                            <div class="ttdvr-result">
                                <?php $this->handle_verification_submission(); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="ttdvr-trust">
                    <svg fill="none" stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 018 0v3"/></svg>
                    <?php esc_html_e( "Secured verification portal · TechOrbito's Doc Validator", '24tt-document-verifier' ); ?>
                </div>

            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    private function handle_verification_submission() {
        // Security check
        if ( ! isset( $_POST['ttdvr_verify_document_nonce_field'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ttdvr_verify_document_nonce_field'] ) ), 'ttdvr_verify_document_nonce' ) ) {
            $this->render_error_state( 'security' );
            return;
        }

        $search_id = sanitize_text_field( wp_unslash( $_POST['ttdvr_verification_id'] ) );
        $shortcode_cat = isset( $_POST['ttdvr_shortcode_category'] ) ? sanitize_text_field( wp_unslash( $_POST['ttdvr_shortcode_category'] ) ) : '';
        $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';

        if ( empty( $search_id ) ) {
            $this->render_error_state( 'empty' );
            return;
        }

        // Query for document
        $args = array(
            'post_type'      => 'ttdvr_document',
            'posts_per_page' => 1,
            'meta_query'     => array(
                array(
                    'key'     => '_ttdvr_verification_id',
                    'value'   => $search_id,
                    'compare' => '=',
                ),
            ),
        );

        if ( ! empty( $shortcode_cat ) ) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'ttdvr_doc_category',
                    'field'    => 'slug',
                    'terms'    => $shortcode_cat,
                ),
            );
        }

        $documents = new WP_Query( $args );

        if ( $documents->have_posts() ) {
            $documents->the_post();
            $post_id = get_the_ID();

            // Check public access
            $public_cats = get_option( 'ttdvr_public_categories', array() );
            $doc_terms   = wp_get_post_terms( $post_id, 'ttdvr_doc_category', array( 'fields' => 'ids' ) );

            $is_public = true;
            if ( ! empty( $doc_terms ) && ! is_wp_error( $doc_terms ) ) {
                $intersect = array_intersect( $doc_terms, $public_cats );
                if ( empty( $intersect ) ) {
                    $is_public = false;
                }
            }

            if ( ! $is_public ) {
                do_action( 'ttdvr_after_verification_attempt', $search_id, 'invalid', $ip );
                wp_reset_postdata();
                $this->render_error_state( 'restricted', $search_id );
                return;
            }

            // Get all document data
            $data = $this->get_document_data( $post_id );

            // Determine status: revoked > expired > valid.
            $status_class = 'valid';

            if ( ! empty( $data['is_revoked'] ) && '1' === $data['is_revoked'] ) {
                $status_class = 'revoked';
            } else {
                $expiry_timestamp = ! empty( $data['effective_until_date'] ) ? strtotime( $data['effective_until_date'] ) : false;

                if ( $expiry_timestamp && $expiry_timestamp < current_time( 'timestamp' ) ) {
                    $status_class = 'expired';
                }
            }

            do_action( 'ttdvr_after_verification_attempt', $search_id, 'valid', $ip );

            $this->render_success_state( $data, $status_class );

            wp_reset_postdata();
        } else {
            do_action( 'ttdvr_after_verification_attempt', $search_id, 'invalid', $ip );
            $this->render_error_state( 'not_found', $search_id );
        }
    }

    private function get_document_data( $post_id ) {
        $document_type_other   = get_post_meta( $post_id, '_ttdvr_document_type_other', true );
        $document_type         = get_post_meta( $post_id, '_ttdvr_document_type', true );
        $resolved_doc_type     = ( 'Other' === $document_type && ! empty( $document_type_other ) ) ? $document_type_other : $document_type;

        // Per-type custom field values (admin-defined in Settings).
        $custom_fields = array();
        if ( class_exists( 'TTDVR_Fields' ) ) {
            foreach ( TTDVR_Fields::get_fields_for_type( $document_type ) as $cf ) {
                $value = get_post_meta( $post_id, TTDVR_Fields::META_PREFIX . $cf['key'], true );

                // Format dates nicely; textarea keeps line breaks on render.
                if ( '' !== $value && 'date' === $cf['type'] ) {
                    $ts = strtotime( $value );
                    if ( $ts ) {
                        $value = date_i18n( get_option( 'date_format' ), $ts );
                    }
                }

                if ( '' !== $value && null !== $value ) {
                    $custom_fields[] = array(
                        'label' => $cf['label'],
                        'value' => $value,
                        'type'  => $cf['type'],
                    );
                }
            }
        }

        return array(
            'is_revoked'           => get_post_meta( $post_id, '_ttdvr_is_revoked', true ),
            'custom_fields'        => $custom_fields,
            'verification_id'      => get_post_meta( $post_id, '_ttdvr_verification_id', true ),
            'recipient_name'       => get_post_meta( $post_id, '_ttdvr_recipient_name', true ),
            'phone'                => get_post_meta( $post_id, '_ttdvr_phone', true ),
            'email'                => get_post_meta( $post_id, '_ttdvr_email', true ),
            'date_of_birth'        => get_post_meta( $post_id, '_ttdvr_date_of_birth', true ),
            'address'              => get_post_meta( $post_id, '_ttdvr_address', true ),
            'document_type'        => ( 'Other' === $document_type && ! empty( $document_type_other ) ) ? $document_type_other : $document_type,
            'awarding_body'        => get_post_meta( $post_id, '_ttdvr_awarding_body', true ),
            'course_subject'       => get_post_meta( $post_id, '_ttdvr_course_subject', true ),
            'grade'                => get_post_meta( $post_id, '_ttdvr_grade', true ),
            'performance'          => get_post_meta( $post_id, '_ttdvr_performance', true ),
            'issued_date'          => get_post_meta( $post_id, '_ttdvr_issued_date', true ),
            'effective_until_date' => get_post_meta( $post_id, '_ttdvr_effective_until_date', true ),
            'document_pdf_url'     => get_post_meta( $post_id, '_ttdvr_document_pdf_url', true ),
            'remarks'              => get_post_meta( $post_id, '_ttdvr_course_details_remarks', true ),
            'categories'           => get_the_terms( $post_id, 'ttdvr_doc_category' ),
        );
    }

    /**
     * Render a single detail row if the value is non-empty.
     */
    private function render_detail_row( $label, $value, $mono = false ) {
        if ( empty( $value ) ) {
            return;
        }
        ?>
        <div class="ttdvr-detail-row">
            <dt><?php echo esc_html( $label ); ?></dt>
            <dd<?php echo $mono ? ' class="ttdvr-mono"' : ''; ?>><?php echo esc_html( $value ); ?></dd>
        </div>
        <?php
    }

    private function render_success_state( $data, $status_class ) {
        $show_pdf = get_option( 'ttdvr_show_pdf_link', 'yes' );

        $banner = array(
            'valid'   => array(
                'title' => __( 'Document Verified', '24tt-document-verifier' ),
                'sub'   => __( 'This document is authentic and currently valid.', '24tt-document-verifier' ),
                'badge' => __( 'Valid', '24tt-document-verifier' ),
                'icon'  => '<svg fill="none" stroke-width="2.4" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>',
            ),
            'expired' => array(
                'title' => __( 'Document Expired', '24tt-document-verifier' ),
                'sub'   => __( 'This document is authentic but its validity period has ended.', '24tt-document-verifier' ),
                'badge' => __( 'Expired', '24tt-document-verifier' ),
                'icon'  => '<svg fill="none" stroke-width="2.2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>',
            ),
            'revoked' => array(
                'title' => __( 'Document Revoked', '24tt-document-verifier' ),
                'sub'   => __( 'This document has been revoked by the issuing authority.', '24tt-document-verifier' ),
                'badge' => __( 'Revoked', '24tt-document-verifier' ),
                'icon'  => '<svg fill="none" stroke-width="2.4" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6L6 18M6 6l12 12"/></svg>',
            ),
        );
        $b = $banner[ $status_class ];

        $categories = ( $data['categories'] && ! is_wp_error( $data['categories'] ) ) ? $data['categories'] : array();
        ?>
        <!-- Status banner -->
        <div class="ttdvr-status-banner ttdvr-banner--<?php echo esc_attr( $status_class ); ?>">
            <div class="ttdvr-status-icon"><?php echo $b['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG ?></div>
            <div class="ttdvr-status-text">
                <h3><?php echo esc_html( $b['title'] ); ?></h3>
                <p><?php echo esc_html( $b['sub'] ); ?></p>
            </div>
        </div>

        <!-- Result body -->
        <div class="ttdvr-result-body">

            <!-- ID strip -->
            <div class="ttdvr-id-strip">
                <div>
                    <div class="ttdvr-label"><?php esc_html_e( 'Document ID', '24tt-document-verifier' ); ?></div>
                    <div class="ttdvr-value"><?php echo esc_html( $data['verification_id'] ); ?></div>
                </div>
                <span class="ttdvr-badge ttdvr-badge--<?php echo esc_attr( $status_class ); ?>"><span class="ttdvr-badge-dot"></span><?php echo esc_html( $b['badge'] ); ?></span>
            </div>

            <!-- Details list -->
            <dl class="ttdvr-details">
                <?php
                $this->render_detail_row( __( 'Recipient Name', '24tt-document-verifier' ), $data['recipient_name'] );
                $this->render_detail_row( __( 'Document Type', '24tt-document-verifier' ), $data['document_type'] );
                $this->render_detail_row( __( 'Awarding Body / Issuing Authority', '24tt-document-verifier' ), $data['awarding_body'] );
                $this->render_detail_row( __( 'Course / Subject', '24tt-document-verifier' ), $data['course_subject'] );
                $this->render_detail_row( __( 'Grade', '24tt-document-verifier' ), $data['grade'] );

                // Per-type custom fields (defined in Settings > Custom Fields per Document Type).
                if ( ! empty( $data['custom_fields'] ) ) {
                    foreach ( $data['custom_fields'] as $cf ) {
                        // Textarea values preserve line breaks; everything else is escaped plain text.
                        if ( 'textarea' === $cf['type'] ) {
                            $cf_value_html = nl2br( esc_html( $cf['value'] ) );
                            ?>
                            <div class="ttdvr-detail-row">
                                <dt><?php echo esc_html( $cf['label'] ); ?></dt>
                                <dd><?php echo wp_kses_post( $cf_value_html ); ?></dd>
                            </div>
                            <?php
                        } else {
                            $this->render_detail_row( $cf['label'], $cf['value'] );
                        }
                    }
                }

                // Contact info (saved in the admin "Contact Info" row).
                if ( ! empty( $data['email'] ) ) {
                    ?>
                    <div class="ttdvr-detail-row">
                        <dt><?php esc_html_e( 'Email', '24tt-document-verifier' ); ?></dt>
                        <dd><a class="ttdvr-contact-link" href="mailto:<?php echo esc_attr( $data['email'] ); ?>"><?php echo esc_html( $data['email'] ); ?></a></dd>
                    </div>
                    <?php
                }

                if ( ! empty( $data['phone'] ) ) {
                    ?>
                    <div class="ttdvr-detail-row">
                        <dt><?php esc_html_e( 'Phone', '24tt-document-verifier' ); ?></dt>
                        <dd><a class="ttdvr-contact-link" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $data['phone'] ) ); ?>"><?php echo esc_html( $data['phone'] ); ?></a></dd>
                    </div>
                    <?php
                }

                if ( ! empty( $data['date_of_birth'] ) ) {
                    $dob_timestamp = strtotime( $data['date_of_birth'] );
                    $dob_display   = $dob_timestamp ? date_i18n( get_option( 'date_format' ), $dob_timestamp ) : $data['date_of_birth'];
                    $this->render_detail_row( __( 'Date of Birth', '24tt-document-verifier' ), $dob_display );
                }

                $this->render_detail_row( __( 'Address', '24tt-document-verifier' ), $data['address'] );

                if ( ! empty( $data['performance'] ) ) {
                    $performance = is_numeric( $data['performance'] ) ? $data['performance'] . '%' : $data['performance'];
                    $this->render_detail_row( __( 'Performance', '24tt-document-verifier' ), $performance );
                }

                if ( ! empty( $data['issued_date'] ) ) {
                    $this->render_detail_row( __( 'Issued Date', '24tt-document-verifier' ), date_i18n( get_option( 'date_format' ), strtotime( $data['issued_date'] ) ) );
                }

                if ( ! empty( $data['effective_until_date'] ) && 'revoked' !== $status_class ) {
                    $this->render_detail_row( __( 'Valid Until', '24tt-document-verifier' ), date_i18n( get_option( 'date_format' ), strtotime( $data['effective_until_date'] ) ) );
                }
                ?>

                <?php if ( ! empty( $categories ) ) : ?>
                    <div class="ttdvr-detail-row">
                        <dt><?php esc_html_e( 'Categories', '24tt-document-verifier' ); ?></dt>
                        <dd>
                            <div class="ttdvr-cat-chips">
                                <?php foreach ( $categories as $category ) : ?>
                                    <span class="ttdvr-chip"><?php echo esc_html( $category->name ); ?></span>
                                <?php endforeach; ?>
                            </div>
                        </dd>
                    </div>
                <?php endif; ?>
            </dl>

            <!-- Remarks -->
            <?php if ( ! empty( $data['remarks'] ) ) : ?>
                <div class="ttdvr-remarks">
                    <h4><?php esc_html_e( 'Additional Details & Remarks', '24tt-document-verifier' ); ?></h4>
                    <?php echo wp_kses_post( wpautop( $data['remarks'] ) ); ?>
                </div>
            <?php endif; ?>

            <!-- PDF download -->
            <?php if ( ! empty( $data['document_pdf_url'] ) && 'yes' === $show_pdf ) : ?>
                <div class="ttdvr-result-actions">
                    <a href="<?php echo esc_url( $data['document_pdf_url'] ); ?>" target="_blank" rel="noopener noreferrer" class="ttdvr-btn ttdvr-btn-file">
                        <svg fill="none" stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m0 0l-4-4m4 4l4-4"/><path d="M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
                        <?php esc_html_e( 'View / Download Original File', '24tt-document-verifier' ); ?>
                    </a>
                </div>
            <?php endif; ?>

        </div>
        <?php
    }

    private function render_error_state( $error_type, $search_id = '' ) {
        $error_messages = array(
            'security'   => __( 'Security check failed. Please try again.', '24tt-document-verifier' ),
            'empty'      => __( 'Please enter a verification ID.', '24tt-document-verifier' ),
            'not_found'  => __( 'No record matches the ID you entered.', '24tt-document-verifier' ),
            'restricted' => __( 'This document category is restricted and not available for public verification.', '24tt-document-verifier' ),
        );

        $error_titles = array(
            'security'   => __( 'Verification Failed', '24tt-document-verifier' ),
            'empty'      => __( 'Verification Failed', '24tt-document-verifier' ),
            'not_found'  => __( 'Document Not Found', '24tt-document-verifier' ),
            'restricted' => __( 'Access Restricted', '24tt-document-verifier' ),
        );

        $title   = isset( $error_titles[ $error_type ] ) ? $error_titles[ $error_type ] : $error_titles['not_found'];
        $message = isset( $error_messages[ $error_type ] ) ? $error_messages[ $error_type ] : $error_messages['not_found'];
        ?>
        <!-- Status banner -->
        <div class="ttdvr-status-banner ttdvr-banner--invalid">
            <div class="ttdvr-status-icon">
                <svg fill="none" stroke-width="2.4" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </div>
            <div class="ttdvr-status-text">
                <h3><?php echo esc_html( $title ); ?></h3>
                <p><?php echo esc_html( $message ); ?></p>
            </div>
        </div>

        <!-- Error body -->
        <div class="ttdvr-result-body">
            <div class="ttdvr-invalid-body">
                <span class="ttdvr-badge ttdvr-badge--invalid"><span class="ttdvr-badge-dot"></span><?php esc_html_e( 'Invalid', '24tt-document-verifier' ); ?></span>
                <p>
                    <?php
                    if ( 'not_found' === $error_type && ! empty( $search_id ) ) {
                        echo wp_kses(
                            sprintf(
                                /* translators: %s: the document ID the user searched for */
                                __( "We couldn't find any document with ID %s. Please double-check the ID and try again, or contact the issuing institution if the problem persists.", '24tt-document-verifier' ),
                                '<strong>' . esc_html( $search_id ) . '</strong>'
                            ),
                            array( 'strong' => array() )
                        );
                    } else {
                        echo esc_html( $message );
                    }
                    ?>
                </p>
            </div>
        </div>
        <?php
    }
}
