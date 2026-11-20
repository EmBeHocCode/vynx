<?php
// VYNX-FEATURE: CARD_TOPUP_RETIRED | Giữ phản hồi đường dẫn cũ; không còn form hay lịch sử chứa PIN.
require_once dirname(__DIR__,3).'/backend/services/card_topup.php';
vynx_card_topup_retired(false);
