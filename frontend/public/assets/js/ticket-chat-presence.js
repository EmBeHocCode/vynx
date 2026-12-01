(() => {
    'use strict';
    const config = window.vynxTicketPresenceConfig;
    const thread = document.getElementById('ticketThread');
    const input = document.getElementById('tk_reply');
    const typing = document.querySelector('[data-ticket-typing] span');
    if (!config || !thread || !input) return;
    let delivered = 0, seen = 0, busy = false, stopped = false, lastTypingAt = 0, typingTimer = null;

    function render() {
        thread.querySelectorAll('.ticket-message.is-own').forEach(row => {
            const bubble = row.querySelector('.ticket-bubble');
            if (!bubble) return;
            let receipt = row.querySelector('.ticket-message-receipt');
            if (!receipt) {
                const content = document.createElement('div');
                content.className = 'ticket-message-content';
                bubble.parentNode.insertBefore(content, bubble);
                content.appendChild(bubble);
                receipt = document.createElement('div');
                receipt.className = 'ticket-message-receipt';
                content.appendChild(receipt);
            }
            const id = Number(row.dataset.replyId);
            const status = id <= seen ? 'seen' : (id <= delivered ? 'delivered' : 'sent');
            if (receipt.dataset.state !== status) {
                receipt.dataset.state = status;
                receipt.textContent = {sent: 'Đã gửi', delivered: 'Đã nhận', seen: 'Đã xem'}[status];
            }
        });
    }

    function cursors() {
        let received = 0, visible = 0;
        const bounds = thread.getBoundingClientRect();
        thread.querySelectorAll('.ticket-message.is-peer').forEach(row => {
            const id = Number(row.dataset.replyId) || 0;
            received = Math.max(received, id);
            const box = row.getBoundingClientRect();
            if (!document.hidden && document.hasFocus() && box.top < Math.min(bounds.bottom, innerHeight) && box.bottom > Math.max(bounds.top, 0)) visible = Math.max(visible, id);
        });
        return {received, visible};
    }

    async function pulse(forceStop = false) {
        if (stopped || busy || !thread.isConnected || (!forceStop && document.hidden)) return;
        busy = true;
        const cursor = cursors();
        const body = new URLSearchParams({action: 'presence', ticket_id: String(config.ticketId), csrf_token: config.csrfToken, delivered_id: String(cursor.received), seen_id: String(cursor.visible), typing: !forceStop && document.hasFocus() && !input.disabled && input.value.trim() ? '1' : '0'});
        try {
            const response = await fetch(config.endpoint, {method: 'POST', credentials: 'same-origin', headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'}, body});
            if (!response.ok) return;
            const result = await response.json();
            if (result.status !== 'success' || !result.chat_state?.available) return;
            delivered = Math.max(delivered, Number(result.chat_state.delivered_id) || 0);
            seen = Math.max(seen, Number(result.chat_state.seen_id) || 0);
            if (typing) typing.hidden = result.chat_state.typing !== true;
            clearTimeout(typingTimer);
            if (typing && !typing.hidden) typingTimer = setTimeout(() => { typing.hidden = true; }, 8000);
            render();
        } catch (_) { /* Presence is optional; message sending keeps its existing error handling. */ }
        finally { busy = false; }
    }

    const observer = new MutationObserver(() => { render(); pulse(); });
    observer.observe(thread, {childList: true});
    input.addEventListener('input', () => {
        if (!input.value.trim() || Date.now() - lastTypingAt >= 2000) {
            lastTypingAt = Date.now();
            pulse();
        }
    });
    input.addEventListener('blur', () => pulse(true));
    thread.addEventListener('scroll', () => pulse(), {passive: true});
    window.addEventListener('focus', () => pulse());
    window.addEventListener('blur', () => pulse(true));
    document.addEventListener('visibilitychange', () => pulse(document.hidden));
    const timer = window.setInterval(() => pulse(), 3000);
    const stop = () => { stopped = true; observer.disconnect(); clearInterval(timer); clearTimeout(typingTimer); if (typing) typing.hidden = true; };
    document.addEventListener('vynx:ticket-ended', stop, {once: true});
    window.addEventListener('pagehide', stop, {once: true});
    render();
    pulse();
})();
