<?php
/**
 * Enforces the "Kill Switch" (ttdvr_public_categories) at the WordPress layer.
 *
 * Previously the restriction only ran inside the [ttdvr_verify_document]
 * shortcode search. This class makes restricted documents genuinely
 * unreachable: direct permalinks 404, archives/search exclude them, and they
 * are kept out of sitemaps / search-engine indexes.
 */

// SECURITY: Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class TTDVR_Access {

    /**
     * Document IDs currently excluded from listings. Populated per-request by
     * filter_frontend_queries() and reused by the robots-meta method.
     *
     * @var array|null Null = not computed yet, array = computed (possibly empty).
     */
    private $excluded_ids = null;

    /**
     * Whether the current document is publicly viewable.
     *
     * Rule mirrors the shortcode check: if a document has categories and none
     * of them intersect the "publicly verifiable" list, it is restricted.
     *
     * Admins / editors (manage_ttdvr_documents) always bypass.
     *
     * @param int $post_id
     * @return bool
     */
    private function is_publicly_viewable( $post_id ) {
        // Let privileged users preview anything.
        if ( current_user_can( 'manage_ttdvr_documents' ) ) {
            return true;
        }

        $public_cats = get_option( 'ttdvr_public_categories', array() );
        $doc_terms   = wp_get_post_terms( $post_id, 'ttdvr_doc_category', array( 'fields' => 'ids' ) );

        if ( is_wp_error( $doc_terms ) || empty( $doc_terms ) ) {
            return true; // No categories → not restricted.
        }

        $public_cats = array_map( 'intval', (array) $public_cats );
        return ! empty( array_intersect( $doc_terms, $public_cats ) );
    }

    /**
     * 404 a restricted document's permalink (single view).
     *
     * Hooked to template_redirect so it's after the main query.
     */
    public function block_restricted_single() {
        if ( ! is_singular( 'ttdvr_document' ) ) {
            return;
        }

        $post_id = get_queried_object_id();
        if ( ! $post_id ) {
            return;
        }

        if ( ! $this->is_publicly_viewable( $post_id ) ) {
            global $wp_query;
            $wp_query->set_404();
            status_header( 404 );
            nocache_headers();

            // Log the attempt (same hook pattern as the shortcode).
            $doc_id = get_post_meta( $post_id, '_ttdvr_verification_id', true );
            $ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
            do_action( 'ttdvr_after_verification_attempt', $doc_id, 'restricted_direct_access', $ip );

            // Use the theme's 404 template if available, otherwise WordPress default.
            $template = get_404_template();
            if ( $template ) {
                include $template;
            } else {
                get_template_part( '404' );
            }
            exit;
        }
    }

    /**
     * Compute the list of restricted document IDs for the current request.
     * Cached on the instance.
     *
     * @return int[]
     */
    private function get_excluded_ids() {
        if ( null !== $this->excluded_ids ) {
            return $this->excluded_ids;
        }

        if ( current_user_can( 'manage_ttdvr_documents' ) ) {
            $this->excluded_ids = array();
            return $this->excluded_ids;
        }

        $public_cats = get_option( 'ttdvr_public_categories', array() );

        // If nothing is marked public, restricting by "not in any public
        // category" would hide everything; that matches the kill-switch intent,
        // but an empty public list more likely means "not configured", so we
        // treat empty as "everything restricted by category" only when there
        // ARE categories. Simpler & safer: if no public cats saved, nothing is
        // excluded from listings (matches previous shortcode behavior where
        // empty public list defaulted to public).
        if ( empty( $public_cats ) ) {
            $this->excluded_ids = array();
            return $this->excluded_ids;
        }

        $public_cats = array_map( 'intval', (array) $public_cats );

        $this->excluded_ids = get_posts( array(
            'post_type'      => 'ttdvr_document',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'tax_query'      => array(
                array(
                    'taxonomy' => 'ttdvr_doc_category',
                    'field'    => 'term_id',
                    'terms'    => $public_cats,
                    'operator' => 'NOT IN',
                ),
            ),
        ) );

        return $this->excluded_ids;
    }

    /**
     * Exclude restricted documents from frontend queries (archive, search,
     * category listings), but never from singular requests (handled by 404).
     *
     * @param WP_Query $query
     */
    public function filter_frontend_queries( $query ) {
        if ( is_admin() || ! $query->is_main_query() ) {
            return;
        }

        $is_archive = $query->is_post_type_archive( 'ttdvr_document' );
        $is_search  = $query->is_search();
        $is_tax     = $query->is_tax( 'ttdvr_doc_category' );

        if ( ! $is_archive && ! $is_search && ! $is_tax ) {
            return;
        }

        $excluded = $this->get_excluded_ids();
        if ( ! empty( $excluded ) ) {
            $query->set( 'post__not_in', array_merge( (array) $query->get( 'post__not_in' ), $excluded ) );
        }
    }

    /**
     * Keep restricted documents out of WordPress core sitemaps.
     *
     * @param array    $args  WP_Query args for the sitemap.
     * @param string   $post_type
     * @return array
     */
    public function filter_sitemap_query( $args, $post_type ) {
        if ( 'ttdvr_document' !== $post_type ) {
            return $args;
        }

        $excluded = $this->get_excluded_ids();
        if ( ! empty( $excluded ) ) {
            $args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), $excluded );
        }
        return $args;
    }

    /**
     * Tell Yoast SEO to drop the CPT archive when any documents are restricted,
     * and exclude restricted IDs where possible.
     *
     * @param array $args
     * @return array
     */
    public function filter_yoast_sitemap( $args ) {
        if ( current_user_can( 'manage_ttdvr_documents' ) ) {
            return $args;
        }

        $excluded = $this->get_excluded_ids();
        if ( ! empty( $excluded ) ) {
            $args['post__not_in'] = isset( $args['post__not_in'] ) ? array_merge( (array) $args['post__not_in'], $excluded ) : $excluded;
        }
        return $args;
    }

    /**
     * Add noindex to restricted single documents (defense-in-depth alongside
     * the 404 — covers cases where the 404 path is bypassed by a plugin/theme).
     */
    public function add_noindex_to_restricted() {
        if ( ! is_singular( 'ttdvr_document' ) ) {
            return;
        }

        $post_id = get_queried_object_id();
        if ( $post_id && ! $this->is_publicly_viewable( $post_id ) ) {
            echo "<meta name='robots' content='noindex, nofollow' />\n";
        }
    }
}
