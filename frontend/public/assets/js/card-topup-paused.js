(function () {
    // VYNX-FEATURE: CARD_TOPUP_PAUSED | Chặn nút/form ở UI và báo tạm đóng, không gọi API thẻ; backend vẫn phải có guard độc lập.
    'use strict';

    const message = document.currentScript.dataset.pausedMessage;
    function showNotice() {
        if (!window.Swal) {
            window.alert(message);
            return;
        }
        window.Swal.fire({
            icon: 'info',
            title: 'Nạp thẻ cào - Tạm đóng',
            text: message,
            confirmButtonText: 'Đã hiểu',
            buttonsStyling: false,
            customClass: {
                popup: 'vynx-billing-alert-popup',
                title: 'vynx-billing-alert-title',
                htmlContainer: 'vynx-billing-alert-message',
                confirmButton: 'vynx-billing-alert-confirm'
            }
        });
    }

    document.addEventListener('click', function (event) {
        if (!event.target.closest('[data-card-topup-paused]')) return;
        event.preventDefault();
        event.stopPropagation();
        showNotice();
    }, true);

    document.addEventListener('DOMContentLoaded', function () {
        if (document.querySelector('[data-card-topup-paused-page]')) showNotice();
    });
})();
