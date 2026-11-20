<?php
// VYNX-FEATURE: CARD_TOPUP_RETIRED | Kể cả callback ký hợp lệ cũng không còn quyền cập nhật ví.
require_once dirname(__DIR__,2).'/services/card_topup.php';
vynx_card_topup_retired();
