/**
 * Admin JavaScript for 24TT Document Verifier
 */
document.addEventListener('DOMContentLoaded', function() {
    
    // 1. BULLETPROOF "Copy Shortcode" button
    var copyButton = document.querySelector('.ttdvr-copy-shortcode');

    if (copyButton) {
        copyButton.addEventListener('click', function(e) {
            e.preventDefault();
            var shortcode = this.getAttribute('data-shortcode');
            var btn = this;
            var originalHtml = btn.innerHTML;

            // Fallback Method (Creates an invisible textarea to force the copy)
            function fallbackCopyTextToClipboard(text) {
                var textArea = document.createElement("textarea");
                textArea.value = text;
                
                // Prevent scrolling to bottom of page in MS Edge.
                textArea.style.top = "0";
                textArea.style.left = "0";
                textArea.style.position = "fixed";

                document.body.appendChild(textArea);
                textArea.focus();
                textArea.select();

                try {
                    var successful = document.execCommand('copy');
                    if (successful) {
                        showCopiedFeedback(btn, originalHtml);
                    }
                } catch (err) {
                    console.error('Fallback: Oops, unable to copy', err);
                    alert("Your browser blocked the copy action. Please copy manually: " + text);
                }

                document.body.removeChild(textArea);
            }

            // Attempt Modern API first, fallback if it fails (e.g. no HTTPS)
            if (navigator && navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(shortcode).then(function() {
                    showCopiedFeedback(btn, originalHtml);
                }).catch(function(err) {
                    fallbackCopyTextToClipboard(shortcode);
                });
            } else {
                fallbackCopyTextToClipboard(shortcode);
            }
        });
    }

    function showCopiedFeedback(btn, originalHtml) {
        btn.innerHTML = '<span class="dashicons dashicons-yes-alt"></span> Copied!';
        btn.style.backgroundColor = '#28a745';
        btn.style.borderColor = '#28a745';
        btn.style.color = '#fff';
        
        setTimeout(function() {
            btn.innerHTML = originalHtml;
            btn.style.backgroundColor = '';
            btn.style.borderColor = '';
            btn.style.color = '';
        }, 2000);
    }

    // 2. Handle Document File Upload (PDF/JPG) using WP Media Library
    var fileFrame;
    var uploadBtn = document.getElementById('ttdvr_upload_pdf_btn');
    var urlInput = document.getElementById('ttdvr_document_pdf_url');

    if (uploadBtn && urlInput) {
        uploadBtn.addEventListener('click', function(e) {
            e.preventDefault();
            if (fileFrame) { fileFrame.open(); return; }
            fileFrame = wp.media({
                title: 'Select or Upload Document (PDF/JPG)',
                button: { text: 'Use this file' },
                library: { type: ['application/pdf', 'image/jpeg', 'image/png'] },
                multiple: false 
            });
            fileFrame.on('select', function() {
                var attachment = fileFrame.state().get('selection').first().toJSON();
                urlInput.value = attachment.url;
            });
            fileFrame.open();
        });
    }

    // 3. Handle Document Type "Other" Toggle
    function setupDocumentTypeToggle(rowElement) {
        var selectElement = rowElement.querySelector('.ttdvr-document-type-select');
        var otherInput = rowElement.querySelector('.ttdvr-document-type-other-input');
        if (selectElement && otherInput) {
            function toggleOther() {
                if (selectElement.value === 'Other') {
                    otherInput.style.display = 'block';
                    otherInput.setAttribute('required', 'required');
                } else {
                    otherInput.style.display = 'none';
                    otherInput.removeAttribute('required');
                    otherInput.value = '';
                }
            }
            toggleOther(); 
            selectElement.addEventListener('change', toggleOther);
        }
    }

    document.querySelectorAll('tr, .form-table tr').forEach(setupDocumentTypeToggle);
    
    var singleDocTypeSelect = document.getElementById('ttdvr_document_type');
    var singleDocTypeOther = document.getElementById('ttdvr_document_type_other');
    if(singleDocTypeSelect && singleDocTypeOther) {
        function toggleSingleOther() {
            if (singleDocTypeSelect.value === 'Other') {
                singleDocTypeOther.style.display = 'block';
                singleDocTypeOther.setAttribute('required', 'required');
            } else {
                singleDocTypeOther.style.display = 'none';
                singleDocTypeOther.removeAttribute('required');
                singleDocTypeOther.value = '';
            }
        }
        toggleSingleOther();
        singleDocTypeSelect.addEventListener('change', toggleSingleOther);
    }

    // 4. Bulk Add "Add Another Row" Logic
    var addRowButton = document.getElementById('ttdvr-add-row');
    var documentsTableBody = document.getElementById('documents-table-body');
    var rowCounter = 3;

    if (addRowButton && documentsTableBody && typeof ttdvrAdminVars !== 'undefined') {
        addRowButton.addEventListener('click', function() {
            var docTypeOptionsHtml = '';
            for (var value in ttdvrAdminVars.documentTypeOptions) {
                if (ttdvrAdminVars.documentTypeOptions.hasOwnProperty(value)) {
                    docTypeOptionsHtml += '<option value="' + value + '">' + ttdvrAdminVars.documentTypeOptions[value] + '</option>';
                }
            }

            var categoryOptionsHtml = '<option value="">' + ttdvrAdminVars.selectCategory + '</option>';
            for (var term_id in ttdvrAdminVars.categories) {
                if (ttdvrAdminVars.categories.hasOwnProperty(term_id)) {
                    categoryOptionsHtml += '<option value="' + term_id + '">' + ttdvrAdminVars.categories[term_id] + '</option>';
                }
            }

            var newRow = document.createElement('tr');
            newRow.setAttribute('data-row-id', rowCounter);
            newRow.innerHTML = `
                <td><input type="text" name="documents[${rowCounter}][title]" placeholder="${ttdvrAdminVars.documentTitle}" class="widefat" required></td>
                <td><input type="text" name="documents[${rowCounter}][verification_id]" placeholder="${ttdvrAdminVars.documentId}" class="widefat" required></td>
                <td><input type="text" name="documents[${rowCounter}][recipient_name]" placeholder="${ttdvrAdminVars.recipientName}" class="widefat"></td>
                <td>
                    <select name="documents[${rowCounter}][document_type]" class="widefat ttdvr-document-type-select">${docTypeOptionsHtml}</select>
                    <input type="text" name="documents[${rowCounter}][document_type_other]" placeholder="${ttdvrAdminVars.specifyOther}" class="widefat ttdvr-document-type-other-input" style="margin-top: 5px; display: none;">
                </td>
                <td><input type="text" name="documents[${rowCounter}][course_subject]" placeholder="${ttdvrAdminVars.courseSubject}" class="widefat"></td>
                <td><input type="date" name="documents[${rowCounter}][issued_date]" class="widefat"></td>
                <td><select name="documents[${rowCounter}][category_id]" class="widefat">${categoryOptionsHtml}</select></td>
                <td style="text-align: center; vertical-align: middle;">
                    <button type="button" class="button button-small button-link-delete ttdvr-remove-row" style="color: #d63638;">${ttdvrAdminVars.remove}</button>
                </td>
            `;
            documentsTableBody.appendChild(newRow);
            setupDocumentTypeToggle(newRow);
            rowCounter++;
        });

        documentsTableBody.addEventListener('click', function(e) {
            if (e.target && e.target.classList.contains('ttdvr-remove-row')) {
                e.target.closest('tr').remove();
            }
        });
    }

    // 4b. Custom Field Builder (Settings page)
    (function initCustomFieldBuilder() {
        var cfBody = document.getElementById('ttdvr-custom-fields-body');
        var cfAddBtn = document.getElementById('ttdvr-add-field-rule');
        var cfTemplate = document.getElementById('ttdvr-cf-row-template');
        if (!cfBody || !cfAddBtn || !cfTemplate) { return; }

        function toggleOptionsInput(row) {
            var typeSel = row.querySelector('.ttdvr-cf-fieldtype');
            var optInput = row.querySelector('.ttdvr-cf-options');
            if (typeSel && optInput) {
                optInput.style.visibility = (typeSel.value === 'select') ? 'visible' : 'hidden';
            }
        }

        function addRow(data) {
            data = data || {};
            var fragment = document.createElement('tbody');
            fragment.innerHTML = cfTemplate.innerHTML.trim();
            var row = fragment.firstElementChild;

            if (data.doc_type) { row.querySelector('.ttdvr-cf-type-select').value = data.doc_type; }
            if (data.label)    { row.querySelector('.ttdvr-cf-label').value = data.label; }
            if (data.type)     { row.querySelector('.ttdvr-cf-fieldtype').value = data.type; }
            if (data.options)  { row.querySelector('.ttdvr-cf-options').value = data.options; }
            if (data.key)      { row.setAttribute('data-cf-key', data.key); }

            row.querySelector('.ttdvr-cf-fieldtype').addEventListener('change', function() { toggleOptionsInput(row); });
            row.querySelector('.ttdvr-cf-remove').addEventListener('click', function() { row.remove(); });

            toggleOptionsInput(row);
            cfBody.appendChild(row);
        }

        // Populate existing definitions passed from PHP.
        if (typeof ttdvrAdminVars !== 'undefined' && ttdvrAdminVars.customFieldDefs) {
            var defs = ttdvrAdminVars.customFieldDefs;
            Object.keys(defs).forEach(function(docType) {
                (defs[docType] || []).forEach(function(field) {
                    addRow({
                        doc_type: docType,
                        label: field.label || '',
                        type: field.type || 'text',
                        options: (field.options || []).join(', '),
                        key: field.key || ''
                    });
                });
            });
        }

        cfAddBtn.addEventListener('click', function() { addRow({}); });

        // Serialize rows into proper input names right before submit:
        // ttdvr_fields[<doc_type>][<i>][label|type|options|key]
        var cfForm = cfBody.closest('form');
        if (cfForm) {
            cfForm.addEventListener('submit', function() {
                var counters = {};
                cfBody.querySelectorAll('.ttdvr-cf-row').forEach(function(row) {
                    var docType = row.querySelector('.ttdvr-cf-type-select').value || 'Other';
                    counters[docType] = counters[docType] || 0;
                    var idx = counters[docType]++;

                    var key = row.getAttribute('data-cf-key') || '';
                    row.querySelector('.ttdvr-cf-label').name    = 'ttdvr_fields[' + docType + '][' + idx + '][label]';
                    row.querySelector('.ttdvr-cf-fieldtype').name = 'ttdvr_fields[' + docType + '][' + idx + '][type]';
                    row.querySelector('.ttdvr-cf-options').name  = 'ttdvr_fields[' + docType + '][' + idx + '][options]';

                    // Attach the stable key via a hidden input so renames don't orphan saved values.
                    var keyInput = document.createElement('input');
                    keyInput.type = 'hidden';
                    keyInput.name = 'ttdvr_fields[' + docType + '][' + idx + '][key]';
                    keyInput.value = key;
                    row.appendChild(keyInput);
                });
            });
        }
    })();

    // 4c. Document editor: show/hide per-type custom fields
    (function initMetaBoxCustomFields() {
        var typeSelect = document.getElementById('ttdvr_document_type');
        var cfWrap = document.getElementById('ttdvr-custom-fields-wrap');
        if (!typeSelect || !cfWrap) { return; }

        function updateVisibleFields() {
            var currentType = typeSelect.value;
            var anyVisible = false;
            cfWrap.querySelectorAll('[data-cf-doc-type]').forEach(function(row) {
                var match = (row.getAttribute('data-cf-doc-type') === currentType);
                row.style.display = match ? '' : 'none';
                if (match) { anyVisible = true; }
            });
            cfWrap.style.display = anyVisible ? '' : 'none';
        }

        typeSelect.addEventListener('change', updateVisibleFields);
        updateVisibleFields();
    })();

    // 5. Dismiss Admin Notices via AJAX
    var dismissBtns = document.querySelectorAll('.ttdvr-dismiss-notice-btn, .ttdvr-admin-notice .notice-dismiss');
    dismissBtns.forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            var notice = e.target.closest('.ttdvr-admin-notice');
            if (notice) {
                notice.style.transition = "opacity 0.4s";
                notice.style.opacity = 0;
                setTimeout(function() { notice.style.display = 'none'; }, 400);
            }
            if (typeof ttdvrAdminVars !== 'undefined') {
                var xhr = new XMLHttpRequest();
                xhr.open('POST', ttdvrAdminVars.ajaxurl, true);
                xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
                xhr.send('action=ttdvr_dismiss_notice&nonce=' + ttdvrAdminVars.nonce);
            }
        });
    });

});