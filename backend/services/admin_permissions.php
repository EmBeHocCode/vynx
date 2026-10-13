<?php

if (!function_exists('vynx_admin_role')) {
    function vynx_admin_role(array $user): string
    {
        if (function_exists('vynx_is_ai_account') && vynx_is_ai_account($user)) {
            return 'ai_bot';
        }

        $role = strtolower(trim((string)($user['level'] ?? 'member')));
        return in_array($role, ['admin', 'sp_admin', 'staff', 'ai_bot'], true) ? $role : 'member';
    }
}

if (!function_exists('vynx_admin_role_label')) {
    function vynx_admin_role_label(array $user): string
    {
        return match (vynx_admin_role($user)) {
            'admin' => 'Admin tối cao',
            'sp_admin' => 'SP-Admin',
            'staff' => 'Staff',
            'ai_bot' => 'AI Bot',
            default => 'Member',
        };
    }
}

if (!function_exists('vynx_admin_can')) {
    function vynx_admin_can(array $user, string $permission): bool
    {
        if (empty($user['id']) || !empty($user['banned'])) {
            return false;
        }

        $role = vynx_admin_role($user);
        if ($role === 'ai_bot' || $role === 'member') {
            return false;
        }

        if ($role === 'admin') {
            return true;
        }

        $matrix = [
            'sp_admin' => [
                'admin.access', 'dashboard.view', 'ai.chat',
                'system.view',
                'users.view', 'users.write', 'users.delete',
                'finance.view', 'finance.proposal',
                'services.write',
                'ticket.write',
                'content.write',
                'coupon.write',
            ],
            'staff' => [
                'admin.access', 'dashboard.view', 'ai.chat',
                'users.view',
                'finance.view', 'finance.proposal',
                'services.write',
                'ticket.write',
                'content.write',
                'coupon.write',
            ],
        ];

        return in_array($permission, $matrix[$role] ?? [], true);
    }
}

if (!function_exists('vynx_admin_require')) {
    function vynx_admin_require(array $user, string $permission, bool $json = false): void
    {
        if (vynx_admin_can($user, $permission)) {
            return;
        }

        if ($json) {
            http_response_code(403);
            exit(function_exists('JsonMsg')
                ? JsonMsg('error', 'Bạn không có quyền thực hiện thao tác này.')
                : json_encode(['status' => 'error', 'msg' => 'Bạn không có quyền thực hiện thao tác này.'], JSON_UNESCAPED_UNICODE));
        }

        if (class_exists('Redirect')) {
            new Redirect('/');
            exit;
        }

        http_response_code(403);
        exit('Forbidden');
    }
}

if (!function_exists('vynx_admin_can_manage_user')) {
    function vynx_admin_can_manage_user(array $actor, array $target, array $changes = []): bool
    {
        $actorRole = vynx_admin_role($actor);
        $targetRole = vynx_admin_role($target);
        $actorId = (int)($actor['id'] ?? 0);
        $targetId = (int)($target['id'] ?? 0);

        if (!vynx_admin_can($actor, 'users.write')) {
            return false;
        }

        if (!empty($changes['delete']) && $actorId > 0 && $actorId === $targetId) {
            return false;
        }

        $newRole = array_key_exists('level', $changes)
            ? strtolower(trim((string)$changes['level']))
            : $targetRole;
        $newBanned = array_key_exists('banned', $changes) ? (string)$changes['banned'] : (string)($target['banned'] ?? '0');

        if ($actorRole !== 'admin') {
            if (in_array($targetRole, ['admin', 'ai_bot'], true)) {
                return false;
            }
            if (in_array($newRole, ['admin', 'ai_bot'], true)) {
                return false;
            }
        }

        if ($actorRole === 'admin' && $actorId > 0 && $actorId === $targetId) {
            if ($newRole !== 'admin' || $newBanned === '1') {
                return false;
            }
        }

        return true;
    }
}
