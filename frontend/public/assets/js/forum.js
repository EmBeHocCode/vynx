(function () {
    'use strict';

    var root = document.querySelector('[data-forum-root]');
    if (!root) return;

    var apiUrl = root.dataset.api;
    var csrfToken = root.dataset.csrf;
    var currentUserId = String(root.dataset.userId || '0');
    var initialNotificationId = Number(root.dataset.initialNotificationId || 0);
    var notificationList = document.querySelector('[data-forum-notification-list]');
    var liveStatus = document.querySelector('[data-forum-live-status]');
    var chatMessages = document.querySelector('[data-forum-chat-messages]');
    var conversationList = document.querySelector('[data-forum-conversation-list]');
    var conversationId = Number(chatMessages ? chatMessages.dataset.conversationId : 0) || 0;
    var lastMessageId = Number(chatMessages ? chatMessages.dataset.lastMessageId : 0) || 0;
    var knownNotificationIds = {};
    var syncTimer = null;
    var syncInFlight = false;

    if (notificationList) {
        notificationList.querySelectorAll('[data-notification-id]').forEach(function (item) {
            knownNotificationIds[Number(item.dataset.notificationId)] = true;
        });
    }

    function showFeedback(message, type) {
        if (typeof showMessage === 'function') {
            showMessage(message, type || 'info');
            return;
        }
        window.alert(message);
    }

    function playSendSound() {
        if (window.VynxSounds && typeof window.VynxSounds.playSend === 'function') {
            window.VynxSounds.playSend();
        }
    }

    function playNotificationOnce(notificationId) {
        notificationId = Number(notificationId) || 0;
        if (!notificationId) return;
        if (window.VynxSounds && typeof window.VynxSounds.playNotificationOnce === 'function') {
            window.VynxSounds.playNotificationOnce(notificationId, currentUserId);
            return;
        }
        var storageKey = 'vynx-last-notification-sound-id-' + currentUserId;
        var lastSoundedId = 0;
        try {
            lastSoundedId = Number(window.localStorage.getItem(storageKey)) || 0;
        } catch (error) {
            // Tiếp tục với bộ nhớ của trang nếu localStorage bị chặn.
        }
        if (notificationId <= lastSoundedId) return;

        try {
            window.localStorage.setItem(storageKey, String(notificationId));
        } catch (error) {
            // Âm thanh vẫn phát được dù trình duyệt chặn localStorage.
        }
        if (window.VynxSounds && typeof window.VynxSounds.playNotification === 'function') {
            window.VynxSounds.playNotification();
        }
    }

    function reloadAfterSend(message) {
        playSendSound();
        showFeedback(message || 'Đã gửi thành công.', 'success');
        window.setTimeout(function () {
            window.location.reload();
        }, 650);
    }

    function createNotificationItem(item) {
        var link = document.createElement('a');
        link.className = 'forum-notification' + (item.is_read ? '' : ' is-unread');
        link.href = item.url || '#';
        link.dataset.notificationId = String(item.id || 0);

        var icon = document.createElement('i');
        icon.className = item.icon || 'ri-notification-3-line';
        icon.setAttribute('aria-hidden', 'true');

        var body = document.createElement('span');
        var title = document.createElement('strong');
        title.textContent = item.title || 'Thông báo mới';
        var message = document.createElement('small');
        message.textContent = item.message || '';
        var time = document.createElement('time');
        time.dateTime = item.created_at || '';
        time.textContent = item.created_label || '';

        body.appendChild(title);
        body.appendChild(message);
        body.appendChild(time);
        link.appendChild(icon);
        link.appendChild(body);
        return link;
    }

    function renderNotifications(items) {
        if (!notificationList || !Array.isArray(items)) return;
        var newUnread = 0;
        items.forEach(function (item) {
            var itemId = Number(item.id) || 0;
            if (itemId && !item.is_read && !knownNotificationIds[itemId]) newUnread += 1;
        });

        notificationList.innerHTML = '';
        if (!items.length) {
            var empty = document.createElement('p');
            empty.className = 'forum-empty-compact';
            empty.textContent = 'Chưa có thông báo mới.';
            notificationList.appendChild(empty);
        } else {
            items.forEach(function (item) {
                notificationList.appendChild(createNotificationItem(item));
                knownNotificationIds[Number(item.id) || 0] = true;
            });
        }

        if (newUnread > 0 && liveStatus) {
            liveStatus.textContent = 'Có ' + newUnread + ' thông báo mới.';
        }
    }

    function appendChatMessage(message) {
        if (!chatMessages || !message || !message.id) return false;
        var messageId = Number(message.id) || 0;
        if (!messageId || chatMessages.querySelector('[data-message-id="' + messageId + '"]')) return false;

        var empty = chatMessages.querySelector('.forum-empty-compact');
        if (empty) empty.remove();

        var row = document.createElement('div');
        row.className = 'forum-chat-message' + (message.is_mine ? ' is-mine' : '');
        row.dataset.messageId = String(messageId);
        var sender = document.createElement('strong');
        sender.textContent = message.sender_name || 'Thành viên Vynx';
        var content = document.createElement('p');
        content.textContent = message.message || '';
        var time = document.createElement('time');
        time.dateTime = message.created_at || '';
        time.textContent = message.created_label || '';
        row.appendChild(sender);
        row.appendChild(content);
        row.appendChild(time);
        chatMessages.appendChild(row);

        lastMessageId = Math.max(lastMessageId, messageId);
        chatMessages.dataset.lastMessageId = String(lastMessageId);
        chatMessages.scrollTop = chatMessages.scrollHeight;
        return true;
    }

    function renderConversations(items) {
        if (!conversationList || !Array.isArray(items)) return;
        conversationList.innerHTML = '';
        items.forEach(function (item) {
            var link = document.createElement('a');
            link.href = '/forum?conversation=' + Number(item.id) + '#forum-chat';
            link.dataset.conversationId = String(Number(item.id) || 0);
            if (item.is_active) link.classList.add('is-active');
            var name = document.createElement('span');
            name.textContent = item.name || 'Thành viên Vynx';
            link.appendChild(name);
            if (Number(item.unread_count) > 0) {
                var badge = document.createElement('b');
                badge.textContent = String(item.unread_count);
                link.appendChild(badge);
            }
            conversationList.appendChild(link);
        });
    }

    function syncForum() {
        if (document.hidden || syncInFlight) return;
        syncInFlight = true;
        request('sync', {
            conversation_id: conversationId,
            last_message_id: lastMessageId
        }).then(function (data) {
            renderNotifications(data.notifications || []);
            renderConversations(data.conversations || []);

            if (Number(data.conversation_id) > 0) {
                conversationId = Number(data.conversation_id);
                if (chatMessages) chatMessages.dataset.conversationId = String(conversationId);
                document.querySelectorAll('[data-forum-chat-form] input[name="conversation_id"]').forEach(function (input) {
                    input.value = String(conversationId);
                });
            }

            var incomingMessages = 0;
            (data.messages || []).forEach(function (message) {
                if (appendChatMessage(message) && !message.is_mine) incomingMessages += 1;
            });
            if (incomingMessages > 0) {
                if (liveStatus) liveStatus.textContent = 'Có ' + incomingMessages + ' tin nhắn hỗ trợ mới.';
                playNotificationOnce(data.incoming_notification_id);
            }
        }).catch(function () {
            // Lỗi mạng tạm thời sẽ được thử lại ở chu kỳ kế tiếp.
        }).finally(function () {
            syncInFlight = false;
        });
    }

    function request(action, values) {
        var body = new URLSearchParams();
        body.set('action', action);
        body.set('csrf_token', csrfToken);
        Object.keys(values || {}).forEach(function (key) {
            if (values[key] !== undefined && values[key] !== null) body.set(key, values[key]);
        });

        return fetch(apiUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
            body: body.toString(),
            credentials: 'same-origin'
        }).then(function (response) {
            return response.json().catch(function () {
                throw new Error('Phản hồi từ máy chủ không hợp lệ.');
            });
        }).then(function (data) {
            if (data.status !== 'success') throw new Error(data.msg || 'Không thể hoàn thành thao tác.');
            return data;
        });
    }

    function formValues(form) {
        var values = {};
        new FormData(form).forEach(function (value, key) { values[key] = value; });
        return values;
    }

    function beginFormSubmit(form) {
        if (!form || form.dataset.submitting === '1') return false;
        form.dataset.submitting = '1';
        var submit = form.querySelector('[type="submit"]');
        if (submit) submit.disabled = true;
        return true;
    }

    function endFormSubmit(form) {
        if (!form) return;
        form.dataset.submitting = '0';
        var submit = form.querySelector('[type="submit"]');
        if (submit) submit.disabled = false;
    }

    document.querySelectorAll('[data-forum-composer-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var composer = document.querySelector('[data-forum-composer]');
            if (!composer) return;
            composer.hidden = false;
            composer.querySelector('input[name="title"]').focus();
        });
    });
    document.querySelectorAll('[data-forum-composer-cancel]').forEach(function (button) {
        button.addEventListener('click', function () {
            var composer = button.closest('[data-forum-composer]');
            if (composer) composer.hidden = true;
        });
    });

    var composer = document.querySelector('[data-forum-composer]');
    if (composer) {
        composer.addEventListener('submit', function (event) {
            event.preventDefault();
            if (!beginFormSubmit(composer)) return;
            request('create_post', formValues(composer)).then(function (data) {
                window.location.href = data.redirect;
            }).catch(function (error) {
                showFeedback(error.message, 'error');
                endFormSubmit(composer);
            });
        });
    }

    document.addEventListener('click', function (event) {
        var reactionButton = event.target.closest('[data-reaction]');
        if (reactionButton) {
            var group = reactionButton.closest('[data-reaction-target]');
            reactionButton.disabled = true;
            request('reaction', {
                target_type: group.dataset.reactionTarget,
                target_id: group.dataset.reactionId,
                reaction_type: reactionButton.dataset.reaction,
                emoji_value: reactionButton.dataset.emoji || ''
            }).then(function (data) {
                group.querySelectorAll('[data-reaction]').forEach(function (button) {
                    button.classList.toggle('is-active', button.dataset.reaction === data.active_reaction && (data.active_reaction !== 'emoji' || button.dataset.emoji === data.emoji_value));
                });
                ['like', 'dislike'].forEach(function (type) {
                    var counter = group.querySelector('[data-count="' + type + '"]');
                    if (counter) counter.textContent = data.counts[type];
                });
            }).catch(function (error) {
                showFeedback(error.message, 'error');
            }).finally(function () {
                reactionButton.disabled = false;
            });
            return;
        }

        var replyToggle = event.target.closest('[data-reply-toggle]');
        if (replyToggle) {
            var replyForm = replyToggle.closest('.forum-comment-content').querySelector('[data-forum-reply-form]');
            replyForm.hidden = false;
            replyForm.querySelector('textarea').focus();
            return;
        }
        var replyCancel = event.target.closest('[data-reply-cancel]');
        if (replyCancel) {
            replyCancel.closest('[data-forum-reply-form]').hidden = true;
            return;
        }

        var deleteButton = event.target.closest('[data-comment-delete]');
        if (deleteButton && window.confirm('Xóa bình luận này?')) {
            request('delete_comment', { comment_id: deleteButton.dataset.commentDelete }).then(function (data) {
                showFeedback(data.msg, 'success');
                window.location.reload();
            }).catch(function (error) { showFeedback(error.message, 'error'); });
            return;
        }

        var statusButton = event.target.closest('[data-post-status]');
        if (statusButton) {
            request('set_post_status', { post_id: statusButton.dataset.postId, status: statusButton.dataset.postStatus }).then(function () {
                window.location.reload();
            }).catch(function (error) { showFeedback(error.message, 'error'); });
            return;
        }

        var pinButton = event.target.closest('[data-post-pin]');
        if (pinButton) {
            request('toggle_pin', { post_id: pinButton.dataset.postId }).then(function () {
                window.location.reload();
            }).catch(function (error) { showFeedback(error.message, 'error'); });
        }
    });

    document.querySelectorAll('[data-forum-comment-form]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            if (!beginFormSubmit(form)) return;
            request('comment', formValues(form)).then(function (data) {
                reloadAfterSend(data.msg);
            }).catch(function (error) {
                showFeedback(error.message, 'error');
                endFormSubmit(form);
            });
        });
    });
    document.querySelectorAll('[data-forum-reply-form]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            if (!beginFormSubmit(form)) return;
            request('reply', formValues(form)).then(function (data) {
                reloadAfterSend(data.msg);
            }).catch(function (error) {
                showFeedback(error.message, 'error');
                endFormSubmit(form);
            });
        });
    });

    document.querySelectorAll('[data-forum-chat-form]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            if (!beginFormSubmit(form)) return;
            request('chat', formValues(form)).then(function (data) {
                if (Number(data.conversation_id) > 0) conversationId = Number(data.conversation_id);
                playSendSound();
                appendChatMessage(data.message);
                showFeedback(data.msg || 'Tin nhắn đã được gửi.', 'success');
                form.reset();
                var conversationInput = form.querySelector('input[name="conversation_id"]');
                if (conversationInput) conversationInput.value = String(conversationId);
                var textarea = form.querySelector('textarea');
                if (textarea) textarea.focus();
                syncForum();
            }).catch(function (error) {
                showFeedback(error.message, 'error');
            }).finally(function () {
                endFormSubmit(form);
            });
        });
    });

    document.querySelectorAll('[data-forum-read-notifications]').forEach(function (button) {
        button.addEventListener('click', function () {
            request('mark_notifications_read', {}).then(function () {
                document.querySelectorAll('.forum-notification.is-unread').forEach(function (item) { item.classList.remove('is-unread'); });
                showFeedback('Đã đánh dấu thông báo là đã đọc.', 'success');
                syncForum();
            }).catch(function (error) { showFeedback(error.message, 'error'); });
        });
    });

    var messages = document.querySelector('[data-forum-chat-messages]');
    if (messages) messages.scrollTop = messages.scrollHeight;

    syncTimer = window.setInterval(syncForum, 5000);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) syncForum();
    });
    window.addEventListener('pagehide', function () {
        if (syncTimer) window.clearInterval(syncTimer);
    }, { once: true });
    window.addEventListener('load', function () {
        playNotificationOnce(initialNotificationId);
    }, { once: true });
}());
