window.VynxAccount.ready(function () {
    'use strict';

    const byId = id => document.getElementById(id);
    const bankSelect = byId('bankSelect');
    const form = byId('bankForm');
    if (!bankSelect || !form) return;

    const amountInput = byId('amountInput');
    const generateBtn = byId('generateQrBtn');
    const paymentInfo = byId('paymentInfo');
    const successPanel = byId('paymentSuccess');
    const waiting = byId('paymentWaiting');
    const qrImage = byId('qrImage');
    const qrContainer = byId('qrContainer');
    const qrStatus = byId('qrStatus');
    const qrTiming = byId('qrTiming');
    const dateFormat = new Intl.DateTimeFormat('vi-VN', {
        timeZone: 'Asia/Ho_Chi_Minh', year: 'numeric', month: '2-digit', day: '2-digit',
        hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23'
    });
    let version = 0;
    let timer = null;
    let clockTimer = null;
    let watch = null;
    let busy = false;
    let qrState = null;
    const lifecycle = new AbortController();
    window.VynxAccount.onLeave(() => { version++; watch=null; clearTimeout(timer); clearTimeout(clockTimer); lifecycle.abort(); });

    function formatTime(seconds) {
        return dateFormat.format(new Date(Number(seconds) * 1000));
    }

    function clearQr() {
        clearTimeout(clockTimer);
        qrImage.onload = null;
        qrImage.onerror = null;
        qrImage.removeAttribute('src');
        qrContainer.classList.add('d-none');
        qrTiming.classList.add('d-none');
        byId('qrLoadProgress').classList.add('d-none');
        qrState = null;
    }

    function tickQr() {
        clearTimeout(clockTimer);
        if (!qrState) return;
        const now = performance.now();
        if (qrState.phase === 'loading') {
            const elapsed = Math.floor((now - qrState.loadingAt) / 1000);
            if (elapsed >= 20) {
                qrImage.onload = null;
                qrImage.onerror = null;
                qrImage.removeAttribute('src');
                qrState.phase = 'error';
                byId('qrLoadProgress').classList.add('d-none');
                qrStatus.textContent = 'QR tải quá lâu. Vui lòng bấm Tạo mã QR chuyển khoản để thử lại.';
                return;
            }
            byId('qrLoadElapsed').textContent = elapsed;
        } else if (qrState.phase === 'ready') {
            // Hết thời gian hiển thị không thu hồi mã QR ngân hàng hoặc hủy một khoản chuyển tiền đã gửi.
            const remaining = Math.max(0, Math.ceil((qrState.deadline - now) / 1000));
            byId('qrCountdown').textContent = String(Math.floor(remaining / 60)).padStart(2, '0') +
                ':' + String(remaining % 60).padStart(2, '0');
            if (!remaining) {
                qrState.phase = 'expired';
                qrContainer.classList.add('d-none');
                qrImage.removeAttribute('src');
                qrStatus.textContent = 'Hết thời gian hiển thị QR. Có thể tạo lại mã nếu chưa chuyển khoản.';
                waiting.textContent = 'Nếu đã chuyển khoản, giao dịch vẫn đang được kiểm tra.';
                return;
            }
        } else {
            return;
        }
        clockTimer = setTimeout(tickQr, 1000);
    }

    function stopWatching() {
        version++;
        clearTimeout(timer);
        watch = null;
        clearQr();
    }

    async function request(bank, after) {
        const url = new URL(form.dataset.depositEndpoint, window.location.origin);
        url.searchParams.set('bank', bank);
        if (after !== undefined) url.searchParams.set('after', after);
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 10000);
        try {
            const response = await fetch(url, {
                credentials: 'same-origin', cache: 'no-store', signal: controller.signal
            });
            if (response.status === 401) throw new Error('login');
            if (!response.ok) throw new Error('network');
            const data = await response.json();
            if (data.status !== 'success') throw new Error('network');
            return data;
        } finally {
            clearTimeout(timeout);
        }
    }

    function updateBalance(data) {
        document.querySelectorAll('[data-vynx-balance]').forEach(el => {
            el.textContent = data.balance_formatted;
        });
    }

    function updateHistory(payment) {
        if (window.location.search) return;
        const history = byId('depositHistory');
        if (!history || history.querySelector('[data-invoice-id="' + Number(payment.id) + '"]')) return;
        if (history.querySelector('td[colspan]')) history.replaceChildren();
        const row = document.createElement('tr');
        row.className = 'hover-bg-light';
        row.dataset.invoiceId = payment.id;
        [
            '#' + payment.trans_id, payment.payment_method, payment.description,
            '+' + formatMoney(Number(payment.amount)) + 'đ', formatTime(payment.create_time)
        ].forEach((value, index) => {
            const cell = document.createElement('td');
            cell.textContent = value;
            if (index === 3) cell.className = 'fw-bold text-success';
            if (index === 2) cell.className = 'text-start max-width-200 text-truncate';
            row.append(cell);
        });
        history.prepend(row);
        while (history.children.length > 10) history.lastElementChild.remove();
    }

    async function checkPayment() {
        if (!watch || busy) return;
        if (document.hidden) {
            timer = setTimeout(checkPayment, 5000);
            return;
        }
        const active = watch;
        busy = true;
        try {
            const data = await request(active.bank, active.cursor);
            if (active.version !== version) return;
            updateBalance(data);
            if (data.paid && data.payment) {
                stopWatching();
                paymentInfo.classList.add('d-none');
                byId('qrImage').removeAttribute('src');
                byId('paymentSuccessMessage').textContent = 'Đã ghi nhận giao dịch ' +
                    formatMoney(Number(data.payment.amount)) + 'đ qua ' + data.payment.payment_method + '.';
                byId('paymentSuccessBalance').textContent = data.balance_formatted;
                byId('paymentSuccessTime').textContent = formatTime(data.payment.create_time);
                successPanel.classList.remove('d-none');
                updateHistory(data.payment);
                showBillingPopup({
                    icon: 'success', title: 'Đã ghi nhận chuyển khoản',
                    text: 'Giao dịch đã được ghi nhận. Số dư hiện tại: ' + data.balance_formatted + '.',
                    confirmButtonText: 'Đã hiểu'
                });
                return;
            }
            waiting.textContent = qrState && qrState.phase === 'expired' ?
                'Nếu đã chuyển khoản, giao dịch vẫn đang được kiểm tra.' : 'Đang chờ ghi nhận chuyển khoản…';
        } catch (error) {
            if (active.version !== version) return;
            if (error.message === 'login') {
                stopWatching();
                waiting.textContent = 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại để kiểm tra.';
                return;
            }
            waiting.textContent = 'Đang kết nối lại để kiểm tra chuyển khoản…';
        } finally {
            busy = false;
            if (watch) timer = setTimeout(checkPayment, 5000);
        }
    }

    bankSelect.addEventListener('change', function () {
        stopWatching();
        generateBtn.disabled = false;
        byId('paymentPlaceholder').style.display = this.value ? 'none' : 'block';
        form.classList.toggle('d-none', !this.value);
        paymentInfo.classList.add('d-none');
        successPanel.classList.add('d-none');
        amountInput.value = '';
        byId('qrImage').removeAttribute('src');
    });

    generateBtn.addEventListener('click', async function (event) {
        event.preventDefault();
        closeBillingSelectMenus();
        const amount = Number(amountInput.value);
        const minimum = Number(amountInput.min) || 1000;
        const maximum = Number(amountInput.max) || Infinity;
        if (bankSelect.disabled || !bankSelect.value || !Number.isSafeInteger(amount) || amount < minimum || amount > maximum) {
            const range = maximum === Infinity ? 'từ ' + formatMoney(minimum) : 'từ ' + formatMoney(minimum) + ' đến ' + formatMoney(maximum);
            showBillingPopup({icon: 'error', title: 'Lỗi', text: 'Vui lòng chọn ngân hàng và nhập số tiền ' + range + ' VNĐ.'});
            return;
        }
        stopWatching();
        paymentInfo.classList.add('d-none');
        successPanel.classList.add('d-none');
        const currentVersion = version;
        const bank = bankSelect.value;
        const opt = bankSelect.options[bankSelect.selectedIndex];
        generateBtn.disabled = true;
        qrState = {phase: 'loading', loadingAt: performance.now()};
        qrStatus.textContent = 'Đang tải mã QR…';
        byId('qrLoadProgress').classList.remove('d-none');
        byId('infoBank').textContent = opt.dataset.bankName;
        byId('infoAccount').textContent = opt.dataset.accountNumber;
        byId('infoName').textContent = opt.dataset.accountName;
        byId('infoAmount').textContent = formatMoney(amount);
        byId('infoAmountRaw').textContent = amount;
        byId('infoTransfer').textContent = opt.dataset.transfer;
        waiting.textContent = 'Đang chuẩn bị thông tin chuyển khoản…';
        paymentInfo.classList.remove('d-none');
        tickQr();
        try {
            // Lấy mốc giao dịch phía server trước khi hiện QR mới để giao dịch cũ không bị tính là đã thanh toán QR này.
            const baseline = await request(bank);
            if (currentVersion !== version) return;
            updateBalance(baseline);
            const qr = new URL(opt.dataset.qr);
            qr.searchParams.set('amount', amount);
            const ttl = Number(baseline.qr_ttl_seconds);
            if (!Number.isInteger(ttl) || ttl <= 0) throw new Error('network');
            qrImage.onload = function () {
                if (currentVersion !== version || !qrState || qrState.phase !== 'loading') return;
                const loadedAt = performance.now();
                const loadSeconds = ((loadedAt - qrState.loadingAt) / 1000).toFixed(1);
                qrState.phase = 'ready';
                qrState.deadline = loadedAt + ttl * 1000;
                qrStatus.textContent = 'QR sẵn sàng · Tải trong ' + loadSeconds + ' giây';
                byId('qrLoadProgress').classList.add('d-none');
                qrContainer.classList.remove('d-none');
                qrTiming.classList.remove('d-none');
                tickQr();
            };
            qrImage.onerror = function () {
                if (currentVersion !== version || !qrState || qrState.phase !== 'loading') return;
                qrState.phase = 'error';
                clearTimeout(clockTimer);
                byId('qrLoadProgress').classList.add('d-none');
                qrStatus.textContent = 'Không tải được QR. Vui lòng bấm Tạo mã QR chuyển khoản để thử lại.';
            };
            qrState.loadingAt = performance.now();
            qrImage.src = qr.toString();
            waiting.textContent = 'Đang chờ ghi nhận chuyển khoản…';
            paymentInfo.classList.remove('d-none');
            watch = {bank, cursor: baseline.cursor, version: currentVersion};
            timer = setTimeout(checkPayment, 5000);
        } catch (error) {
            if (currentVersion !== version) return;
            stopWatching();
            generateBtn.disabled = false;
            qrStatus.textContent = 'Chưa tạo được QR. Vui lòng thử lại.';
            waiting.textContent = '';
            showBillingPopup({
                icon: 'error', title: 'Chưa thể tạo mã QR',
                text: error.message === 'login' ? 'Vui lòng đăng nhập lại.' : 'Không thể kết nối. Vui lòng thử lại.'
            });
        } finally {
            if (currentVersion === version) generateBtn.disabled = false;
        }
    });

    byId('depositAgainBtn').addEventListener('click', function () {
        successPanel.classList.add('d-none');
        amountInput.value = '';
        amountInput.focus();
    });

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) tickQr();
        if (!document.hidden && watch && !busy) {
            clearTimeout(timer);
            checkPayment();
        }
    }, {signal:lifecycle.signal});
    window.addEventListener('pagehide', function () {
        clearTimeout(timer);
        clearTimeout(clockTimer);
    }, {signal:lifecycle.signal});
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) tickQr();
        if (event.persisted && watch && !busy) {
            clearTimeout(timer);
            checkPayment();
        }
    }, {signal:lifecycle.signal});
});
