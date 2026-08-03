<?php
/**
 * Shared helpers: document type list + per-type custom field definitions.
 *
 * Custom field definitions are stored in the `ttdvr_custom_fields` option as:
 *   array(
 *     'Contract/Agreement' => array(
 *        array( 'key' => 'parties_involved', 'label' => 'Parties Involved', 'type' => 'text', 'options' => array() ),
 *        ...
 *     ),
 *     ...
 *   )
 *
 * Values are stored per-document as post meta with the key prefix `_ttdvr_cf_`,
 * e.g. `_ttdvr_cf_parties_involved`.
 */

// SECURITY: Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class TTDVR_Fields {

    /** Meta key prefix used when saving custom field values to a document. */
    const META_PREFIX = '_ttdvr_cf_';

    /** Option name holding all field definitions. */
    const OPTION_NAME = 'ttdvr_custom_fields';

    /**
     * Get the full list of document types (value => label).
     * Must stay in sync with the <select> in the meta box + bulk upload.
     *
     * @return array
     */
    public static function get_document_types() {
        return array(
            'Letter'                      => __( 'Letter', '24tt-document-verifier' ),
            'Certificate of Merit'        => __( 'Certificate of Merit', '24tt-document-verifier' ),
            'Certificate of Completion'   => __( 'Certificate of Completion', '24tt-document-verifier' ),
            'Memorandum of Understanding' => __( 'Memorandum of Understanding', '24tt-document-verifier' ),
            'Proposal'                    => __( 'Proposal', '24tt-document-verifier' ),
            'Invoice'                     => __( 'Invoice', '24tt-document-verifier' ),
            'Receipt'                     => __( 'Receipt', '24tt-document-verifier' ),
            'Quotation'                   => __( 'Quotation', '24tt-document-verifier' ),
            'Contract/Agreement'          => __( 'Contract/Agreement', '24tt-document-verifier' ),
            'Company Resolution'          => __( 'Company Resolution', '24tt-document-verifier' ),
            'Offer'                       => __( 'Offer', '24tt-document-verifier' ),
            'Business Letter'             => __( 'Business Letter', '24tt-document-verifier' ),
            'Other'                       => __( 'Other (specify below)', '24tt-document-verifier' ),
        );
    }

    /**
     * Get all custom field definitions (raw option value, normalized).
     *
     * @return array
     */
    public static function get_all_field_definitions() {
        $defs = get_option( self::OPTION_NAME, array() );
        return is_array( $defs ) ? $defs : array();
    }

    /**
     * Get field definitions for one document type.
     *
     * @param string $document_type The raw document type meta value (e.g. 'Invoice').
     * @return array Array of field definition arrays.
     */
    public static function get_fields_for_type( $document_type ) {
        if ( empty( $document_type ) ) {
            return array();
        }
        $all = self::get_all_field_definitions();
        return isset( $all[ $document_type ] ) && is_array( $all[ $document_type ] ) ? $all[ $document_type ] : array();
    }

    /**
     * Turn an arbitrary label into a safe meta-key slug.
     *
     * @param string $label
     * @return string
     */
    public static function sanitize_key( $label ) {
        $key = sanitize_key( $label ); // lowercase a-z, 0-9, dashes, underscores
        $key = str_replace( '-', '_', $key );
        // Ensure it isn't empty / purely numeric — fall back to a hash.
        if ( '' === $key || is_numeric( $key ) ) {
            $key = 'field_' . substr( md5( $label ), 0, 8 );
        }
        return $key;
    }

    /**
     * Get the full post meta key for a custom field key.
     *
     * @param string $field_key
     * @return string
     */
    public static function meta_key( $field_key ) {
        return self::META_PREFIX . $field_key;
    }

    /**
     * Sanitize a raw definitions array (from POST) into a clean structure.
     *
     * @param array $raw
     * @return array
     */
    public static function sanitize_definitions( $raw ) {
        $clean = array();
        if ( ! is_array( $raw ) ) {
            return $clean;
        }

        $valid_types = array( 'text', 'number', 'date', 'textarea', 'select' );

        foreach ( $raw as $doc_type => $fields ) {
            $doc_type = sanitize_text_field( $doc_type );
            if ( '' === $doc_type || ! is_array( $fields ) ) {
                continue;
            }

            $seen_keys = array();
            foreach ( $fields as $field ) {
                if ( empty( $field['label'] ) ) {
                    continue;
                }
                $label   = sanitize_text_field( $field['label'] );
                $key     = isset( $field['key'] ) && '' !== $field['key'] ? self::sanitize_key( $field['key'] ) : self::sanitize_key( $label );
                $type    = isset( $field['type'] ) && in_array( $field['type'], $valid_types, true ) ? $field['type'] : 'text';
                $options = array();

                if ( 'select' === $type && ! empty( $field['options'] ) ) {
                    // Options come in as a comma-separated string.
                    $raw_options = is_array( $field['options'] ) ? $field['options'] : explode( ',', $field['options'] );
                    foreach ( $raw_options as $opt ) {
                        $opt = sanitize_text_field( trim( $opt ) );
                        if ( '' !== $opt ) {
                            $options[] = $opt;
                        }
                    }
                }

                // Avoid duplicate keys within the same type — suffix if needed.
                $base_key = $key;
                $i        = 2;
                while ( isset( $seen_keys[ $key ] ) ) {
                    $key = $base_key . '_' . $i;
                    $i++;
                }
                $seen_keys[ $key ] = true;

                $clean[ $doc_type ][] = array(
                    'key'     => $key,
                    'label'   => $label,
                    'type'    => $type,
                    'options' => $options,
                );
            }

            // Drop types that ended up with zero valid fields.
            if ( empty( $clean[ $doc_type ] ) ) {
                unset( $clean[ $doc_type ] );
            }
        }

        return $clean;
    }
}
