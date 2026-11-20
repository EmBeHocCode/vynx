<?php
// VYNX-FEATURE: CARD_TOPUP_RETIRED | Không còn cấu hình bật lại nhà cung cấp thẻ.
require_once dirname(__DIR__,4).'/backend/services/card_topup.php';
vynx_card_topup_retired(false);
