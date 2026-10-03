<?php

// Pause new submissions only; existing provider callbacks must still settle pending cards.
const VYNX_CARD_TOPUP_ENABLED = false;
const VYNX_CARD_TOPUP_PAUSED_MESSAGE = 'Tính năng nạp thẻ cào tạm ngưng hoạt động.';

function card_topup_label(): string
{
    return VYNX_CARD_TOPUP_ENABLED ? 'Nạp thẻ cào' : 'Nạp thẻ cào - Tạm đóng';
}
