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

    var ticketHandoffOwners = new Map();
    function mountTicketHandoffs(center, endpoint, csrfToken, userId) {
        var endpointUrl = new URL(endpoint, location.origin);
        if (endpointUrl.origin !== location.origin || endpointUrl.pathname !== '/model/notifications'
            || endpointUrl.search || endpointUrl.hash) return { render() {} };
        var ownerKey = userId + '|' + endpointUrl.href;
        if (ticketHandoffOwners.has(ownerKey)) return ticketHandoffOwners.get(ownerKey);
        if (center.dataset.ticketHandoffsMounted) return { render() {} };
        center.dataset.ticketHandoffsMounted = '1';
        var scope = new AbortController();
        var poll = null, pending = null, expiry = null, claimController = null;
        var enabled = false, stopped = false, current = null, claiming = false;
        var failedClaims = new Set();
        var card = document.createElement('div');
        card.className = 'vynx-notification-item is-unread vynx-ticket-handoff-toast';
        card.hidden = true;
        card.setAttribute('role', 'status');
        card.setAttribute('aria-live', 'polite');
        var link = document.createElement('a');
        link.className = 'vynx-notification-link';
        var title = document.createElement('strong');
        var message = document.createElement('span');
        message.className = 'vynx-notification-message';
        link.append(title, message);
        card.append(link);
        document.body.append(card);
        if (!document.getElementById('vynx-ticket-handoff-style')) {
            var style = document.createElement('style');
            style.id = 'vynx-ticket-handoff-style';
            style.textContent = '.vynx-ticket-handoff-toast{box-sizing:border-box;position:fixed;z-index:1080;right:16px;bottom:16px;width:min(360px,calc(100% - 32px));padding:16px;border:1px solid var(--border,#d9dce1);border-left:3px solid var(--primary,#d31850);border-radius:6px;background:var(--card,#fff);color:var(--card-foreground,#25282d);box-shadow:0 5px 24px #0002}.vynx-ticket-handoff-toast[hidden]{display:none}.vynx-ticket-handoff-toast a{display:grid;gap:6px;min-height:44px;color:inherit;text-decoration:none;white-space:normal;overflow-wrap:anywhere}.vynx-ticket-handoff-toast a[aria-disabled=true]{cursor:wait}.vynx-ticket-handoff-toast strong{font-size:14px}.vynx-ticket-handoff-toast span{font-size:13px}';
            document.head.append(style);
        }
        var prefix = 'vynx-ticket-handoff-v1:' + userId + ':';
        function key(event) { return event.ticket_id + ':' + event.revision; }
        function accepted(event) {
            if (!event || !Number.isSafeInteger(event.ticket_id) || event.ticket_id < 1
                || !Number.isSafeInteger(event.revision) || event.revision < 0
                || !Number.isInteger(event.slot) || event.slot < 0 || event.slot > 4
                || typeof event.title !== 'string' || event.title.length > 160
                || typeof event.deadline_utc !== 'string' || !/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(?:\.\d{1,7})?Z$/.test(event.deadline_utc)) return false;
            var deadline = Date.parse(event.deadline_utc);
            if (!Number.isFinite(deadline) || deadline < Date.now() || deadline > Date.now() + 31000) return false;
            if (event.url !== '/cpanel/ticket/view/' + event.ticket_id) return false;
            return true;
        }
        function marked(name) {
            try { return Number(localStorage.getItem(prefix + name)) > Date.now(); }
            catch (_) { return true; }
        }
        function mark(name, deadline) {
            try {
                localStorage.setItem(prefix + name, String(deadline));
                // Bound this feature's own expired markers only; never touch unrelated storage.
                for (var i = localStorage.length - 1, checked = 0; i >= 0 && checked < 200; i--) {
                    var storageKey = localStorage.key(i);
                    if (storageKey && storageKey.indexOf(prefix) === 0) {
                        checked++;
                        if (Number(localStorage.getItem(storageKey)) <= Date.now()) localStorage.removeItem(storageKey);
                    }
                }
                return true;
            } catch (_) { return false; }
        }
        async function announce(event) {
            if (!navigator.locks || stopped || document.hidden) return;
            await navigator.locks.request(prefix + 'delivery', { ifAvailable: true }, function (lock) {
                if (!lock || stopped || document.hidden) return;
                var eventKey = key(event);
                if (marked('claimed:' + eventKey) || marked('slot:' + eventKey + ':' + event.slot)) return;
                if (!mark('slot:' + eventKey + ':' + event.slot, Date.parse(event.deadline_utc) + 86400000)) return;
                message.textContent = 'Cần nhân viên nhận hỗ trợ.';
                if (window.VynxSounds && typeof window.VynxSounds.playNotification === 'function') window.VynxSounds.playNotification();
            }).catch(function () {});
        }
        function consume(result) {
            if (typeof result.can_receive_ticket_handoff === 'boolean') {
                enabled = result.can_receive_ticket_handoff;
                if (!enabled) { card.hidden = true; current = null; clearTimeout(poll); clearTimeout(expiry); }
                else schedule();
            }
            if (!Array.isArray(result.handoff_alerts)) return;
            var events = result.handoff_alerts.slice(0, 100).filter(accepted)
                .filter(function (event) { return !marked('claimed:' + key(event)); });
            if (!enabled || !events.length) return;
            if (claiming) return;
            current = events[0];
            title.textContent = current.title;
            link.href = current.url;
            message.textContent = failedClaims.has(key(current))
                ? 'Chưa xác nhận thao tác trước. Mở ticket từ danh sách để kiểm tra.' : 'Cần nhân viên nhận hỗ trợ.';
            if (failedClaims.has(key(current))) link.setAttribute('aria-disabled', 'true');
            else link.removeAttribute('aria-disabled');
            card.hidden = false;
            clearTimeout(expiry);
            expiry = setTimeout(function () { current = null; card.hidden = true; }, Math.max(0, Date.parse(current.deadline_utc) - Date.now()));
            announce(current);
        }
        function schedule() {
            clearTimeout(poll);
            if (!stopped && enabled && !document.hidden) poll = setTimeout(refresh, 3000);
        }
        async function refresh() {
            if (stopped || !enabled || document.hidden || pending || claiming) return;
            pending = new AbortController();
            var controller = pending;
            var timeout = setTimeout(function () { controller.abort(); }, 8000);
            try {
                var response = await fetch(endpoint, {
                    method: 'POST', credentials: 'same-origin', signal: controller.signal,
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: new URLSearchParams({ action: 'flow_alerts', csrf_token: csrfToken }).toString()
                });
                var result = await response.json();
                if (stopped || document.hidden) return;
                if (response.status === 401 || response.status === 403) { consume({ can_receive_ticket_handoff: false }); return; }
                if (!response.ok || result.status !== 'success') throw new Error('unconfirmed');
                consume(result);
            } catch (_) { /* The next bounded visible poll may read again; never repeat a claim. */ }
            finally { clearTimeout(timeout); if (pending === controller) pending = null; schedule(); }
        }
        link.addEventListener('click', async function (event) {
            event.preventDefault();
            if (!current || claiming || stopped || failedClaims.has(key(current))) return;
            var selection = current;
            claiming = true;
            link.setAttribute('aria-disabled', 'true');
            message.textContent = 'Đang xác nhận nhận hỗ trợ…';
            var controller = new AbortController();
            claimController = controller;
            var timeout = setTimeout(function () { controller.abort(); }, 10000);
            try {
                var stateResponse = await fetch(resolveUrl('/model/admin/ticket/action'), {
                    method: 'POST', credentials: 'same-origin', signal: controller.signal,
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: new URLSearchParams({ action: 'flow_state', ticket_id: String(selection.ticket_id), csrf_token: csrfToken }).toString()
                });
                var stateResult = await stateResponse.json();
                if (stopped) throw new Error('disposed');
                var state = stateResult.workflow;
                if (!stateResponse.ok || stateResult.status !== 'success' || state?.ticket_id !== selection.ticket_id
                    || state?.revision !== selection.revision || state.can_claim !== true
                    || !Number.isSafeInteger(state.expected_last_reply_id) || state.expected_last_reply_id < 0) throw new Error('stale');
                var bytes = crypto.getRandomValues(new Uint8Array(16));
                var requestNonce = Array.from(bytes, function (byte) { return byte.toString(16).padStart(2, '0'); }).join('');
                var response = await fetch(resolveUrl('/model/admin/ticket/action'), {
                    method: 'POST', credentials: 'same-origin', signal: controller.signal,
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: new URLSearchParams({ action: 'flow_claim', ticket_id: String(selection.ticket_id),
                        revision: String(selection.revision), expected_last_reply_id: String(state.expected_last_reply_id),
                        nonce: requestNonce, csrf_token: csrfToken }).toString()
                });
                var result = await response.json();
                if (stopped) return;
                if (!response.ok || result.status !== 'success' || result.workflow?.ticket_id !== selection.ticket_id
                    || result.workflow?.is_assigned_to_me !== true || result.workflow?.state !== 'human'
                    || !Number.isSafeInteger(result.workflow.revision) || result.workflow.revision <= selection.revision)
                    throw new Error('unconfirmed');
                mark('claimed:' + key(selection), Date.parse(selection.deadline_utc) + 86400000);
                card.hidden = true;
                window.location.assign(selection.url);
            } catch (_) {
                failedClaims.add(key(selection));
                message.textContent = 'Chưa xác nhận nhận hỗ trợ. Đang cập nhật lại; không tự gửi lại thao tác.';
                current = null;
            } finally {
                clearTimeout(timeout); claimController = null; claiming = false; link.removeAttribute('aria-disabled'); schedule();
            }
        }, { signal: scope.signal });
        document.addEventListener('visibilitychange', function () {
            clearTimeout(poll);
            if (document.hidden) pending?.abort();
            else if (enabled) refresh();
        }, { signal: scope.signal });
        window.addEventListener('storage', function (event) {
            if (current && event.key === prefix + 'claimed:' + key(current) && marked('claimed:' + key(current))) {
                current = null; card.hidden = true;
            }
        }, { signal: scope.signal });
        function dispose() {
            stopped = true; clearTimeout(poll); clearTimeout(expiry); pending?.abort(); claimController?.abort(); scope.abort(); card.remove();
            delete center.dataset.ticketHandoffsMounted;
            ticketHandoffOwners.delete(ownerKey);
        }
        document.addEventListener('vynx:account-leaving', dispose, { signal: scope.signal, once: true });
        window.addEventListener('pagehide', function (event) { if (!event.persisted) dispose(); else { clearTimeout(poll); pending?.abort(); } }, { signal: scope.signal });
        window.addEventListener('pageshow', function (event) { if (event.persisted && enabled) refresh(); }, { signal: scope.signal });
        var api = { render: consume };
        ticketHandoffOwners.set(ownerKey, api);
        return api;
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

        if (!endpoint || !csrfToken || !list) return;

        var handoffs = mountTicketHandoffs(center, endpoint, csrfToken, userId);

        function playNewNotificationSound(items) {
            var highestUnreadId = items.reduce(function (highest, item) {
                if (item && !item.is_read) return Math.max(highest, Number(item.id) || 0);
                return highest;
            }, 0);

            if (highestUnreadId && window.VynxSounds) {
                window.VynxSounds.playNotificationOnce(highestUnreadId, userId);
            }
        }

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
            handoffs.render(result);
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
                // Nếu hỏi tin lỗi tạm thời, thử lại ở chu kỳ tiếp theo.
            });
        }

        if (readAll) {
            readAll.addEventListener('click', function () {
                readAll.disabled = true;
                request('mark_read')
                    .then(render)
                    .catch(function () {
                        // Giữ hộp thư đang hiển thị để người dùng có thể thử lại.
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
