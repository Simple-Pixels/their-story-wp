(function() {
    'use strict';

    document.addEventListener('DOMContentLoaded', function() {
        const legacyForm = document.getElementById('their-story-submission-form');
        const imagesInput = document.getElementById('submission-images');
        const imagesPreview = document.getElementById('images-preview');
        const form = legacyForm;
        let selectedFiles = [];

        if (legacyForm && imagesInput) {
            imagesInput.addEventListener('change', function(e) {
                const files = Array.from(e.target.files);
                
                if (files.length > 5) {
                    alert('You can only upload up to 5 images. Please select 5 or fewer images.');
                    files.splice(5);
                    e.target.files = createFileList(files);
                }
                
                selectedFiles = Array.from(e.target.files);
                
                if (imagesPreview) {
                    imagesPreview.innerHTML = '';
                }
                
                selectedFiles.forEach(function(file, index) {
                    if (file.type.startsWith('image/')) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            const previewItem = document.createElement('div');
                            previewItem.className = 'their-story-preview-item';
                            previewItem.innerHTML = `
                                <img src="${e.target.result}" alt="Preview ${index + 1}" />
                                <button type="button" class="their-story-btn-small their-story-remove-preview" data-index="${index}">Remove</button>
                            `;
                            if (imagesPreview) {
                                imagesPreview.appendChild(previewItem);
                            }
                        };
                        reader.readAsDataURL(file);
                    }
                });
            });
        }

        if (imagesPreview) {
            imagesPreview.addEventListener('click', function(e) {
                if (e.target.classList.contains('their-story-remove-preview')) {
                    const index = parseInt(e.target.dataset.index);
                    const previewItem = e.target.closest('.their-story-preview-item');
                    
                    selectedFiles.splice(index, 1);
                    
                    const dt = new DataTransfer();
                    selectedFiles.forEach(function(file) {
                        dt.items.add(file);
                    });
                    if (imagesInput) {
                        imagesInput.files = dt.files;
                    }
                    
                    if (previewItem) {
                        previewItem.remove();
                    }
                    
                    const remainingPreviews = imagesPreview.querySelectorAll('.their-story-preview-item');
                    remainingPreviews.forEach(function(item, newIndex) {
                        const removeBtn = item.querySelector('.their-story-remove-preview');
                        if (removeBtn) {
                            removeBtn.dataset.index = newIndex;
                        }
                    });
                }
            });
        }
        
        function createFileList(files) {
            const dt = new DataTransfer();
            files.forEach(function(file) {
                dt.items.add(file);
            });
            return dt.files;
        }

        if (legacyForm && form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();

                const submitBtn = form.querySelector('button[type="submit"]');
                const messageDiv = document.getElementById('submission-status-message');
                const nameInput = document.getElementById('submission-name');
                const messageInput = document.getElementById('submission-message');

                const name = nameInput ? nameInput.value.trim() : '';
                const message = messageInput ? messageInput.value.trim() : '';
                const originalText = submitBtn ? submitBtn.textContent : '';

                if (!name || !message) {
                    if (messageDiv) {
                        messageDiv.className = 'their-story-message error';
                        messageDiv.textContent = 'Please fill in all required fields.';
                        messageDiv.style.display = 'block';
                    }
                    return;
                }

                const formData = new FormData();
                formData.append('action', 'their_story_submit_message');
                formData.append('story_id', theirStoryFrontend.storyId);
                formData.append('name', name);
                formData.append('message', message);
                formData.append('nonce', theirStoryFrontend.submitNonce);

                const imagesInput = document.getElementById('submission-images');
                if (imagesInput && imagesInput.files.length > 0) {
                    for (let i = 0; i < imagesInput.files.length; i++) {
                        formData.append('images[]', imagesInput.files[i]);
                    }
                }

                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Submitting...';
                }
                if (messageDiv) messageDiv.style.display = 'none';

                fetch(theirStoryFrontend.ajaxUrl, {
                    method: 'POST',
                    body: formData
                })
                .then(function(response) { return response.json(); })
                .then(function(response) {
                    if (response.success) {
                        if (messageDiv) {
                            messageDiv.className = 'their-story-message success';
                            messageDiv.textContent = response.data.message;
                            messageDiv.style.display = 'block';
                        }
                        form.reset();
                        if (imagesPreview) imagesPreview.innerHTML = '';
                        selectedFiles = [];

                        setTimeout(function() {
                            location.reload();
                        }, 2000);
                    } else {
                        if (messageDiv) {
                            messageDiv.className = 'their-story-message error';
                            messageDiv.textContent = response.data.message || 'Error submitting message.';
                            messageDiv.style.display = 'block';
                        }
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.textContent = originalText;
                        }
                    }
                })
                .catch(function() {
                    if (messageDiv) {
                        messageDiv.className = 'their-story-message error';
                        messageDiv.textContent = 'An error occurred. Please try again.';
                        messageDiv.style.display = 'block';
                    }
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = originalText;
                    }
                });
            });
        }

        if (theirStoryFrontend.canModerate) {
            const moderateBtns = document.querySelectorAll('.their-story-btn-approve, .their-story-btn-delete');
            moderateBtns.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    const action = btn.dataset.action;
                    const submissionItem = btn.closest('.their-story-submission-item');
                    const submissionId = submissionItem
                        ? submissionItem.dataset.submissionId
                        : btn.dataset.submissionId;

                    if (!submissionId) return;

                    const confirmMessage = action === 'approve'
                        ? 'Are you sure you want to approve this submission?'
                        : 'Are you sure you want to delete this submission? This cannot be undone.';

                    const confirmLabel = action === 'approve' ? 'approve' : 'decline';
                    if (!confirm('Are you sure you want to ' + confirmLabel + ' this submission?')) return;

                    const originalText = btn.textContent;
                    btn.disabled = true;
                    btn.textContent = 'Processing...';

                    const body = new URLSearchParams({
                        action: 'their_story_moderate_submission',
                        submission_id: submissionId,
                        moderate_action: action,
                        nonce: theirStoryFrontend.moderateNonce
                    });

                    fetch(theirStoryFrontend.ajaxUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: body.toString()
                    })
                    .then(function(response) { return response.json(); })
                    .then(function(response) {
                        if (response.success) {
                            const el = submissionItem || btn.closest('.their-story-submission-item');
                            if (el) {
                                const section = el.closest('.their-story-moderation-section');
                                el.style.opacity = '0';
                                el.style.transition = 'opacity 0.3s';
                                setTimeout(function() {
                                    el.remove();
                                    if (action === 'approve') {
                                        location.reload();
                                    } else if (section) {
                                        const remaining = section.querySelectorAll('.their-story-submission-item');
                                        if (remaining.length === 0) {
                                            section.style.transition = 'opacity 0.3s';
                                            section.style.opacity = '0';
                                            setTimeout(function() { section.remove(); }, 300);
                                        }
                                    }
                                }, 300);
                            }
                        } else {
                            alert(response.data.message || 'Error processing request.');
                            btn.disabled = false;
                            btn.textContent = originalText;
                        }
                    })
                    .catch(function() {
                        alert('An error occurred. Please try again.');
                        btn.disabled = false;
                        btn.textContent = originalText;
                    });
                });
            });
        }

        const approveAllBtn = document.getElementById('their-story-approve-all-btn');
        if (approveAllBtn && theirStoryFrontend.canModerate) {
            approveAllBtn.addEventListener('click', function() {
                const storyId = approveAllBtn.dataset.storyId;
                if (!confirm('Are you sure you want to approve all pending submissions?')) return;

                const originalText = approveAllBtn.textContent;
                approveAllBtn.disabled = true;
                approveAllBtn.textContent = 'Approving...';

                const body = new URLSearchParams({
                    action: 'their_story_bulk_approve_submissions',
                    story_id: storyId,
                    nonce: theirStoryFrontend.bulkApproveNonce
                });

                fetch(theirStoryFrontend.ajaxUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body.toString()
                })
                .then(function(response) { return response.json(); })
                .then(function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert(response.data.message || 'Error approving submissions.');
                        approveAllBtn.disabled = false;
                        approveAllBtn.textContent = originalText;
                    }
                })
                .catch(function() {
                    alert('An error occurred. Please try again.');
                    approveAllBtn.disabled = false;
                    approveAllBtn.textContent = originalText;
                });
            });
        }

        const copyBtns = document.querySelectorAll('.their-story-btn-copy');
        copyBtns.forEach(function(btn) {
            btn.addEventListener('click', function() {
                const targetId = btn.dataset.copyTarget;
                const codeEl = document.getElementById(targetId);
                if (!codeEl) return;

                const text = codeEl.textContent;
                const tempInput = document.createElement('input');
                document.body.appendChild(tempInput);
                tempInput.value = text;
                tempInput.select();
                document.execCommand('copy');
                document.body.removeChild(tempInput);

                const originalText = btn.textContent;
                btn.textContent = 'Copied!';
                setTimeout(function() {
                    btn.textContent = originalText;
                }, 2000);
            });
        });

        const shareModal = document.getElementById('their-story-share-modal');
        const openShareBtn = document.getElementById('their-story-open-share-modal');
        let shareModalLastFocus = null;

        function openShareModal() {
            if (!shareModal) return;
            shareModalLastFocus = document.activeElement;
            shareModal.removeAttribute('hidden');
            shareModal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            var closeBtn = shareModal.querySelector('.their-story-modal-close');
            if (closeBtn) closeBtn.focus();
        }

        function closeShareModal() {
            if (!shareModal || shareModal.hasAttribute('hidden')) return;
            shareModal.setAttribute('hidden', '');
            shareModal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
            if (shareModalLastFocus && typeof shareModalLastFocus.focus === 'function') {
                shareModalLastFocus.focus();
            }
        }

        if (openShareBtn && shareModal) {
            openShareBtn.addEventListener('click', function() {
                openShareModal();
            });
        }

        if (shareModal) {
            shareModal.querySelectorAll('[data-their-story-close-modal]').forEach(function(el) {
                el.addEventListener('click', function() {
                    closeShareModal();
                });
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && !shareModal.hasAttribute('hidden')) {
                    closeShareModal();
                }
            });
        }

        const whatModal = document.getElementById('their-story-what-modal');
        const openWhatBtn = document.getElementById('their-story-open-what-modal');
        let whatModalLastFocus = null;

        function openWhatModal() {
            if (!whatModal) return;
            whatModalLastFocus = document.activeElement;
            whatModal.removeAttribute('hidden');
            whatModal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            var closeBtn = whatModal.querySelector('.their-story-modal-close');
            if (closeBtn) closeBtn.focus();
        }

        function closeWhatModal() {
            if (!whatModal || whatModal.hasAttribute('hidden')) return;
            whatModal.setAttribute('hidden', '');
            whatModal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
            if (whatModalLastFocus && typeof whatModalLastFocus.focus === 'function') {
                whatModalLastFocus.focus();
            }
        }

        if (openWhatBtn && whatModal) {
            openWhatBtn.addEventListener('click', function() {
                openWhatModal();
            });
        }

        if (whatModal) {
            whatModal.querySelectorAll('[data-their-story-close-what-modal]').forEach(function(el) {
                el.addEventListener('click', function() {
                    closeWhatModal();
                });
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && !whatModal.hasAttribute('hidden')) {
                    closeWhatModal();
                }
            });
        }

        const closeStoryBtn = document.getElementById('close-story-btn');
        const closeWarningModal = document.getElementById('their-story-close-warning-modal');

        function doCloseStory() {
            const originalText = closeStoryBtn.textContent;
            closeStoryBtn.disabled = true;
            closeStoryBtn.textContent = 'Closing...';

            const body = new URLSearchParams({
                action: 'their_story_close_story',
                story_id: theirStoryFrontend.storyId,
                nonce: theirStoryFrontend.closeNonce
            });

            fetch(theirStoryFrontend.ajaxUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString()
            })
            .then(function(response) { return response.json(); })
            .then(function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert(response.data.message || 'Error closing story. Please try again.');
                    closeStoryBtn.disabled = false;
                    closeStoryBtn.textContent = originalText;
                }
            })
            .catch(function() {
                alert('An error occurred. Please try again.');
                closeStoryBtn.disabled = false;
                closeStoryBtn.textContent = originalText;
            });
        }

        function openCloseWarning() {
            const count = theirStoryFrontend.pendingCustomerApprovals || 0;
            const msg = document.getElementById('their-story-close-warning-msg');
            if (msg) {
                msg.textContent = count === 1
                    ? 'You have 1 submission awaiting your approval. Would you like to approve it before closing?'
                    : 'You have ' + count + ' submissions awaiting your approval. Would you like to approve them before closing?';
            }
            closeWarningModal.removeAttribute('hidden');
            closeWarningModal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
        }

        function closeCloseWarning() {
            if (!closeWarningModal) return;
            closeWarningModal.setAttribute('hidden', '');
            closeWarningModal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        }

        if (closeStoryBtn && theirStoryFrontend.canCloseStory) {
            closeStoryBtn.addEventListener('click', function() {
                const pending = theirStoryFrontend.pendingCustomerApprovals || 0;
                if (pending > 0 && closeWarningModal) {
                    openCloseWarning();
                } else {
                    if (!confirm('Are you sure you want to close this story? This will prevent any more messages from being added.')) return;
                    doCloseStory();
                }
            });
        }

        if (closeWarningModal) {
            document.getElementById('their-story-close-cancel-btn') &&
                document.getElementById('their-story-close-cancel-btn').addEventListener('click', closeCloseWarning);

            document.getElementById('their-story-close-anyway-btn') &&
                document.getElementById('their-story-close-anyway-btn').addEventListener('click', function() {
                    closeCloseWarning();
                    doCloseStory();
                });

            document.getElementById('their-story-close-approve-all-btn') &&
                document.getElementById('their-story-close-approve-all-btn').addEventListener('click', function() {
                    var btn = this;
                    btn.disabled = true;
                    btn.textContent = 'Approving...';

                    var body = new URLSearchParams({
                        action: 'their_story_bulk_approve_submissions',
                        story_id: theirStoryFrontend.storyId,
                        nonce: theirStoryFrontend.bulkApproveNonce
                    });

                    fetch(theirStoryFrontend.ajaxUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: body.toString()
                    })
                    .then(function(r) { return r.json(); })
                    .then(function(res) {
                        closeCloseWarning();
                        doCloseStory();
                    })
                    .catch(function() {
                        alert('Error approving submissions. Please try again.');
                        btn.disabled = false;
                        btn.textContent = 'Approve all & close';
                    });
                });

            document.getElementById('their-story-close-warning-backdrop') &&
                document.getElementById('their-story-close-warning-backdrop').addEventListener('click', closeCloseWarning);

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && closeWarningModal && !closeWarningModal.hasAttribute('hidden')) {
                    closeCloseWarning();
                }
            });
        }
        
        const galleryImages = document.querySelectorAll('.their-story-gallery-image');
        let lightbox = null;
        
        function createLightbox() {
            if (lightbox) return lightbox;
            
            lightbox = document.createElement('div');
            lightbox.className = 'their-story-lightbox';
            lightbox.innerHTML = `
                <div class="their-story-lightbox-overlay"></div>
                <button class="their-story-lightbox-close" aria-label="Close lightbox">&times;</button>
                <div class="their-story-lightbox-content">
                    <img class="their-story-lightbox-image" src="" alt="" />
                </div>
            `;
            document.body.appendChild(lightbox);
            
            lightbox.querySelector('.their-story-lightbox-overlay').addEventListener('click', closeLightbox);
            
            lightbox.querySelector('.their-story-lightbox-close').addEventListener('click', closeLightbox);
            
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && lightbox && lightbox.classList.contains('active')) {
                    closeLightbox();
                }
            });
            
            return lightbox;
        }
        
        function openLightbox(imageUrl) {
            const lb = createLightbox();
            const img = lb.querySelector('.their-story-lightbox-image');
            img.src = imageUrl;
            img.alt = 'Full size image';
            lb.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        function closeLightbox() {
            if (lightbox) {
                lightbox.classList.remove('active');
                document.body.style.overflow = '';
            }
        }
        
        galleryImages.forEach(function(img) {
            img.addEventListener('click', function(e) {
                e.preventDefault();
                const fullImageUrl = this.dataset.fullImage || this.src;
                if (fullImageUrl) {
                    openLightbox(fullImageUrl);
                }
            });
        });
    });
})();
