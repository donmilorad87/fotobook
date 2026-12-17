/**
 * Fotobook - Gallery Selection Handler
 * Handles photo selection on the public gallery page
 */

class GallerySelection {
    constructor(container) {
        this.container = container;
        this.selectedIds = new Set();
        this.selectionBar = document.querySelector('.selection-bar');
        this.selectionCount = document.querySelector('.selection-count span');
        this.submitBtn = document.querySelector('.selection-submit');
        this.clearBtn = document.querySelector('.selection-clear');

        this.init();
    }

    init() {
        // Bind checkbox clicks
        this.container.addEventListener('click', (e) => {
            const checkbox = e.target.closest('.gallery-item-checkbox');
            if (checkbox) {
                e.stopPropagation();
                const pictureId = parseInt(checkbox.dataset.pictureId);
                this.toggleSelection(pictureId, checkbox);
            }
        });

        // Bind item clicks to open lightbox
        this.container.addEventListener('click', (e) => {
            const item = e.target.closest('.gallery-item');
            if (item && !e.target.closest('.gallery-item-checkbox')) {
                const index = parseInt(item.dataset.index);
                window.lightbox?.open(index);
            }
        });

        // Bind clear selection
        this.clearBtn?.addEventListener('click', () => {
            this.clearSelection();
        });

        // Bind submit
        this.submitBtn?.addEventListener('click', () => {
            this.showSubmitModal();
        });

        // Load saved selection from sessionStorage
        this.loadSavedSelection();
    }

    toggleSelection(pictureId, checkbox) {
        if (this.selectedIds.has(pictureId)) {
            this.selectedIds.delete(pictureId);
            checkbox.classList.remove('is-selected');
        } else {
            this.selectedIds.add(pictureId);
            checkbox.classList.add('is-selected');
        }

        this.updateUI();
        this.saveSelection();

        // Sync with lightbox if open
        window.lightbox?.syncSelection(pictureId, this.selectedIds.has(pictureId));
    }

    selectPicture(pictureId) {
        this.selectedIds.add(pictureId);
        const checkbox = this.container.querySelector(`[data-picture-id="${pictureId}"]`);
        checkbox?.classList.add('is-selected');
        this.updateUI();
        this.saveSelection();
    }

    deselectPicture(pictureId) {
        this.selectedIds.delete(pictureId);
        const checkbox = this.container.querySelector(`[data-picture-id="${pictureId}"]`);
        checkbox?.classList.remove('is-selected');
        this.updateUI();
        this.saveSelection();
    }

    isSelected(pictureId) {
        return this.selectedIds.has(pictureId);
    }

    clearSelection() {
        this.selectedIds.clear();
        this.container.querySelectorAll('.gallery-item-checkbox').forEach(checkbox => {
            checkbox.classList.remove('is-selected');
        });
        this.updateUI();
        this.saveSelection();
    }

    updateUI() {
        const count = this.selectedIds.size;

        if (this.selectionCount) {
            this.selectionCount.textContent = count;
        }

        if (this.selectionBar) {
            if (count > 0) {
                this.selectionBar.classList.add('is-visible');
            } else {
                this.selectionBar.classList.remove('is-visible');
            }
        }

        // Update header selection counter
        const headerCounter = document.querySelector('.public-selection-counter');
        const headerCounterValue = document.querySelector('.selection-counter-value');

        if (headerCounterValue) {
            headerCounterValue.textContent = count;
        }

        if (headerCounter) {
            if (count > 0) {
                headerCounter.classList.add('has-selection');
            } else {
                headerCounter.classList.remove('has-selection');
            }
        }

        // Update lightbox counter if open
        window.lightbox?.updateSelectionCounter?.();
    }

    saveSelection() {
        const gallerySlug = this.container.dataset.gallerySlug;
        if (gallerySlug) {
            sessionStorage.setItem(`fotobook_selection_${gallerySlug}`, JSON.stringify([...this.selectedIds]));
        }
    }

    loadSavedSelection() {
        const gallerySlug = this.container.dataset.gallerySlug;
        if (gallerySlug) {
            const saved = sessionStorage.getItem(`fotobook_selection_${gallerySlug}`);
            if (saved) {
                try {
                    const ids = JSON.parse(saved);
                    ids.forEach(id => {
                        this.selectedIds.add(id);
                        const checkbox = this.container.querySelector(`[data-picture-id="${id}"]`);
                        checkbox?.classList.add('is-selected');
                    });
                    this.updateUI();
                } catch (e) {
                    console.error('Failed to load saved selection:', e);
                }
            }
        }
    }

    getSelectedIds() {
        return [...this.selectedIds];
    }

    showSubmitModal() {
        const modal = document.querySelector('.submit-modal');
        if (modal) {
            modal.classList.add('is-open');
            document.body.style.overflow = 'hidden';
        }
    }

    async submitSelection(clientName, clientEmail) {
        const gallerySlug = this.container.dataset.gallerySlug;
        const selectedIds = this.getSelectedIds();

        if (selectedIds.length === 0) {
            alert('Please select at least one photo.');
            return false;
        }

        try {
            const response = await fetch(`/gallery/${gallerySlug}/order`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                },
                body: JSON.stringify({
                    client_name: clientName,
                    client_email: clientEmail,
                    selected_picture_ids: selectedIds,
                }),
            });

            if (response.ok) {
                const data = await response.json();
                const submitted = {
                    count: selectedIds.length,
                    email: clientEmail,
                    emailSent: data.email_sent === true,
                    submittedAt: new Date().toISOString(),
                };
                saveSubmittedSelection(gallerySlug, submitted);
                this.clearSelection();
                return submitted;
            } else {
                const data = await response.json();
                alert(data.message || 'Failed to submit selection.');
                return false;
            }
        } catch (error) {
            console.error('Submit error:', error);
            alert('An error occurred. Please try again.');
            return false;
        }
    }
}

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', () => {
    const galleryContainer = document.querySelector('.gallery-grid[data-gallery-slug]');
    if (galleryContainer) {
        window.gallerySelection = new GallerySelection(galleryContainer);
    }
});

const SUBMITTED_KEY_PREFIX = 'fotobook_submitted_';
// GDPR: remembering a sent selection is a preference (service "submitted_selection" in config/gdpr.php), kept only with consent.
const SUBMITTED_SERVICE = 'submitted_selection';

function submittedSelectionAllowed() {
    return window.gdprConsent?.has(SUBMITTED_SERVICE) === true;
}

function forgetSubmittedSelections() {
    try {
        Object.keys(localStorage)
            .filter((key) => key.startsWith(SUBMITTED_KEY_PREFIX))
            .forEach((key) => localStorage.removeItem(key));
    } catch (error) {
        console.error('Could not forget the sent selections:', error);
    }
}

// Consent withdrawn (or never given): the stored records go.
document.addEventListener('gdpr:consent', () => {
    if (!submittedSelectionAllowed()) {
        forgetSubmittedSelections();
    }
});

/**
 * The last selection this visitor submitted for the gallery, or null. With consent it is kept in localStorage so the
 * confirmation is still on the page when the visitor reloads it or comes back later.
 */
function loadSubmittedSelection(gallerySlug) {
    if (!submittedSelectionAllowed()) {
        forgetSubmittedSelections();
        return null;
    }
    try {
        const saved = JSON.parse(localStorage.getItem(SUBMITTED_KEY_PREFIX + gallerySlug));
        const isValid = saved !== null && Number.isInteger(saved.count) && typeof saved.submittedAt === 'string';
        return isValid ? saved : null;
    } catch (error) {
        console.error('Could not read the submitted selection:', error);
        return null;
    }
}

function saveSubmittedSelection(gallerySlug, submitted) {
    if (!submittedSelectionAllowed()) {
        return; // the confirmation is shown now, only not after a reload
    }
    try {
        localStorage.setItem(SUBMITTED_KEY_PREFIX + gallerySlug, JSON.stringify(submitted));
    } catch (error) {
        // Private mode or full storage: the message is still shown now, only not after a reload.
        console.error('Could not remember the submitted selection:', error);
    }
}

/**
 * Info message at the top of the gallery page.
 * Built with textContent: the email address is whatever the visitor typed.
 */
function showSubmitSuccess(submitted) {
    const content = document.querySelector('.public-content');
    if (!content) {
        return;
    }

    content.querySelector('.submit-success')?.remove();

    const message = document.createElement('div');
    message.className = 'alert alert-success submit-success';
    message.setAttribute('role', 'status');

    const submittedAt = new Date(submitted.submittedAt);
    const when = Number.isNaN(submittedAt.getTime())
        ? ''
        : ` on ${submittedAt.toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' })}`;
    const pictures = submitted.count === 1 ? '1 picture' : `${submitted.count} pictures`;

    const title = document.createElement('strong');
    title.textContent = `Your selection of ${pictures} was successfully submitted${when}. `;
    message.append(
        title,
        submitted.emailSent
            ? `We sent a confirmation with your full order to ${submitted.email}.`
            : 'We could not send the confirmation email, but the photographer received your order.',
    );

    content.prepend(message);
}

// Show the confirmation of an earlier submission again
document.addEventListener('DOMContentLoaded', () => {
    const gallerySlug = document.querySelector('.gallery-grid[data-gallery-slug]')?.dataset.gallerySlug;
    const submitted = gallerySlug ? loadSubmittedSelection(gallerySlug) : null;
    if (submitted) {
        showSubmitSuccess(submitted);
    }
});

// Handle submit form
document.addEventListener('DOMContentLoaded', () => {
    const submitForm = document.querySelector('.submit-form');
    const submitModal = document.querySelector('.submit-modal');
    const closeModal = document.querySelector('.submit-modal-close');

    closeModal?.addEventListener('click', () => {
        submitModal?.classList.remove('is-open');
        document.body.style.overflow = '';
    });

    submitForm?.addEventListener('submit', async (e) => {
        e.preventDefault();

        const clientName = submitForm.querySelector('[name="client_name"]').value.trim();
        const clientEmail = submitForm.querySelector('[name="client_email"]').value.trim();

        if (!clientName || !clientEmail) {
            alert('Please fill in all fields.');
            return;
        }

        const submitBtn = submitForm.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        submitBtn.textContent = 'Submitting...';

        const success = await window.gallerySelection.submitSelection(clientName, clientEmail);

        if (success) {
            submitModal?.classList.remove('is-open');
            document.body.style.overflow = '';

            submitForm.reset();
            submitBtn.disabled = false;
            submitBtn.textContent = 'Submit Selection';
            showSubmitSuccess(success);
            document.querySelector('.submit-success')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } else {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Submit Selection';
        }
    });
});
