(function () {
    'use strict';

    var root = document.querySelector('[data-forum-root]');
    if (!root) return;

    var apiUrl = root.dataset.api;
    var csrfToken = root.dataset.csrf;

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

    function reloadAfterSend() {
        playSendSound();
        window.setTimeout(function () {
            window.location.reload();
        }, 160);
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
            var submit = composer.querySelector('[type="submit"]');
            submit.disabled = true;
            request('create_post', formValues(composer)).then(function (data) {
                window.location.href = data.redirect;
            }).catch(function (error) {
                showFeedback(error.message, 'error');
                submit.disabled = false;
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
            request('comment', formValues(form)).then(function () {
                reloadAfterSend();
            }).catch(function (error) { showFeedback(error.message, 'error'); });
        });
    });
    document.querySelectorAll('[data-forum-reply-form]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            request('reply', formValues(form)).then(function () {
                reloadAfterSend();
            }).catch(function (error) { showFeedback(error.message, 'error'); });
        });
    });

    document.querySelectorAll('[data-forum-chat-form]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            request('chat', formValues(form)).then(function () {
                reloadAfterSend();
            }).catch(function (error) { showFeedback(error.message, 'error'); });
        });
    });

    document.querySelectorAll('[data-forum-read-notifications]').forEach(function (button) {
        button.addEventListener('click', function () {
            request('mark_notifications_read', {}).then(function () {
                document.querySelectorAll('.forum-notification.is-unread').forEach(function (item) { item.classList.remove('is-unread'); });
                showFeedback('Đã đánh dấu thông báo là đã đọc.', 'success');
            }).catch(function (error) { showFeedback(error.message, 'error'); });
        });
    });

    var messages = document.querySelector('[data-forum-chat-messages]');
    if (messages) messages.scrollTop = messages.scrollHeight;
}());
