/**
 * Main application client script for Mane LMS
 */

function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : (window.CSRF_TOKEN || '');
}

function toggleManualCompletion(cmId) {
    fetch('/api/activity/complete', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': getCsrfToken()
        },
        body: JSON.stringify({ cm_id: cmId, _csrf: getCsrfToken() })
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            window.location.reload();
        } else {
            showInlineError('completion-error-' + cmId, data.error || 'Failed to update completion');
        }
    })
    .catch(err => {
        showInlineError('completion-error-' + cmId, 'Network error: ' + err.message);
    });
}

function showInlineError(id, message) {
    let el = document.getElementById(id);
    if (!el) {
        el = document.createElement('p');
        el.id = id;
        el.className = 'text-danger small mt-1';
        const btn = document.querySelector('[data-completion-cm-id]');
        if (btn) btn.insertAdjacentElement('afterend', el);
    }
    el.textContent = message;
}

document.addEventListener('click', event => {
    const completionButton = event.target.closest('[data-completion-cm-id]');
    if (completionButton) {
        toggleManualCompletion(Number(completionButton.dataset.completionCmId));
        return;
    }

    if (event.target.closest('[data-social-discussion]')) {
        window.alert('New discussion modal');
    }
});
