/*
 * VYNX-FEATURE: CHAT_RENDERING | Renderer hội thoại và Markdown
 * Lưu ý: Hiển thị textContent là lớp riêng với logic tạo câu trả lời.
 */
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
    var completion = widget.querySelector('[data-support-chat-completion]');
    var continueButton = widget.querySelector('[data-support-chat-continue]');
    var endButton = widget.querySelector('[data-support-chat-end]');
    var identityName = identityForm ? identityForm.querySelector('[name="guest_name"]') : null;
    var identityEmail = identityForm ? identityForm.querySelector('[name="guest_email"]') : null;
    var guestTokenKey = 'vynx-support-guest-token';
    var ticketKey = 'vynx-support-ticket-id';
    var identityKey = 'vynx-support-guest-identity';
    var sessionKey = 'vynx-support-session-v2:' + new URL(config.endpoint, window.location.href || window.location.origin).pathname;
    var ownerKey = config.isAuthenticated ? 'user:' + String(config.userId || 0) : 'guest';
    var temporaryVisit = restoreTemporaryVisit();
    var guestToken = temporaryVisit ? temporaryVisit.guestToken : createGuestToken();
    var visitToken = temporaryVisit ? temporaryVisit.visitToken : createGuestToken();
    var seenReplyKey = 'vynx-support-last-seen-reply-id-' + (config.isAuthenticated
        ? 'user-' + String(config.userId || 0)
        : 'guest-' + guestToken.slice(0, 12)) + '-' + visitToken.slice(0, 16);
    var notifiedReplyKey = seenReplyKey.replace('last-seen', 'last-notified');
    var ticketId = 0;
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
    var isEnding = false;
    var leaving = false;
    var generation = 0;
    var readyPromise = null;
    var supportProfile = null;
    var aiNavigation = false;
    var supportTitle = widget.querySelector('[data-support-chat-title]');
    var supportAvatar = widget.querySelector('[data-support-chat-avatar]');
    var supportBrand = widget.querySelector('.landing-support-chat-brand');
    var supportDescription = widget.querySelector('[data-support-chat-description]');
    var typingLine = widget.querySelector('[data-support-chat-typing]');
    var peerDeliveredId = 0;
    var peerSeenId = 0;
    var peerTyping = false;
    var aiReplyPending = false;
    var lastTypingSentAt = 0;
    var presenceInFlight = false;
    var currentMode = '';
    var typingClearTimer = null;

    function updateTyping() {
        var label = typingLine ? typingLine.querySelector('span') : null;
        if (label) label.hidden = !((peerTyping || (aiReplyPending && currentMode === 'ai')) && !(completion && !completion.hidden));
    }

    function updateChatState(state) {
        if (!state || !state.available) return;
        peerDeliveredId = Math.max(peerDeliveredId, Number(state.delivered_id) || 0);
        peerSeenId = Math.max(peerSeenId, Number(state.seen_id) || 0);
        peerTyping = state.typing === true;
        if (typingClearTimer) window.clearTimeout(typingClearTimer);
        if (peerTyping) typingClearTimer = window.setTimeout(function () { peerTyping = false; updateTyping(); }, 8000);
        Object.keys(renderedReplyIds).forEach(function (id) {
            var receipt = renderedReplyIds[id].receipt;
            if (!receipt) return;
            var status = Number(id) <= peerSeenId ? 'seen' : (Number(id) <= peerDeliveredId ? 'delivered' : 'sent');
            receipt.dataset.state = status;
            receipt.textContent = {sent: 'Đã gửi', delivered: 'Đã nhận', seen: 'Đã xem'}[status];
        });
        updateTyping();
    }

    function visiblePeerId() {
        if (!isOpen || document.hidden || !document.hasFocus() || conversation.hidden) return 0;
        var bounds = messages.getBoundingClientRect();
        var seen = 0;
        messages.querySelectorAll('.landing-support-message.is-peer').forEach(function (row) {
            var box = row.getBoundingClientRect();
            if (box.top < bounds.bottom && box.bottom > bounds.top) seen = Math.max(seen, Number(row.dataset.replyId) || 0);
        });
        return seen;
    }

    function presencePayload(typing) {
        return {delivered_id: String(lastReplyId), seen_id: String(visiblePeerId()), typing: typing ? '1' : '0'};
    }

    function sendPresence(typing) {
        if (!ticketId || leaving || isEnding || presenceInFlight) return;
        presenceInFlight = true;
        request('presence', presencePayload(typing)).catch(function () {}).finally(function () { presenceInFlight = false; });
    }

    // Phiên bản cũ từng lưu thông tin liên hệ và dùng chung ticket giữa các tài khoản.
    [guestTokenKey, ticketKey, identityKey].forEach(removeStorage);

    function restoreTemporaryVisit() {
        try {
            var saved = JSON.parse(window.sessionStorage.getItem(sessionKey) || 'null');
            if (saved && saved.version === 2 && saved.owner === ownerKey &&
                /^[a-f0-9]{64}$/.test(saved.visitToken) && /^[a-f0-9]{64}$/.test(saved.guestToken)) return saved;
            window.sessionStorage.removeItem(sessionKey);
        } catch (error) { /* Storage can be disabled; the current page still works. */ }
        return null;
    }

    function rememberTemporaryVisit() {
        if (!readyPromise && !ticketId && !initialized && !isSending) return;
        try {
            // No message, draft, email or name is saved in browser storage.
            window.sessionStorage.setItem(sessionKey, JSON.stringify({version: 2, owner: ownerKey, visitToken: visitToken, guestToken: guestToken, hasConversation: Boolean(ticketId || isSending)}));
        } catch (error) { /* Keep in-memory operation when storage is blocked. */ }
    }

    function forgetTemporaryVisit() {
        try { window.sessionStorage.removeItem(sessionKey); } catch (error) {}
    }

    function retireVisit() {
        forgetTemporaryVisit();
        visitToken = createGuestToken();
        readyPromise = null;
        initialized = false;
    }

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
            // Khi bộ nhớ trình duyệt bị chặn, chat vẫn hoạt động trong trang hiện tại.
        }
    }

    function removeStorage(key) {
        try {
            window.localStorage.removeItem(key);
        } catch (error) {
            // Không cần xử lý thêm khi bộ nhớ trình duyệt bị chặn.
        }
    }

    function createGuestToken() {
        var bytes = new Uint8Array(32);
        if (window.crypto && window.crypto.getRandomValues) {
            window.crypto.getRandomValues(bytes);
        } else {
            return '';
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
        // Thông tin liên hệ chỉ giữ trong trang này, không lưu vào vùng bộ nhớ trình duyệt dùng chung.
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
        if (ticketId && isOpen && !document.hidden) {
            request('mark_read', presencePayload(false)).catch(function () {
                // Thông báo Console có thể thử lại khi mở chat hoặc lấy tin ở lần tiếp theo.
            });
        }
    }

    function updateTicketLink() {
        if (!ticketLink) return;
        ticketLink.hidden = !config.isAuthenticated || !ticketId;
        if (ticketLink.hidden) return;
        ticketLink.href = String(config.ticketBaseUrl || '/customer/ticket/view/') + ticketId;
        ticketLink.hidden = false;
    }

    function request(action, payload) {
        var requestGeneration = generation;
        var body = new URLSearchParams();
        body.set('action', action);
        body.set('csrf_token', config.csrfToken);
        body.set('guest_token', guestToken);
        body.set('visit_token', visitToken);
        if (ticketId) body.set('ticket_id', String(ticketId));

        Object.keys(payload || {}).forEach(function (key) {
            body.set(key, payload[key]);
        });

        return window.fetch(config.endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: body.toString(),
            signal: action === 'ai_reply' && window.AbortSignal && typeof window.AbortSignal.timeout === 'function' ? window.AbortSignal.timeout(75000) : undefined
        }).then(function (response) {
            if (!response.ok) throw new Error('HTTP ' + response.status);
            return response.json();
        }).then(function (result) {
            if (leaving || requestGeneration !== generation) {
                var stale = new Error('Phản hồi của hội thoại cũ.');
                stale.stale = true;
                throw stale;
            }
            if (!result || result.status !== 'success') {
                if (result && result.reset_chat) {
                    generation += 1;
                    clearConversation();
                    retireVisit();
                }
                throw new Error(result && result.msg ? result.msg : 'Không thể kết nối hỗ trợ.');
            }
            if (action !== 'end' && (Boolean(result.is_authenticated) !== Boolean(config.isAuthenticated) ||
                (config.isAuthenticated && Number(result.user_id) !== Number(config.userId)))) {
                generation += 1;
                clearConversation();
                retireVisit();
                throw new Error('Phiên đăng nhập đã thay đổi. Vui lòng tải lại trang.');
            }
            aiNavigation = result.ai_navigation === true || result.basjoo_trial === true;
            if (result.support_mode) updateSupportIdentity(result);
            updateChatState(result.chat_state);
            return result;
        });
    }

    function renderTrialLinks(element, message) {
        var pattern = /\[([^\]\r\n]{1,100})\]\((https:\/\/vynxcloud\.me\/[^\s)]+)\)/g;
        var cursor = 0;
        var match;
        while ((match = pattern.exec(message))) {
            var url;
            try { url = new URL(match[2]); } catch (error) { continue; }
            if (url.origin !== 'https://vynxcloud.me' || url.href !== match[2] ||
                /%|\.\.|\\/.test(match[2]) ||
                !/^\/(?:customer(?:\/|$)|policies(?:\/|$)|home$|login$|forgot-password$|hosting(?:\/|$)|cronjob$|vps$|register$|forum$|reviews$)/.test(url.pathname)) continue;
            element.appendChild(document.createTextNode(message.slice(cursor, match.index)));
            var link = document.createElement('a');
            link.textContent = match[1];
            link.href = url.href;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            element.appendChild(link);
            cursor = pattern.lastIndex;
        }
        element.appendChild(document.createTextNode(message.slice(cursor)));
    }

    function renderAvatar(avatar, profile) {
        if (!avatar) return;
        var avatarUrl = profile && profile.avatar_url ? resolveUrl(profile.avatar_url) : '';
        var frameUrl = avatarUrl && profile.frame_url ? resolveUrl(profile.frame_url) : '';
        var signature = JSON.stringify([avatarUrl, frameUrl]);
        // Giữ nguyên các node ảnh APNG không đổi qua những lần kiểm tra tin mới.
        if (avatar.dataset.identity === signature) return;
        avatar.dataset.identity = signature;
        avatar.innerHTML = '';
        avatar.classList.toggle('has-image', Boolean(avatarUrl));
        if (!avatarUrl) {
            avatar.innerHTML = '<i class="ri-customer-service-2-line" aria-hidden="true"></i>';
            return;
        }
        var image = document.createElement('img');
        image.src = avatarUrl;
        image.alt = '';
        avatar.appendChild(image);
        if (frameUrl) {
            var frame = document.createElement('img');
            frame.className = 'landing-support-message-frame';
            frame.src = frameUrl;
            frame.alt = '';
            frame.setAttribute('aria-hidden', 'true');
            avatar.appendChild(frame);
        }
    }

    function updateSupportIdentity(result) {
        currentMode = result.support_mode || currentMode;
        supportProfile = result.support_profile || null;
        var aiActive = result.support_mode === 'ai' && supportProfile;
        if (supportTitle) supportTitle.textContent = aiActive ? supportProfile.sender_name : 'Chat hỗ trợ Vynx';
        renderAvatar(supportAvatar, aiActive ? supportProfile : null);
        if (supportBrand) supportBrand.classList.toggle('has-image', Boolean(aiActive));
        if (supportDescription) supportDescription.textContent = result.support_mode === 'ai'
            ? (supportProfile ? 'Meow-AI hỗ trợ' : 'AI tạm thời chưa sẵn sàng')
            : 'Đội ngũ Vynx hỗ trợ';
        if (!supportProfile) return;
        Object.keys(renderedReplyIds).forEach(function (id) {
            var entry = renderedReplyIds[id];
            if (!entry.isAi || entry.userId !== Number(supportProfile.user_id)) return;
            entry.sender.textContent = supportProfile.sender_name;
            renderAvatar(entry.avatar, supportProfile);
        });
    }

    function clearConversation() {
        ticketId = 0;
        lastReplyId = 0;
        seenReplyId = 0;
        notifiedReplyId = 0;
        renderedReplyIds = {};
        peerDeliveredId = peerSeenId = 0;
        peerTyping = aiReplyPending = false;
        updateTyping();
        messages.querySelectorAll('.landing-support-message').forEach(function (row) { row.remove(); });
        [ticketKey, identityKey, seenReplyKey, notifiedReplyKey].forEach(removeStorage);
        if (textarea) textarea.value = '';
        if (ticketLink) { ticketLink.hidden = true; ticketLink.removeAttribute('href'); }
        setUnreadCount(0);
        showCompletion(false);
    }

    function showCompletion(show) {
        if (!completion) return;
        completion.hidden = !show;
        if (composer) composer.hidden = show;
        if (typingLine) typingLine.hidden = show;
        updateTyping();
        if (show && isOpen && continueButton) continueButton.focus();
    }

    function ensureReady() {
        if (!readyPromise) {
            readyPromise = request('bootstrap');
            rememberTemporaryVisit();
        }
        return readyPromise;
    }

    function endConversation() {
        if (isSending || isEnding) return;
        isEnding = true;
        generation += 1;
        stopPolling();
        if (continueButton) continueButton.disabled = true;
        if (endButton) endButton.disabled = true;
        request('end', {end_reason: 'user'}).then(function () {
            clearConversation();
            if (identityName) identityName.value = '';
            if (identityEmail) identityEmail.value = '';
            initialized = false;
            readyPromise = null;
            visitToken = createGuestToken();
            forgetTemporaryVisit();
            hideChat();
            if (window.VynxSounds && typeof window.VynxSounds.playFeedback === 'function') window.VynxSounds.playFeedback('success');
        }).catch(function (error) {
            if (!error.stale) setNotice(error.message, 'error');
            startPolling();
        }).finally(function () {
            isEnding = false;
            if (continueButton) continueButton.disabled = false;
            if (endButton) endButton.disabled = false;
        });
    }

    function appendReply(reply) {
        if (!reply || !reply.id || renderedReplyIds[reply.id]) return;
        lastReplyId = Math.max(lastReplyId, Number(reply.id));
        var profile = reply.is_ai && supportProfile && Number(reply.user_id) === Number(supportProfile.user_id) ? supportProfile : reply;

        var row = document.createElement('div');
        row.className = 'landing-support-message ' + (reply.is_own ? 'is-own' : 'is-peer');
        row.dataset.replyId = String(reply.id);

        var avatar = null;
        if (!reply.is_own) {
            avatar = document.createElement('span');
            avatar.className = 'landing-support-message-avatar';
            renderAvatar(avatar, profile);
            row.appendChild(avatar);
        }

        var bubble = document.createElement('div');
        bubble.className = 'landing-support-message-bubble';
        var meta = document.createElement('div');
        meta.className = 'landing-support-message-meta';
        var sender = document.createElement('strong');
        sender.textContent = reply.is_own ? 'Bạn' : (profile.sender_name || 'Hỗ trợ Vynx');
        var time = document.createElement('span');
        time.textContent = reply.created_at_label || '';
        meta.appendChild(sender);
        meta.appendChild(time);
        var receipt = null;
        var content = document.createElement('div');
        content.className = 'landing-support-message-content';
        renderedReplyIds[reply.id] = { sender: sender, avatar: avatar, isAi: !reply.is_own && Boolean(reply.is_ai), userId: Number(reply.user_id), receipt: null };
        var text = document.createElement('div');
        /* VYNX-FEATURE: CHAT_RENDERING
         * Lớp hiển thị chat hỗ trợ nhận câu PHP/model như văn bản, không tự thực thi HTML.
         */
        if (aiNavigation && reply.is_ai && !reply.is_own) renderTrialLinks(text, String(reply.message || ''));
        else text.textContent = reply.message || '';
        bubble.appendChild(meta);
        bubble.appendChild(text);
        content.appendChild(bubble);
        if (reply.is_own) {
            receipt = document.createElement('div');
            receipt.className = 'landing-support-message-receipt';
            receipt.dataset.state = 'sent';
            receipt.textContent = 'Đã gửi';
            content.appendChild(receipt);
            renderedReplyIds[reply.id].receipt = receipt;
        }
        row.appendChild(content);
        messages.appendChild(row);
        updateChatState({available: true, delivered_id: peerDeliveredId, seen_id: peerSeenId, typing: peerTyping});
        messages.scrollTop = messages.scrollHeight;
    }

    function syncResult(result, reset) {
        if (result.ended) {
            clearConversation();
            retireVisit();
            setNotice('Hội thoại đã kết thúc. Mở chat để bắt đầu cuộc trò chuyện mới.', 'info');
            return;
        }
        if (!result.ticket_id && ticketId) clearConversation();
        if (result.ticket_id) {
            ticketId = Number(result.ticket_id);
            rememberTemporaryVisit();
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
            showCompletion(true);
        } else {
            setNotice('', 'info');
        }
    }

    function syncUnreadResult(result) {
        if (result.ended || (!result.ticket_id && ticketId)) {
            clearConversation();
            if (result.ended) retireVisit();
            return;
        }
        if (result.ticket_id) {
            ticketId = Number(result.ticket_id);
            rememberTemporaryVisit();
            updateTicketLink();
        }

        notifyIncomingReplies(result.replies || []);
        var unreadCount = (result.replies || []).filter(function (reply) {
            return !reply.is_own && Number(reply.id) > seenReplyId;
        }).length;
        setUnreadCount(unreadCount);
        if (result.ticket_status === 'closed') showCompletion(true);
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
        return ensureReady().then(function () { return request('bootstrap'); }).then(function (result) {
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
            if (error.stale) return;
            readyPromise = null;
            initialized = false;
            setView(config.isAuthenticated ? 'conversation' : 'identity');
            setNotice(error.message || 'Không thể tải chat hỗ trợ.', 'error');
        });
    }

    function fetchReplies() {
        if (!isOpen || document.hidden || !ticketId || isEnding || leaving) return;
        request('fetch', Object.assign({ last_id: String(lastReplyId), mark_read: '1' }, presencePayload(Boolean(textarea && textarea.value.trim() && document.hasFocus())))).then(function (result) {
            notifyIncomingReplies(result.replies || []);
            syncResult(result, false);
            markConversationSeen();
        }).catch(function () {
            // Không hiện lỗi liên tục khi hỏi tin thất bại; chu kỳ kế tiếp sẽ tự thử lại.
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
        if (isOpen || document.hidden || !ticketId || isEnding || leaving) return;
        request('fetch', { last_id: String(seenReplyId), delivered_id: String(lastReplyId), seen_id: '0', typing: '0' }).then(function (result) {
            syncUnreadResult(result);
            // Closed widget can receive messages, but cannot mark them seen.
            var received = (result.replies || []).reduce(function (id, reply) { return Math.max(id, Number(reply.id) || 0); }, lastReplyId);
            if (received > lastReplyId) {
                request('presence', {delivered_id: String(received), seen_id: '0', typing: '0'}).catch(function () {});
            }
        }).catch(function () {
            // Không làm phiền người xem landing trong lúc chờ chu kỳ hỏi tin kế tiếp thử lại.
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
        if (isSending || isEnding) return;
        if (ticketId) {
            showCompletion(true);
            return;
        }
        hideChat();
    }

    function hideChat() {
        sendPresence(false);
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
    if (endButton) endButton.addEventListener('click', endConversation);
    if (continueButton) continueButton.addEventListener('click', function () {
        if (isEnding || isSending) return;
        continueButton.disabled = true;
        request('continue').then(function (result) {
            syncResult(result, true);
            if (!result.ended) {
                showCompletion(false);
                setNotice('', 'info');
                textarea.focus();
                startPolling();
            }
        }).catch(function (error) {
            if (!error.stale) setNotice(error.message, 'error');
        }).finally(function () { continueButton.disabled = false; });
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
            if (isSending || isEnding || leaving || !textarea || (completion && !completion.hidden)) return;
            var message = textarea.value.trim();
            if (!message) {
                textarea.focus();
                return;
            }

            var identity = getIdentity();
            setSending(true);
            setNotice('', 'info');
            ensureReady().then(function () { return request('send', {
                message: message,
                guest_name: identity.name,
                guest_email: identity.email
            }); }).then(function (result) {
                if (result.ended) { syncResult(result, true); return; }
                if (window.VynxSounds && typeof window.VynxSounds.playSend === 'function') {
                    window.VynxSounds.playSend();
                }
                if (result.ticket_id && result.ticket_id !== ticketId) {
                    ticketId = Number(result.ticket_id);
                    rememberTemporaryVisit();
                }
                appendReply(result.reply);
                setNotice('', 'info');
                markConversationSeen();
                updateTicketLink();
                textarea.value = '';
                textarea.style.height = '';
                window.setTimeout(function () {
                    if (notice && notice.dataset.type === 'success') setNotice('', 'info');
                }, 1800);
                if (result.ai_request_id) {
                    aiReplyPending = true;
                    updateTyping();
                    return request('ai_reply', {reply_id: String(result.ai_request_id)}).then(function (ai) {
                        if (ai.ended) { syncResult(ai, true); return; }
                        (ai.replies || []).forEach(appendReply);
                        markConversationSeen();
                        setNotice(ai.ai_unavailable ? 'AI tạm thời chưa phản hồi. Tin nhắn đã được lưu để đội ngũ Vynx hỗ trợ.' : '', ai.ai_unavailable ? 'info' : 'success');
                    }).catch(function (error) {
                        if (!error.stale) setNotice('Tin nhắn đã gửi. AI chưa phản hồi, đội ngũ Vynx sẽ hỗ trợ tiếp.', 'info');
                    }).finally(function () { aiReplyPending = false; updateTyping(); });
                }
            }).catch(function (error) {
                if (error.stale) return;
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
            if (!textarea.value.trim() || Date.now() - lastTypingSentAt >= 2000) {
                lastTypingSentAt = Date.now();
                sendPresence(Boolean(textarea.value.trim()));
            }
        });
        textarea.addEventListener('blur', function () { sendPresence(false); });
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
            var focusable = Array.prototype.filter.call(dialog.querySelectorAll('button:not([disabled]), a[href]:not([hidden]), input:not([disabled]), textarea:not([disabled])'), function (element) { return element.getClientRects().length > 0; });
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
        if (!document.hidden) { fetchUnreadReplies(); fetchReplies(); }
        else sendPresence(false);
    });
    if (messages) messages.addEventListener('scroll', function () { sendPresence(false); }, {passive: true});
    window.addEventListener('focus', function () { if (isOpen) sendPresence(false); });

    window.addEventListener('pagehide', function () {
        rememberTemporaryVisit();
        leaving = true;
        generation += 1;
        stopPolling();
        if (unreadPollTimer) window.clearInterval(unreadPollTimer);
        if (typingClearTimer) window.clearTimeout(typingClearTimer);
        // Navigation/reload is not consent to delete the conversation.
    }, { once: true });

    window.addEventListener('pageshow', function (event) {
        if (event.persisted) window.location.reload();
    });

    startUnreadPolling();
    if (temporaryVisit && temporaryVisit.hasConversation) {
        ensureReady().then(function (result) { syncUnreadResult(result); }).catch(function (error) {
            if (!error.stale) { readyPromise = null; if (error.message) setNotice(error.message, 'info'); }
        });
    }
}());
