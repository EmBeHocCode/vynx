(function () {
    'use strict';
    if (window.VynxFeedbackSounds || !window.VynxSounds) return;
    window.VynxFeedbackSounds = true;

    const sounds = window.VynxSounds;
    const seen = new WeakMap();
    const selector = '.swal2-popup, .fui-toast, .sn-notify, .toast, [data-vynx-feedback]';

    function feedbackType(element) {
        if (!element.isConnected || element.hidden || element.style.display === 'none') return null;
        if (element.matches('.swal2-popup')) {
            if (element.matches('.swal2-hide, .swal2-loading')) return null;
            const icon = element.querySelector('.swal2-icon');
            if (!icon || icon.style.display === 'none') return null;
            return ['success', 'error', 'warning', 'info', 'question'].find(type => icon.classList.contains('swal2-' + type));
        }
        if (element.matches('.fui-toast')) {
            if (element.matches('.top-eff-hidden')) return null;
            return ['success', 'error', 'warning', 'info'].find(type => element.classList.contains('fui-toast-' + type));
        }
        if (element.matches('.sn-notify')) {
            return ['success', 'error', 'warning', 'info'].find(type => element.classList.contains('sn-notify-' + type));
        }
        if (element.matches('.toast') && !element.classList.contains('show')) return null;
        if (element.matches('.modal') && !element.classList.contains('show')) return null;
        return element.dataset.vynxFeedback || 'info';
    }

    function inspect(element) {
        const type = feedbackType(element);
        if (!type) {
            seen.delete(element);
            return;
        }
        const content = element.querySelector('.swal2-title, .fui-toast-body, .sn-notify-content, .toast-body');
        const signature = type + ':' + (content ? content.textContent : element.textContent).trim();
        if (seen.get(element) === signature) return;
        seen.set(element, signature);
        sounds.playFeedback(type);
    }

    // Observe the rendered notices, including mixins and libraries loaded later, without replacing their APIs.
    function watchNotices() {
        if (typeof window.MutationObserver !== 'function') return;
        new window.MutationObserver(function (records) {
            const candidates = new Set();
            records.forEach(function (record) {
                const target = record.target.nodeType === 1 ? record.target : record.target.parentElement;
                if (target) {
                    const notice = target.closest(selector);
                    if (notice) candidates.add(notice);
                }
                record.addedNodes.forEach(function (node) {
                    if (node.nodeType !== 1) return;
                    if (node.matches(selector)) candidates.add(node);
                    node.querySelectorAll(selector).forEach(element => candidates.add(element));
                });
            });
            candidates.forEach(inspect);
        }).observe(document.documentElement, {childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'hidden', 'style'], characterData: true});
        document.querySelectorAll(selector).forEach(inspect);
    }

    const nativeAlert = window.alert;
    window.alert = function (message) {
        const text = String(message || '').toLowerCase();
        const type = /thành công|success/.test(text) ? 'success' : /thất bại|lỗi|error/.test(text) ? 'error' : 'info';
        sounds.playFeedback(type);
        return nativeAlert.apply(this, arguments);
    };
    document.addEventListener('vynx:feedback', event => sounds.playFeedback(event.detail && event.detail.type));

    function updateControls() {
        document.querySelectorAll('[data-vynx-sound-toggle]').forEach(function (button) {
            const muted = sounds.isMuted();
            const label = muted ? 'Bật âm thanh thông báo' : 'Tắt âm thanh thông báo';
            button.setAttribute('aria-label', label);
            button.setAttribute('title', label);
            button.setAttribute('aria-pressed', String(!muted));
            const icon = button.querySelector('i');
            if (icon) icon.className = muted ? 'ri-volume-mute-line' : 'ri-volume-up-line';
        });
    }

    document.addEventListener('click', function (event) {
        if (!event.target.closest('[data-vynx-sound-toggle]')) return;
        event.preventDefault();
        sounds.setMuted(!sounds.isMuted());
    });
    document.addEventListener('vynx:sound-preference', updateControls);
    document.addEventListener('DOMContentLoaded', function () {
        watchNotices();
        const hasSoundControl = Boolean(document.querySelector('[data-vynx-sound-toggle]'));
        document.querySelectorAll('[data-theme-toggle], [data-landing-theme-toggle]').forEach(function (theme) {
            if (hasSoundControl) return;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = theme.className.replace('vynx-theme-toggle', '').trim();
            button.setAttribute('data-vynx-sound-toggle', '');
            const icon = document.createElement('i');
            icon.setAttribute('aria-hidden', 'true');
            button.appendChild(icon);
            if (theme.classList.contains('auth-theme-toggle')) {
                const right = window.getComputedStyle(theme).right;
                button.style.right = 'calc(' + right + ' + ' + (theme.getBoundingClientRect().width + 8) + 'px)';
            }
            if (theme.parentElement.matches('li.pc-h-item')) {
                const item = document.createElement('li');
                item.className = 'pc-h-item';
                item.appendChild(button);
                theme.parentElement.before(item);
            } else {
                theme.before(button);
            }
        });
        updateControls();
    });
})();
