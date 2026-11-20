<?php
// VYNX-FEATURE: CARD_TOPUP_RETIRED | Dữ liệu cũ vẫn được giữ trong DB; không còn trang nhận/xử lý thẻ.
require_once dirname(__DIR__,4).'/backend/services/card_topup.php';
vynx_card_topup_retired(false);
