<?php
/**
 * Provide a dashboard view for the plugin
 */

// SECURITY: Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="wrap ttdvr-admin-wrap">
	<div class="ttdvr-dashboard-header">
		<h1><?php esc_html_e( "TechOrbito's Doc Validator Dashboard", '24tt-document-verifier' ); ?></h1>
		<p class="about-text"><?php esc_html_e( 'Welcome! Here you can manage your verifiable documents, configure your settings, and access important plugin information.', '24tt-document-verifier' ); ?></p>
	</div>

	<div class="ttdvr-dashboard-layout">

		<div class="ttdvr-dashboard-main">

			<div class="ttdvr-card">
				<h2><?php esc_html_e( 'Frontend Verification Shortcode', '24tt-document-verifier' ); ?></h2>
				<p><?php esc_html_e( 'Use the following shortcode on any page or post to display the document verification form:', '24tt-document-verifier' ); ?></p>
				<div class="ttdvr-shortcode-box">
					<input type="text" onfocus="this.select();" readonly value="[ttdvr_verify_document]" class="large-text code ttdvr-shortcode-input">
					<button type="button" class="button button-primary ttdvr-copy-shortcode" data-shortcode="[ttdvr_verify_document]">
						<span class="dashicons dashicons-clipboard"></span> <?php esc_html_e( 'Copy Shortcode', '24tt-document-verifier' ); ?>
					</button>
				</div>
				<p class="description"><?php esc_html_e( 'Paste this shortcode into the content area of any page or post where you want the verification form to appear.', '24tt-document-verifier' ); ?></p>
			</div>

			<div class="ttdvr-card">
				<h2><?php esc_html_e( 'Quick Start Guide', '24tt-document-verifier' ); ?></h2>
				<ol class="ttdvr-quick-start-list">
					<li>
						<strong><?php esc_html_e( 'Step 1: Set up Categories', '24tt-document-verifier' ); ?></strong><br>
						<?php echo wp_kses_post( sprintf( __( 'Go to <a href="%s">Categories</a> to add types for your documents (e.g., Certificate, Letter, Receipt).', '24tt-document-verifier' ), admin_url( 'edit-tags.php?taxonomy=ttdvr_doc_category&post_type=ttdvr_document' ) ) ); ?>
					</li>
					<li>
						<strong><?php esc_html_e( 'Step 2: Add Documents', '24tt-document-verifier' ); ?></strong><br>
						<?php echo wp_kses_post( sprintf( __( 'Navigate to <a href="%s">Add New Document</a> to enter records individually, or use the Bulk tool.', '24tt-document-verifier' ), admin_url( 'post-new.php?post_type=ttdvr_document' ) ) ); ?>
					</li>
					<li>
						<strong><?php esc_html_e( 'Step 3: Configure Security', '24tt-document-verifier' ); ?></strong><br>
						<?php echo wp_kses_post( sprintf( __( 'Visit <a href="%s">Global Settings</a> to choose exactly which categories are publicly verifiable.', '24tt-document-verifier' ), admin_url( 'admin.php?page=ttdvr-settings' ) ) ); ?>
					</li>
				</ol>
			</div>

		</div>

	</div>
</div>
