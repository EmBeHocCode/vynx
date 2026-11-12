<?php
/*
 * VYNX-FEATURE: CARD_TOPUP_PAUSED | Nạp thẻ cào đang tạm đóng trong source
 * Lưu ý: Tạm dừng nhận thẻ mới; giữ callback cho giao dịch tồn đọng.
 */

// VYNX-FEATURE: CARD_TOPUP_PAUSED | Chỉ chặn nhận thẻ mới bằng hằng false, giữ callback xử lý pending nếu card_status hệ thống cho phép.
const VYNX_CARD_TOPUP_ENABLED = false;
const VYNX_CARD_TOPUP_PAUSED_MESSAGE = 'Tính năng nạp thẻ cào tạm ngưng hoạt động.';

// VYNX-FEATURE: CARD_TOPUP_PAUSED | Nhãn giao diện phản ánh cờ nguồn; đổi nhãn không tự bật thanh toán hoặc xác thực callback.
function card_topup_label(): string
{
    // [Nhãn nạp thẻ] Cùng cờ chặn được dùng ở controller; đổi text hiển thị không tự mở lại endpoint nhận thẻ.
    // Callback xử lý thẻ cũ còn phụ thuộc card_status, không chỉ phụ thuộc nhãn này.
    return VYNX_CARD_TOPUP_ENABLED ? 'Nạp thẻ cào' : 'Nạp thẻ cào - Tạm đóng';
}
