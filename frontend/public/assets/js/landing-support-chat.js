(function () {
    'use strict';

    var config = window.vynxSupportChatConfig || {};
    config.endpoint = resolveUrl(config.endpoint || '');
    config.ticketBaseUrl = resolveUrl(config.ticketBaseUrl || '/customer/ticket/view/');
    var widget = document.querySelector('[data-support-chat]');
    if (!widget || !config.endpoint || !config.csrfToken) return;

    var openButtons = document.querySelectorAll('[data-support-chat-open]');
    var unreadIndicators = document.querySelectorAll('[data-support-chat-unread]');
    var closeButtons = widget.querySelectorAll('[data-support-chat-close]');
    var dialog = widget.querySelector('.landing-support-chat-dialog');
    var loading = widget.querySelector('[data-support-chat-loading]');
    var identityForm = widget.querySelector('[data-support-chat-identity]');
    var conversation = widget.querySelector('[data-support-chat-conversation]');
    var messages = widget.querySelector('[data-support-chat-messages]');
    var intro = widget.querySelector('[data-support-chat-intro]');
    var composer = widget.querySelector('[data-support-chat-composer]');
    var textarea = composer ? composer.querySelector('textarea[name="message"]') : null;
    var sendButton = composer ? composer.querySelector('button[type="submit"]') : null;
    var notice = widget.querySelector('[data-support-chat-notice]');
    var ticketLink = widget.querySelector('[data-support-ticket-link]');
    var identityName = identityForm ? identityForm.querySelector('[name="guest_name"]') : null;
    var identityEmail = identityForm ? identityForm.querySelector('[name="guest_email"]') : null;
    var guestTokenKey = 'vynx-support-guest-token';
    var ticketKey = 'vynx-support-ticket-id';
    var identityKey = 'vynx-support-guest-identity';
    var guestToken = readStorage(guestTokenKey) || createGuestToken();
    var seenReplyKey = 'vynx-support-last-seen-reply-id-' + (config.isAuthenticated
        ? 'user-' + String(config.userId || 0)
        : 'guest-' + guestToken.slice(0, 12));
    var notifiedReplyKey = seenReplyKey.replace('last-seen', 'last-notified');
    var ticketId = Number(readStorage(ticketKey) || 0);
    var lastReplyId = 0;
    var seenReplyId = Number(readStorage(seenReplyKey) || 0);
    var notifiedReplyId = Number(readStorage(notifiedReplyKey) || 0);
    var initialized = false;
    var isOpen = false;
    var isSending = false;
    var pollTimer = null;
    var unreadPollTimer = null;
    var lastFocusedElement = null;
    var renderedReplyIds = {};

    writeStorage(guestTokenKey, guestToken);
    prefillIdentity();

    function resolveUrl(path) {
        if (typeof window.vynxUrl === 'function') {
            return window.vynxUrl(path);
        }
        return path;
    }

    function readStorage(key) {
        try {
            return window.localStorage.getItem(key);
        } catch (error) {
            return null;
        }
    }

    function writeStorage(key, value) {
        try {
            window.localStorage.setItem(key, String(value));
        } catch (error) {
            // The chat still works for the current page when storage is blocked.
        }
    }

    function removeStorage(key) {
        try {
            window.localStorage.removeItem(key);
        } catch (error) {
            // No action is required when storage is blocked.
        }
    }

    function createGuestToken() {
        var bytes = new Uint8Array(32);
        if (window.crypto && window.crypto.getRandomValues) {
            window.crypto.getRandomValues(bytes);
        } else {
            for (var index = 0; index < bytes.length; index += 1) {
                bytes[index] = Math.floor(Math.random() * 256);
            }
        }
        return Array.prototype.map.call(bytes, function (byte) {
            return byte.toString(16).padStart(2, '0');
        }).join('');
    }

    function prefillIdentity() {
        if (!identityName || !identityEmail) return;
        try {
            var savedIdentity = JSON.parse(readStorage(identityKey) || '{}');
            identityName.value = savedIdentity.name || '';
            identityEmail.value = savedIdentity.email || '';
        } catch (error) {
            removeStorage(identityKey);
        }
    }

    function getIdentity() {
        return {
            name: identityName ? identityName.value.trim() : '',
            email: identityEmail ? identityEmail.value.trim() : ''
        };
    }

    function saveIdentity(identity) {
        writeStorage(identityKey, JSON.stringify(identity));
    }

    function setView(view) {
        loading.hidden = view !== 'loading';
        identityForm.hidden = view !== 'identity';
        conversation.hidden = view !== 'conversation';
    }

    function setNotice(message, type) {
        if (!notice) return;
        notice.hidden = !message;
        notice.textContent = message || '';
        notice.dataset.type = type || 'info';
    }

    function setSending(sending) {
        isSending = sending;
        if (textarea) textarea.disabled = sending;
        if (sendButton) {
            sendButton.disabled = sending;
            sendButton.innerHTML = sending
                ? '<span class="landing-support-chat-spinner" aria-hidden="true"></span>'
                : '<i class="ri-send-plane-2-fill" aria-hidden="true"></i>';
        }
    }

    function setUnreadCount(count) {
        count = Math.max(0, Number(count) || 0);
        unreadIndicators.forEach(function (indicator) {
            indicator.hidden = count === 0;
            var trigger = indicator.closest('[data-support-chat-open]');
            if (trigger) {
                trigger.setAttribute('aria-label', count > 0
                    ? 'Chat hỗ trợ, có ' + count + ' tin nhắn mới'
                    : 'Chat hỗ trợ');
            }
        });
    }

    function markConversationSeen() {
        seenReplyId = Math.max(seenReplyId, lastReplyId);
        writeStorage(seenReplyKey, seenReplyId);
        setUnreadCount(0);
        if (config.isAuthenticated && ticketId) {
            request('mark_read').catch(function () {
                // The Console notification can retry on the next open/fetch.
            });
        }
    }

    function updateTicketLink() {
        if (!ticketLink || !config.isAuthenticated || !ticketId) return;
        ticketLink.href = String(config.ticketBaseUrl || '/customer/ticket/view/') + ticketId;
        ticketLink.hidden = false;
    }

    function request(action, payload) {
        var body = new URLSearchParams();
        body.set('action', action);
        body.set('csrf_token', config.csrfToken);
        body.set('guest_token', guestToken);
        if (ticketId) body.set('ticket_id', String(ticketId));

        Object.keys(payload || {}).forEach(function (key) {
            body.set(key, payload[key]);
        });

        return window.fetch(config.endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: body.toString()
        }).then(function (response) {
            if (!response.ok) throw new Error('HTTP ' + response.status);
            return response.json();
        }).then(function (result) {
            if (!result || result.status !== 'success') {
                throw new Error(result && result.msg ? result.msg : 'Không thể kết nối hỗ trợ.');
            }
            return result;
        });
    }

    function appendReply(reply) {
        if (!reply || !reply.id || renderedReplyIds[reply.id]) return;
        renderedReplyIds[reply.id] = true;
        lastReplyId = Math.max(lastReplyId, Number(reply.id));

        var row = document.createElement('div');
        row.className = 'landing-support-message ' + (reply.is_own ? 'is-own' : 'is-peer');
        row.dataset.replyId = String(reply.id);

        if (!reply.is_own) {
            var avatar = document.createElement('span');
            avatar.className = 'landing-support-message-avatar';
            if (reply.avatar_url) {
                avatar.classList.add('has-image');
                var avatarImage = document.createElement('img');
                avatarImage.src = reply.avatar_url;
                avatarImage.alt = '';
                avatar.appendChild(avatarImage);
                if (reply.frame_url) {
                    var frameImage = document.createElement('img');
                    frameImage.className = 'landing-support-message-frame';
                    frameImage.src = reply.frame_url;
                    frameImage.alt = '';
                    frameImage.setAttribute('aria-hidden', 'true');
                    avatar.appendChild(frameImage);
                }
            } else {
                avatar.innerHTML = '<i class="ri-customer-service-2-line" aria-hidden="true"></i>';
            }
            row.appendChild(avatar);
        }

        var bubble = document.createElement('div');
        bubble.className = 'landing-support-message-bubble';
        var meta = document.createElement('div');
        meta.className = 'landing-support-message-meta';
        var sender = document.createElement('strong');
        sender.textContent = reply.is_own ? 'Bạn' : (reply.sender_name || 'Hỗ trợ Vynx');
        var time = document.createElement('span');
        time.textContent = reply.created_at_label || '';
        meta.appendChild(sender);
        meta.appendChild(time);
        var text = document.createElement('div');
        text.textContent = reply.message || '';
        bubble.appendChild(meta);
        bubble.appendChild(text);
        row.appendChild(bubble);
        messages.appendChild(row);
        messages.scrollTop = messages.scrollHeight;
    }

    function syncResult(result, reset) {
        if (result.ticket_id) {
            ticketId = Number(result.ticket_id);
            writeStorage(ticketKey, ticketId);
            updateTicketLink();
        }

        if (reset) {
            messages.querySelectorAll('.landing-support-message').forEach(function (message) {
                message.remove();
            });
            renderedReplyIds = {};
            lastReplyId = 0;
        }

        (result.replies || []).forEach(appendReply);
        if (result.ticket_status === 'closed') {
            setNotice('Hội thoại trước đã đóng. Tin nhắn mới sẽ tạo một yêu cầu hỗ trợ mới.', 'info');
        } else {
            setNotice('', 'info');
        }
    }

    function syncUnreadResult(result) {
        if (result.ticket_id) {
            ticketId = Number(result.ticket_id);
            writeStorage(ticketKey, ticketId);
            updateTicketLink();
        }

        notifyIncomingReplies(result.replies || []);
        var unreadCount = (result.replies || []).filter(function (reply) {
            return !reply.is_own && Number(reply.id) > seenReplyId;
        }).length;
        setUnreadCount(unreadCount);
    }

    function notifyIncomingReplies(replies) {
        var newestIncomingId = (replies || []).reduce(function (latest, reply) {
            if (!reply.is_own && Number(reply.id) > Math.max(seenReplyId, notifiedReplyId)) {
                return Math.max(latest, Number(reply.id));
            }
            return latest;
        }, 0);
        if (!newestIncomingId) return;

        notifiedReplyId = newestIncomingId;
        writeStorage(notifiedReplyKey, notifiedReplyId);
        if (window.VynxSounds && typeof window.VynxSounds.playNotification === 'function') {
            window.VynxSounds.playNotification();
        }
    }

    function bootstrapChat() {
        setView('loading');
        return request('bootstrap').then(function (result) {
            initialized = true;
            notifyIncomingReplies(result.replies || []);
            syncResult(result, true);
            setView(result.requires_identity ? 'identity' : 'conversation');
            if (result.requires_identity && identityName) {
                identityName.focus();
            } else if (textarea) {
                textarea.focus();
            }
            markConversationSeen();
            startPolling();
        }).catch(function (error) {
            initialized = false;
            setView(config.isAuthenticated ? 'conversation' : 'identity');
            setNotice(error.message || 'Không thể tải chat hỗ trợ.', 'error');
        });
    }

    function fetchReplies() {
        if (!isOpen || document.hidden || !ticketId) return;
        request('fetch', { last_id: String(lastReplyId), mark_read: '1' }).then(function (result) {
            notifyIncomingReplies(result.replies || []);
            syncResult(result, false);
            markConversationSeen();
        }).catch(function () {
            // Polling failures stay quiet; the next cycle retries automatically.
        });
    }

    function startPolling() {
        stopPolling();
        pollTimer = window.setInterval(fetchReplies, 5000);
    }

    function stopPolling() {
        if (pollTimer) {
            window.clearInterval(pollTimer);
            pollTimer = null;
        }
    }

    function fetchUnreadReplies() {
        if (isOpen || document.hidden || (!config.isAuthenticated && !ticketId)) return;
        request('fetch', { last_id: String(seenReplyId) }).then(syncUnreadResult).catch(function () {
            // Keep the landing page quiet while the next polling cycle retries.
        });
    }

    function startUnreadPolling() {
        fetchUnreadReplies();
        unreadPollTimer = window.setInterval(fetchUnreadReplies, 10000);
    }

    function closeMobileNavigation() {
        var navigation = document.querySelector('[data-landing-navigation]');
        var menuToggle = document.querySelector('[data-landing-menu-toggle]');
        if (navigation) navigation.classList.remove('is-open');
        if (menuToggle) {
            menuToggle.setAttribute('aria-expanded', 'false');
            menuToggle.setAttribute('aria-label', 'Mở menu điều hướng');
            menuToggle.innerHTML = '<i class="ri-menu-3-line" aria-hidden="true"></i>';
        }
    }

    function openChat(event) {
        if (event) event.preventDefault();
        lastFocusedElement = document.activeElement;
        closeMobileNavigation();
        widget.hidden = false;
        document.body.classList.add('support-chat-open');
        isOpen = true;
        if (!initialized) {
            bootstrapChat();
        } else {
            markConversationSeen();
            startPolling();
            window.setTimeout(function () {
                if (textarea && !conversation.hidden) textarea.focus();
                else if (identityName && !identityForm.hidden) identityName.focus();
            }, 30);
        }
    }

    function closeChat() {
        widget.hidden = true;
        document.body.classList.remove('support-chat-open');
        isOpen = false;
        stopPolling();
        if (lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
            lastFocusedElement.focus();
        }
    }

    openButtons.forEach(function (button) {
        button.addEventListener('click', openChat);
    });
    closeButtons.forEach(function (button) {
        button.addEventListener('click', closeChat);
    });

    if (identityForm) {
        identityForm.addEventListener('submit', function (event) {
            event.preventDefault();
            if (!identityForm.reportValidity()) return;
            saveIdentity(getIdentity());
            setView('conversation');
            setNotice('', 'info');
            if (textarea) textarea.focus();
        });
    }

    if (composer) {
        composer.addEventListener('submit', function (event) {
            event.preventDefault();
            if (isSending || !textarea) return;
            var message = textarea.value.trim();
            if (!message) {
                textarea.focus();
                return;
            }

            var identity = getIdentity();
            setSending(true);
            setNotice('', 'info');
            request('send', {
                message: message,
                guest_name: identity.name,
                guest_email: identity.email
            }).then(function (result) {
                if (window.VynxSounds && typeof window.VynxSounds.playSend === 'function') {
                    window.VynxSounds.playSend();
                }
                if (result.ticket_id && result.ticket_id !== ticketId) {
                    ticketId = Number(result.ticket_id);
                    writeStorage(ticketKey, ticketId);
                }
                appendReply(result.reply);
                setNotice(result.msg || 'Tin nhắn đã được gửi.', 'success');
                markConversationSeen();
                updateTicketLink();
                textarea.value = '';
                textarea.style.height = '';
                window.setTimeout(function () {
                    if (notice && notice.dataset.type === 'success') setNotice('', 'info');
                }, 1800);
            }).catch(function (error) {
                setNotice(error.message || 'Không gửi được tin nhắn. Vui lòng thử lại.', 'error');
            }).finally(function () {
                setSending(false);
                textarea.focus();
            });
        });
    }

    if (textarea) {
        textarea.addEventListener('input', function () {
            textarea.style.height = 'auto';
            textarea.style.height = Math.min(textarea.scrollHeight, 116) + 'px';
        });
        textarea.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' && !event.shiftKey) {
                event.preventDefault();
                if (typeof composer.requestSubmit === 'function') composer.requestSubmit();
                else sendButton.click();
            }
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && isOpen) closeChat();
        if (event.key === 'Tab' && isOpen && dialog) {
            var focusable = dialog.querySelectorAll('button:not([disabled]), a[href]:not([hidden]), input:not([disabled]), textarea:not([disabled])');
            if (!focusable.length) return;
            var first = focusable[0];
            var last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) fetchUnreadReplies();
    });

    window.addEventListener('pagehide', function () {
        stopPolling();
        if (unreadPollTimer) window.clearInterval(unreadPollTimer);
    }, { once: true });

    startUnreadPolling();
}());
