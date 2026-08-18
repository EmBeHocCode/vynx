<?php
$flashMessages = function_exists('vynx_flash_messages') ? vynx_flash_messages() : [];
?>
<?php if ($flashMessages !== []): ?>
    <div class="vynx-flash-stack" role="status" aria-live="polite">
        <?php foreach ($flashMessages as $message): ?>
            <?php
            $type = preg_replace('/[^a-z]/', '', (string) ($message['type'] ?? 'info')) ?: 'info';
            $text = (string) ($message['message'] ?? '');
            ?>
            <div class="vynx-flash vynx-flash--<?= vc_e($type) ?>">
                <?= str_contains($text, '<a ') ? $text : vc_e($text) ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
