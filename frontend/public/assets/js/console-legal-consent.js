(function () {
    'use strict';

    var DEFAULT_STORAGE_KEY = 'vynx-console-policy-ack';
    var ACK_LIFETIME_MS = 24 * 60 * 60 * 1000;
    var WAIT_SECONDS = 5;

    function readAcknowledgement(storageKey) {
        try {
            var value = window.sessionStorage.getItem(storageKey);
            return value ? JSON.parse(value) : null;
        } catch (error) {
            return null;
        }
    }

    function saveAcknowledgement(gate, storageKey) {
        try {
            window.sessionStorage.setItem(storageKey, JSON.stringify({
                nonce: gate.dataset.sessionNonce,
                signature: gate.dataset.policySignature,
                expiresAt: Date.now() + ACK_LIFETIME_MS
            }));
        } catch (error) {
            // The modal still protects the current navigation when storage is unavailable.
        }
    }

    function isReloadNavigation() {
        var entries = typeof performance.getEntriesByType === 'function'
            ? performance.getEntriesByType('navigation')
            : [];
        return entries.length > 0 && entries[0].type === 'reload';
    }

    function isAcknowledgementCurrent(gate, acknowledgement) {
        return Boolean(
            acknowledgement &&
            acknowledgement.nonce === gate.dataset.sessionNonce &&
            acknowledgement.signature === gate.dataset.policySignature &&
            Number(acknowledgement.expiresAt) > Date.now()
        );
    }

    function setPageInert(gate, inert) {
        Array.prototype.forEach.call(document.body.children, function (element) {
            if (element === gate || element.tagName === 'SCRIPT') return;
            if (inert) {
                element.setAttribute('inert', '');
            } else {
                element.removeAttribute('inert');
            }
        });
    }

    function showGate(gate) {
        var dialog = gate.querySelector('[data-policy-dialog]');
        var checkbox = gate.querySelector('[data-policy-checkbox]');
        var submit = gate.querySelector('[data-policy-submit]');
        var submitLabel = gate.querySelector('[data-policy-submit-label]');
        var countdown = gate.querySelector('[data-policy-countdown]');
        var waitBox = gate.querySelector('[data-policy-wait]');
        var form = gate.querySelector('[data-policy-form]');
        var errorBox = gate.querySelector('[data-policy-error]');
        var mode = gate.dataset.policyMode || 'console';
        var storageKey = gate.dataset.storageKey || DEFAULT_STORAGE_KEY;
        var readyLabel = gate.dataset.readyLabel || 'Xác nhận và vào Console';
        var remaining = WAIT_SECONDS;

        gate.hidden = false;
        gate.setAttribute('aria-hidden', 'false');
        document.body.classList.add('vynx-policy-locked');
        setPageInert(gate, true);
        dialog.focus();

        function renderCountdown() {
            countdown.textContent = String(remaining);
            submitLabel.textContent = remaining > 0 ? 'Chờ ' + remaining + ' giây' : readyLabel;
        }

        renderCountdown();

        var timer = window.setInterval(function () {
            remaining -= 1;
            renderCountdown();

            if (remaining <= 0) {
                window.clearInterval(timer);
                checkbox.disabled = false;
                waitBox.classList.add('is-ready');
                waitBox.querySelector('i').className = 'ri-checkbox-circle-line';
                waitBox.querySelector('[data-policy-wait-text]').textContent = 'Bạn có thể xác nhận sau khi đã xem các chính sách.';
                checkbox.focus();
            }
        }, 1000);

        checkbox.addEventListener('change', function () {
            submit.disabled = !checkbox.checked || checkbox.disabled;
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            if (checkbox.disabled || !checkbox.checked) return;

            if (mode === 'guest') {
                saveAcknowledgement(gate, storageKey);
                setPageInert(gate, false);
                document.body.classList.remove('vynx-policy-locked');
                gate.setAttribute('aria-hidden', 'true');
                gate.remove();
                return;
            }

            submit.disabled = true;
            submit.setAttribute('aria-busy', 'true');
            submitLabel.textContent = 'Đang lưu xác nhận...';
            errorBox.hidden = true;

            fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            })
                .then(function (response) {
                    return response.json().then(function (data) {
                        if (!response.ok || data.status !== 'success') {
                            throw new Error(data.msg || 'Không thể lưu xác nhận chính sách.');
                        }
                        return data;
                    });
                })
                .then(function (data) {
                    saveAcknowledgement(gate, storageKey);
                    setPageInert(gate, false);
                    document.body.classList.remove('vynx-policy-locked');
                    gate.setAttribute('aria-hidden', 'true');
                    gate.remove();
                    if (typeof window.showMessage === 'function') {
                        window.showMessage(data.msg || 'Đã lưu xác nhận chính sách.', 'success');
                    }
                })
                .catch(function (error) {
                    errorBox.textContent = error.message;
                    errorBox.hidden = false;
                    submit.disabled = !checkbox.checked;
                    submit.removeAttribute('aria-busy');
                    submitLabel.textContent = 'Thử lưu lại xác nhận';
                    errorBox.focus();
                });
        });

        gate.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                event.preventDefault();
                return;
            }

            if (event.key !== 'Tab') return;
            var focusable = Array.prototype.filter.call(
                gate.querySelectorAll('a[href], input:not(:disabled), button:not(:disabled), [tabindex="0"]'),
                function (element) { return !element.hidden; }
            );
            if (!focusable.length) {
                event.preventDefault();
                dialog.focus();
                return;
            }
            var first = focusable[0];
            var last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        var gate = document.querySelector('[data-console-policy-gate]');
        if (!gate) return;

        var storageKey = gate.dataset.storageKey || DEFAULT_STORAGE_KEY;
        var acknowledgement = readAcknowledgement(storageKey);
        var requiresPersistence = gate.dataset.requiresPersistence === 'true';
        var shouldShow = requiresPersistence || isReloadNavigation() || !isAcknowledgementCurrent(gate, acknowledgement);

        if (!shouldShow) {
            gate.remove();
            return;
        }

        showGate(gate);
    });
}());
