// VYNX-FEATURE: ACCOUNT_SETTINGS | Mở đúng mục khi theo liên kết sâu; thu gọn không gọi API hay thay dữ liệu.
(() => {
    'use strict';
    if(window.VynxAccountSettingsLoaded)return;window.VynxAccountSettingsLoaded=true;
    function openAnchor() {
        let id;
        try { id = decodeURIComponent(location.hash.slice(1)); } catch { return; }
        const target = document.getElementById(id);
        if (!target || !target.closest('.account-page')) return;
        let node = target;
        while (node) {
            if (node.matches?.('details')) node.open = true;
            node = node.parentElement;
        }
    }
    document.addEventListener('DOMContentLoaded', openAnchor);
    window.addEventListener('hashchange', openAnchor);
    document.addEventListener('vynx:account-mounted',openAnchor);
})();
