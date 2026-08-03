<?php
/**
 * Provide a dashboard view for the Bulk Add Documents tool.
 *
 * This file is used to markup the admin-facing aspects of the plugin's bulk upload feature.
 */

// SECURITY: Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Options for Document Type dropdown (translated strings escaped).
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

// Get existing categories to populate the dropdown.
$categories = get_terms( array(
	'taxonomy'   => 'ttdvr_doc_category',
	'hide_empty' => false,
) );
?>

<div class="wrap ttdvr-admin-wrap">
	<div class="ttdvr-dashboard-header">
		<h1><?php esc_html_e( 'Bulk Add Documents', '24tt-document-verifier' ); ?></h1>
		<p class="about-text"><?php esc_html_e( 'Use this tool to quickly add multiple documents to your database at once. Fill in the rows below, and add or remove rows as needed.', '24tt-document-verifier' ); ?></p>
	</div>

	<?php
	// Display feedback messages from form submission.
	$message = get_transient( 'ttdvr_bulk_upload_message' );
	$type    = get_transient( 'ttdvr_bulk_upload_message_type' );

	if ( $message ) {
		// Added the 'ttdvr-notice' class to bypass the enforcer script!
		echo '<div class="notice ttdvr-notice notice-' . esc_attr( $type ) . ' is-dismissible" style="margin-left:0; margin-bottom: 20px;"><p><strong>' . esc_html( $message ) . '</strong></p></div>';
		delete_transient( 'ttdvr_bulk_upload_message' );
		delete_transient( 'ttdvr_bulk_upload_message_type' );
	}
	?>

	<div class="ttdvr-card" style="padding: 0; overflow: hidden;">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ttdvr_bulk_add_documents">
			<?php wp_nonce_field( 'ttdvr_bulk_add_documents_nonce', 'ttdvr_bulk_add_documents_nonce_field' ); ?>

			<table class="wp-list-table widefat fixed striped" id="bulk-documents-table" style="border: 0; border-bottom: 1px solid #ccd0d4;">
				<thead>
					<tr>
						<th style="width: 13%;"><?php esc_html_e( 'Doc Title', '24tt-document-verifier' ); ?> <span class="description" style="color:#d63638;">*</span></th>
						<th style="width: 13%;"><?php esc_html_e( 'Doc ID', '24tt-document-verifier' ); ?> <span class="description" style="color:#d63638;">*</span></th>
						<th style="width: 12%;"><?php esc_html_e( 'Recipient', '24tt-document-verifier' ); ?></th>
						<th style="width: 13%;"><?php esc_html_e( 'Doc Type', '24tt-document-verifier' ); ?></th>
						<th style="width: 12%;"><?php esc_html_e( 'Course/Subject', '24tt-document-verifier' ); ?></th>
						<th style="width: 10%;"><?php esc_html_e( 'Issued', '24tt-document-verifier' ); ?></th>
						<th style="width: 10%;"><?php esc_html_e( 'Valid Until', '24tt-document-verifier' ); ?></th>
						<th style="width: 10%;"><?php esc_html_e( 'Category', '24tt-document-verifier' ); ?></th>
						<th style="width: 7%;"></th> 
                    </tr>
				</thead>
				<tbody id="documents-table-body">
					<?php for ( $i = 0; $i < 3; $i++ ) : // Start with 3 empty rows by default ?>
						<tr data-row-id="<?php echo esc_attr( $i ); ?>">
							<td>
								<input type="text" name="documents[<?php echo esc_attr( $i ); ?>][title]" placeholder="<?php esc_attr_e( 'Document Title', '24tt-document-verifier' ); ?>" class="widefat" required>
							</td>
							<td>
								<input type="text" name="documents[<?php echo esc_attr( $i ); ?>][verification_id]" placeholder="<?php esc_attr_e( 'Document ID', '24tt-document-verifier' ); ?>" class="widefat" required>
							</td>
							<td>
								<input type="text" name="documents[<?php echo esc_attr( $i ); ?>][recipient_name]" placeholder="<?php esc_attr_e( 'Recipient Name', '24tt-document-verifier' ); ?>" class="widefat">
							</td>
							<td>
								<select name="documents[<?php echo esc_attr( $i ); ?>][document_type]" class="widefat ttdvr-document-type-select">
									<?php foreach ( $document_type_options as $value => $label ) : ?>
										<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
								<input type="text" name="documents[<?php echo esc_attr( $i ); ?>][document_type_other]" placeholder="<?php esc_attr_e( 'Specify Other', '24tt-document-verifier' ); ?>" class="widefat ttdvr-document-type-other-input" style="margin-top: 5px; display: none;">
							</td>
							<td>
								<input type="text" name="documents[<?php echo esc_attr( $i ); ?>][course_subject]" placeholder="<?php esc_attr_e( 'Course / Subject', '24tt-document-verifier' ); ?>" class="widefat">
							</td>
							<td>
								<input type="date" name="documents[<?php echo esc_attr( $i ); ?>][issued_date]" class="widefat">
							</td>
							<td>
								<input type="date" name="documents[<?php echo esc_attr( $i ); ?>][effective_until_date]" class="widefat">
							</td>
							<td>
								<select name="documents[<?php echo esc_attr( $i ); ?>][category_id]" class="widefat">
									<option value=""><?php esc_html_e( 'Category', '24tt-document-verifier' ); ?></option>
									<?php if ( $categories && ! is_wp_error( $categories ) ) : ?>
										<?php foreach ( $categories as $category ) : ?>
											<option value="<?php echo esc_attr( $category->term_id ); ?>"><?php echo esc_html( $category->name ); ?></option>
										<?php endforeach; ?>
									<?php endif; ?>
								</select>
							</td>
							<td style="text-align: center; vertical-align: middle;">
								<button type="button" class="button button-small button-link-delete ttdvr-remove-row" style="color: #d63638;"><?php esc_html_e( 'Remove', '24tt-document-verifier' ); ?></button>
							</td>
						</tr>
					<?php endfor; ?>
				</tbody>
			</table>

			<div style="padding: 20px; background: #f6f7f7; display: flex; justify-content: space-between; align-items: center;">
				<button type="button" id="ttdvr-add-row" class="button button-secondary">
					<span class="dashicons dashicons-plus-alt2" style="margin-top: 3px;"></span> <?php esc_html_e( 'Add Another Row', '24tt-document-verifier' ); ?>
				</button>
				<input type="submit" name="submit_bulk_documents" id="submit" class="button button-primary button-large" value="<?php esc_attr_e( 'Save All Documents', '24tt-document-verifier' ); ?>">
			</div>
		</form>
	</div>
</div>