<?php
require dirname(__DIR__) . '/backend/services/admin_permissions.php';

$checks = 0;
function rbac_check(string $name, bool $pass): void
{
    global $checks;
    if (!$pass) {
        throw new RuntimeException('FAIL: ' . $name);
    }
    ++$checks;
    echo 'PASS: ' . $name . PHP_EOL;
}

$admin = ['id' => 1, 'level' => 'admin', 'banned' => 0];
$spAdmin = ['id' => 2, 'level' => 'sp_admin', 'banned' => 0];
$staff = ['id' => 3, 'level' => 'staff', 'banned' => 0];
$bot = ['id' => 4, 'level' => 'ai_bot', 'banned' => 0];
$member = ['id' => 5, 'level' => 'member', 'banned' => 0];

rbac_check('Admin keeps full access', vynx_admin_can($admin, 'system.write') && vynx_admin_can($admin, 'finance.write') && vynx_admin_can($admin, 'ai.chat'));
rbac_check('Quản trị nghiệp vụ can operate business but cannot write system', vynx_admin_can($spAdmin, 'services.write') && vynx_admin_can($spAdmin, 'finance.proposal') && !vynx_admin_can($spAdmin, 'system.write'));
rbac_check('Staff can propose finance but cannot directly mutate money', vynx_admin_can($staff, 'finance.proposal') && vynx_admin_can($staff, 'finance.view') && !vynx_admin_can($staff, 'finance.write'));
rbac_check('AI bot cannot enter admin UI or chat as admin', !vynx_admin_can($bot, 'admin.access') && !vynx_admin_can($bot, 'ai.chat'));
rbac_check('Member, missing id and banned accounts are denied', !vynx_admin_can($member, 'admin.access') && !vynx_admin_can(['level' => 'admin'], 'admin.access') && !vynx_admin_can(['id' => 6, 'level' => 'admin', 'banned' => 1], 'admin.access'));

rbac_check('Quản trị nghiệp vụ cannot manage admin tối cao or bot targets',
    !vynx_admin_can_manage_user($spAdmin, $admin, ['level' => 'member'])
    && !vynx_admin_can_manage_user($spAdmin, $bot, ['banned' => '1'])
);
rbac_check('Staff cannot edit user records', !vynx_admin_can_manage_user($staff, $member, ['level' => 'member']));
rbac_check('Super admin cannot self-demote, self-ban or self-delete',
    !vynx_admin_can_manage_user($admin, $admin, ['level' => 'staff'])
    && !vynx_admin_can_manage_user($admin, $admin, ['banned' => '1'])
    && !vynx_admin_can_manage_user($admin, $admin, ['delete' => true])
);
rbac_check('Super admin can manage normal users', vynx_admin_can_manage_user($admin, $member, ['level' => 'staff']));

echo "Result: $checks/$checks passed." . PHP_EOL;
