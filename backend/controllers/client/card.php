<?php
// VYNX-FEATURE: CARD_TOPUP_RETIRED | URL cũ chỉ trả 410, không nhận serial/PIN, ghi DB hoặc cộng ví.
require_once dirname(__DIR__,2).'/services/card_topup.php';
vynx_card_topup_retired();
