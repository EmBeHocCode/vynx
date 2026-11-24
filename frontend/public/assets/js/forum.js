(function () {
    'use strict';

    var root = document.querySelector('[data-forum-root]');
    if (!root) return;

    var apiUrl = resolveUrl(root.dataset.api || '');
    var csrfToken = root.dataset.csrf;
    var currentUserId = String(root.dataset.userId || '0');
    var currentPostId = Number(root.dataset.postId || 0);
    var lastCommentId = Number(root.dataset.lastCommentId || 0);
    var initialNotificationId = Number(root.dataset.initialNotificationId || 0);
    var notificationList = document.querySelector('[data-forum-notification-list]');
    var liveStatus = document.querySelector('[data-forum-live-status]');
    var chatMessages = document.querySelector('[data-forum-chat-messages]');
    var conversationList = document.querySelector('[data-forum-conversation-list]');
    var commentList = document.querySelector('[data-forum-comment-list]');
    var commentCount = document.querySelector('[data-forum-comment-count]');
    var conversationId = Number(chatMessages ? chatMessages.dataset.conversationId : 0) || 0;
    var lastMessageId = Number(chatMessages ? chatMessages.dataset.lastMessageId : 0) || 0;
    var knownNotificationIds = {};
    var syncTimer = null;
    var syncInFlight = false;
    var lifecycle = new AbortController();
    window.VynxAccount?.onLeave(function () { lifecycle.abort(); if (syncTimer) clearInterval(syncTimer); });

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

    function resolveUrl(path) {
        if (typeof window.vynxUrl === 'function') {
            return window.vynxUrl(path);
        }
        return path;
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
        var sender = document.createElement('a');
        sender.className = 'forum-profile-link';
        sender.href = profileUrl(message.sender_id);
        sender.innerHTML = '<strong>' + escapeHtml(message.sender_name || 'Thành viên Vynx') + '</strong>';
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
            link.href = resolveUrl('/forum?conversation=' + Number(item.id) + '#forum-chat');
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

    function escapeHtml(value) {
        return String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function profileUrl(userId) {
        var id = Number(userId) || 0;
        if (id > 0 && String(id) === currentUserId) {
            return resolveUrl('/customer/profile');
        }
        return resolveUrl('/user/' + id);
    }

    function isCommentDescendant(commentElement, ancestorId) {
        var parentId = Number(commentElement.dataset.parentId || 0);
        var remainingDepth = 20;
        while (parentId > 0 && remainingDepth > 0) {
            if (parentId === ancestorId) return true;
            var parent = commentList.querySelector('[data-comment-id="' + parentId + '"]');
            if (!parent) return false;
            parentId = Number(parent.dataset.parentId || 0);
            remainingDepth -= 1;
        }
        return false;
    }

    function appendForumComment(comment) {
        if (!commentList || !comment || !comment.id) return false;
        var commentId = Number(comment.id) || 0;
        if (!commentId || commentList.querySelector('[data-comment-id="' + commentId + '"]')) return false;

        var parentId = Number(comment.parent_id || 0);
        var parent = parentId > 0 ? commentList.querySelector('[data-comment-id="' + parentId + '"]') : null;
        var parentDepth = parent ? Number(parent.style.getPropertyValue('--comment-depth') || 0) : -1;
        var depth = parent ? Math.min(3, parentDepth + 1) : 0;
        var article = document.createElement('article');
        article.className = 'forum-comment' + (depth > 0 ? ' is-reply' : '');
        article.dataset.commentId = String(commentId);
        article.dataset.parentId = String(parentId);
        article.style.setProperty('--comment-depth', String(depth));

        var avatar = '<img src="' + escapeHtml(comment.avatar_url) + '" alt="">';
        if (comment.frame_url) {
            avatar += '<img class="forum-avatar-frame" src="' + escapeHtml(comment.frame_url) + '" alt="" aria-hidden="true">';
        }
        var adminLabel = comment.level === 'admin' ? '<b class="forum-admin-label">Admin</b>' : '';
        var content = '';
        if (Number(comment.is_deleted) === 1) {
            content = '<p class="forum-deleted-text">Bình luận này đã được xóa.</p>';
        } else {
            var deleteButton = comment.can_delete
                ? '<button type="button" data-comment-delete="' + commentId + '"><i class="ri-delete-bin-line"></i> Xóa</button>'
                : '';
            content =
                '<p>' + escapeHtml(comment.content).replace(/\n/g, '<br>') + '</p>' +
                '<div class="forum-comment-actions">' +
                    '<div class="forum-reaction-group" data-reaction-target="comment" data-reaction-id="' + commentId + '">' +
                        '<button type="button" data-reaction="like" class="' + (comment.current_reaction === 'like' ? 'is-active' : '') + '"><i class="ri-thumb-up-line"></i><span data-count="like">' + Number(comment.like_count || 0) + '</span></button>' +
                        '<button type="button" data-reaction="dislike" class="' + (comment.current_reaction === 'dislike' ? 'is-active' : '') + '"><i class="ri-thumb-down-line"></i><span data-count="dislike">' + Number(comment.dislike_count || 0) + '</span></button>' +
                    '</div>' +
                    '<button type="button" data-reply-toggle><i class="ri-reply-line"></i> Trả lời</button>' + deleteButton +
                '</div>' +
                '<form class="forum-reply-form" data-forum-reply-form hidden>' +
                    '<input type="hidden" name="post_id" value="' + Number(comment.post_id || currentPostId) + '">' +
                    '<input type="hidden" name="parent_id" value="' + commentId + '">' +
                    '<textarea name="content" rows="2" maxlength="5000" required placeholder="Trả lời ' + escapeHtml(comment.author_display) + '..."></textarea>' +
                    '<div><button type="button" class="forum-button" data-reply-cancel>Hủy</button><button type="submit" class="forum-button forum-button-primary">Gửi trả lời</button></div>' +
                '</form>';
        }

        article.innerHTML =
            '<a class="forum-avatar forum-avatar-sm forum-profile-link' + (comment.frame_url ? ' has-avatar-frame' : '') + '" href="' + escapeHtml(profileUrl(comment.user_id)) + '">' + avatar + '</a>' +
            '<div class="forum-comment-content">' +
                '<div class="forum-comment-head"><span><a class="forum-profile-link" href="' + escapeHtml(profileUrl(comment.user_id)) + '"><strong>' + escapeHtml(comment.author_display) + '</strong></a>' + adminLabel + '</span>' +
                '<time datetime="' + escapeHtml(comment.created_at) + '">' + escapeHtml(comment.time_label) + '</time></div>' +
                content +
            '</div>';

        commentList.querySelector('.forum-empty-state')?.remove();
        if (parent) {
            var insertionPoint = parent;
            var candidate = parent.nextElementSibling;
            while (candidate && candidate.matches('.forum-comment') && isCommentDescendant(candidate, parentId)) {
                insertionPoint = candidate;
                candidate = candidate.nextElementSibling;
            }
            insertionPoint.insertAdjacentElement('afterend', article);
        } else {
            commentList.appendChild(article);
        }

        lastCommentId = Math.max(lastCommentId, commentId);
        root.dataset.lastCommentId = String(lastCommentId);
        var replyForm = article.querySelector('[data-forum-reply-form]');
        if (replyForm) bindReplyForm(replyForm);
        return true;
    }

    function syncForum() {
        if (document.hidden || syncInFlight) return;
        syncInFlight = true;
        request('sync', {
            conversation_id: conversationId,
            last_message_id: lastMessageId,
            post_id: currentPostId,
            last_comment_id: lastCommentId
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

            var incomingComments = 0;
            (data.comments || []).forEach(function (comment) {
                if (appendForumComment(comment) && !comment.is_mine) incomingComments += 1;
            });
            if (commentCount && data.comment_count !== null && data.comment_count !== undefined) {
                commentCount.textContent = Number(data.comment_count) + ' bình luận';
            }
            if (incomingComments > 0) {
                if (liveStatus) liveStatus.textContent = 'Có ' + incomingComments + ' phản hồi mới trong bài viết.';
                playNotificationOnce(data.incoming_post_notification_id);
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

    root.addEventListener('click', function (event) {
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
    function bindReplyForm(form) {
        if (!form || form.dataset.submitBound === '1') return;
        form.dataset.submitBound = '1';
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
    }

    document.querySelectorAll('[data-forum-reply-form]').forEach(function (form) {
        bindReplyForm(form);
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

    syncTimer = window.setInterval(syncForum, 1000);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) syncForum();
    }, { signal: lifecycle.signal });
    window.addEventListener('pagehide', function () {
        if (syncTimer) window.clearInterval(syncTimer);
    }, { once: true, signal: lifecycle.signal });
    window.addEventListener('load', function () {
        playNotificationOnce(initialNotificationId);
    }, { once: true, signal: lifecycle.signal });
    if (document.readyState === 'complete') playNotificationOnce(initialNotificationId);
}());
