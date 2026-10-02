(function () {
    'use strict';

    var centers = document.querySelectorAll('[data-vynx-notifications]');
    if (!centers.length) return;

    function cappedCount(count) {
        count = Math.max(0, Number(count) || 0);
        return count > 99 ? '99+' : String(count);
    }

    function setMenuCount(group, count) {
        document.querySelectorAll('[data-notification-menu="' + group + '"]').forEach(function (menu) {
            var dot = menu.querySelector('[data-notification-menu-dot]');
            var badge = menu.querySelector('[data-notification-menu-count]');
            var hasUnread = Number(count) > 0;
            menu.classList.toggle('has-unread-notification', hasUnread);
            if (dot) dot.hidden = !hasUnread;
            if (badge) {
                badge.hidden = !hasUnread;
                badge.textContent = cappedCount(count);
            }
        });
    }

    function resolveUrl(path) {
        if (typeof window.vynxUrl === 'function') {
            return window.vynxUrl(path);
        }
        return path;
    }

    centers.forEach(function (center) {
        var endpoint = resolveUrl(center.dataset.notificationEndpoint || '');
        var csrfToken = center.dataset.notificationCsrf;
        var badge = center.querySelector('[data-notification-badge]');
        var list = center.querySelector('[data-notification-list]');
        var summary = center.querySelector('[data-notification-summary]');
        var readAll = center.querySelector('[data-notification-read-all]');
        var status = center.querySelector('[data-notification-status]');
        var pollTimer = null;
        var lastUnreadCount = null;
        var userId = String(center.dataset.notificationUser || '0');
        var soundStorageKey = 'vynx-last-notification-sound-id-' + userId;
        var lastSoundedId = readLastSoundedId();
        var pendingSoundId = 0;

        if (!endpoint || !csrfToken || !list) return;

        function readLastSoundedId() {
            try {
                return Math.max(0, Number(window.localStorage.getItem(soundStorageKey)) || 0);
            } catch (error) {
                return 0;
            }
        }

        function rememberSoundedId(notificationId) {
            lastSoundedId = Math.max(lastSoundedId, Number(notificationId) || 0);
            try {
                window.localStorage.setItem(soundStorageKey, String(lastSoundedId));
            } catch (error) {
                // In-memory deduplication still prevents repeated sounds on this page.
            }
        }

        function playNewNotificationSound(items) {
            lastSoundedId = Math.max(lastSoundedId, readLastSoundedId());
            var highestUnreadId = items.reduce(function (highest, item) {
                if (item && !item.is_read) return Math.max(highest, Number(item.id) || 0);
                return highest;
            }, 0);

            if (!highestUnreadId || highestUnreadId <= Math.max(lastSoundedId, pendingSoundId)) return;
            if (window.VynxSounds && typeof window.VynxSounds.playNotification === 'function') {
                pendingSoundId = highestUnreadId;
                window.VynxSounds.playNotification().then(function (played) {
                    if (!played) return;
                    rememberSoundedId(pendingSoundId);
                    pendingSoundId = 0;
                });
            }
        }

        document.addEventListener('vynx:sound-played', function (event) {
            if (!event.detail || event.detail.type !== 'notification' || !pendingSoundId) return;
            rememberSoundedId(pendingSoundId);
            pendingSoundId = 0;
        });

        function request(action, notificationId) {
            var body = new URLSearchParams();
            body.set('action', action);
            body.set('csrf_token', csrfToken);
            if (notificationId) body.set('notification_id', String(notificationId));

            return window.fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                body: body.toString()
            }).then(function (response) {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.json();
            }).then(function (result) {
                if (!result || result.status !== 'success') {
                    throw new Error(result && result.msg ? result.msg : 'Không thể tải thông báo.');
                }
                return result;
            });
        }

        function createItem(item) {
            var row = document.createElement('div');
            row.className = 'vynx-notification-item' + (item.is_read ? '' : ' is-unread');
            row.dataset.notificationId = String(item.id);

            var icon = document.createElement('span');
            icon.className = 'vynx-notification-icon';
            var iconGlyph = document.createElement('i');
            iconGlyph.className = item.icon || 'ri-notification-3-line';
            iconGlyph.setAttribute('aria-hidden', 'true');
            icon.appendChild(iconGlyph);

            var link = document.createElement('a');
            link.className = 'vynx-notification-link';
            link.href = resolveUrl(item.url || '/home');
            var title = document.createElement('strong');
            title.textContent = item.title || 'Thông báo mới';
            var message = document.createElement('span');
            message.className = 'vynx-notification-message';
            message.textContent = item.message || '';
            var time = document.createElement('time');
            time.className = 'vynx-notification-time';
            time.dateTime = item.created_at || '';
            time.textContent = item.created_label || '';
            link.appendChild(title);
            link.appendChild(message);
            link.appendChild(time);

            row.appendChild(icon);
            row.appendChild(link);

            if (!item.is_read) {
                var markRead = document.createElement('button');
                markRead.type = 'button';
                markRead.className = 'vynx-notification-mark-read';
                markRead.textContent = 'Đã đọc';
                markRead.addEventListener('click', function () {
                    markRead.disabled = true;
                    request('mark_read', item.id).then(render).catch(function () {
                        markRead.disabled = false;
                    });
                });
                row.appendChild(markRead);

                link.addEventListener('click', function (event) {
                    event.preventDefault();
                    var target = link.href;
                    request('mark_read', item.id).catch(function () {
                        return null;
                    }).finally(function () {
                        window.location.href = target;
                    });
                });
            }

            return row;
        }

        function render(result) {
            var items = Array.isArray(result.items) ? result.items : [];
            var counts = result.counts || {};
            var unread = Math.max(0, Number(counts.total) || 0);

            playNewNotificationSound(items);

            list.innerHTML = '';
            if (!items.length) {
                var empty = document.createElement('div');
                empty.className = 'vynx-notification-empty';
                empty.innerHTML = '<i class="ri-notification-off-line" aria-hidden="true"></i><strong>Chưa có thông báo</strong><span>Cập nhật mới sẽ xuất hiện tại đây.</span>';
                list.appendChild(empty);
            } else {
                items.forEach(function (item) {
                    list.appendChild(createItem(item));
                });
            }

            if (badge) {
                badge.hidden = unread === 0;
                badge.textContent = cappedCount(unread);
            }
            if (summary) {
                summary.textContent = unread ? unread + ' mục chưa đọc' : 'Không có mục chưa đọc';
            }
            if (readAll) readAll.hidden = unread === 0;

            setMenuCount('ticket', counts.ticket || 0);
            setMenuCount('forum', counts.forum || 0);

            if (status && lastUnreadCount !== null && unread > lastUnreadCount) {
                status.textContent = 'Có ' + (unread - lastUnreadCount) + ' thông báo mới.';
            }
            lastUnreadCount = unread;
        }

        function refresh() {
            if (document.hidden) return;
            request('list').then(render).catch(function () {
                // A transient polling failure is retried on the next cycle.
            });
        }

        if (readAll) {
            readAll.addEventListener('click', function () {
                readAll.disabled = true;
                request('mark_read')
                    .then(render)
                    .catch(function () {
                        // Keep the existing inbox visible; the user can retry.
                    })
                    .finally(function () {
                        readAll.disabled = false;
                    });
            });
        }

        center.addEventListener('show.bs.dropdown', refresh);
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) refresh();
        });

        refresh();
        pollTimer = window.setInterval(refresh, 12000);
        window.addEventListener('pagehide', function () {
            if (pollTimer) window.clearInterval(pollTimer);
        }, { once: true });
    });
}());
