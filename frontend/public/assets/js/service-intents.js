(function (root) {
    // VYNX-FEATURE: SERVICE_IDEMPOTENCY | Giữ ý định và mã chống lặp trong sessionStorage; server mới là nơi giữ khóa và chốt kết quả tiền/dịch vụ.
    'use strict';
    root.VynxServiceIntents = function (options) {
        const storageKey = 'vynx-service-intent:v1:' + options.scope;
        let busy = false;
        function read() {
            const value = JSON.parse(root.sessionStorage.getItem(storageKey) || 'null');
            if (value && (value.version !== 1 || typeof value.key !== 'string' || typeof value.kind !== 'string' || !value.payload)) {
                throw new Error('Invalid saved service intent');
            }
            return value;
        }
        function inform(message) { return root.Swal.fire('Kiểm tra kết quả', message, 'info'); }
        function finish(intent, response, onSuccess) {
            // VYNX-FEATURE: SERVICE_IDEMPOTENCY | Chỉ xóa intent khi terminal=true; timeout hoặc kết quả chưa rõ không được tạo mã mới để thanh toán lại.
            if (response.terminal === true) root.sessionStorage.removeItem(storageKey);
            if (response.status === 'success' && response.terminal === true) {
                root.Swal.fire('Thành công', response.msg || 'Thao tác đã hoàn tất.', 'success').then(function () {
                    if (onSuccess) onSuccess();
                    else root.location.reload();
                });
            } else if (response.terminal === true) {
                root.Swal.fire('Chưa thực hiện', response.msg || 'Thao tác đã bị từ chối.', 'warning');
            } else {
                inform(response.msg || 'Chưa xác nhận được kết quả. Không tạo giao dịch mới; hãy kiểm tra lại trạng thái.');
            }
        }
        function check() {
            // VYNX-FEATURE: SERVICE_IDEMPOTENCY | Tra trạng thái bằng mã cũ thay gửi lại thao tác; busy ngăn kiểm tra/gửi cùng lúc trong instance.
            if (busy) return;
            let intent;
            try { intent = read(); } catch (error) { inform('Không đọc được mã thao tác đã lưu. Vui lòng liên hệ hỗ trợ trước khi thanh toán lại.'); return; }
            if (!intent) return;
            busy = true;
            root.jQuery.ajax({
                url: options.statusUrl, type: 'POST', dataType: 'json', timeout: 20000,
                data: Object.assign({}, options.statusData, { operation: intent.kind, idempotency_key: intent.key }),
                success: function (response) { finish(intent, response); },
                error: function () { inform('Chưa kết nối được để kiểm tra. Mã thao tác vẫn được giữ; không thanh toán lại bằng mã mới.'); },
                complete: function () { busy = false; }
            });
        }
        function submit(kind, url, payload, onSuccess) {
            if (busy) return;
            let intent;
            try {
                intent = read();
                if (intent && (intent.kind !== String(kind) || JSON.stringify(intent.payload) !== JSON.stringify(payload))) {
                    root.Swal.fire({ title: 'Còn thao tác chưa xác nhận', text: 'Cần kiểm tra kết quả thao tác trước, không tạo yêu cầu thanh toán mới.',
                        icon: 'info', showCancelButton: true, confirmButtonText: 'Kiểm tra kết quả', cancelButtonText: 'Đóng' })
                        .then(function (result) { if (result.isConfirmed) check(); });
                    return;
                }
                if (!intent) {
                    // VYNX-FEATURE: SERVICE_IDEMPOTENCY | Phải lưu key/payload trước POST; storage lỗi thì dừng để không mất căn cứ khôi phục sau reload.
                    const token = root.crypto && root.crypto.randomUUID ? root.crypto.randomUUID() : Date.now() + '-' + Math.random().toString(16).slice(2);
                    intent = { version: 1, key: 'service-' + token, kind: String(kind), payload: payload };
                    root.sessionStorage.setItem(storageKey, JSON.stringify(intent));
                }
            } catch (error) { inform('Không lưu được mã chống lặp trong trình duyệt. Chưa gửi thao tác; hãy cho phép lưu trữ phiên rồi thử lại.'); return; }
            busy = true;
            root.Swal.fire({ title: 'Đang xử lý...', allowOutsideClick: false, allowEscapeKey: false, didOpen: function () { root.Swal.showLoading(); } });
            root.jQuery.ajax({
                url: url, type: 'POST', dataType: 'json', timeout: 25000,
                data: Object.assign({}, payload, { csrf_token: options.csrf, idempotency_key: intent.key }),
                success: function (response) { finish(intent, response, onSuccess); },
                error: function () {
                    root.Swal.fire({ title: 'Chưa xác nhận kết quả', text: 'Kết nối hoặc phản hồi bị gián đoạn. Thao tác có thể đã hoàn tất; mã giao dịch vẫn được giữ.',
                        icon: 'info', showCancelButton: true, confirmButtonText: 'Kiểm tra kết quả', cancelButtonText: 'Đóng' })
                        .then(function (result) { if (result.isConfirmed) check(); });
                },
                complete: function () { busy = false; }
            });
        }
        return { submit: submit, check: check, recover: check };
    };
})(window);
