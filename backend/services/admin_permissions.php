<?php
/*
 * VYNX-FEATURE: ADMIN_DASHBOARD | Dashboard quản trị
 * VYNX-FEATURE: ADMIN_PERMISSIONS | Tài khoản và phân quyền quản trị
 * VYNX-FEATURE: AI_ACCOUNT | Danh tính tài khoản AI không phải quản trị viên
 * VYNX-FEATURE: ADMIN_WALLET | Điều chỉnh số dư tài khoản bởi quản trị
 */

if (!function_exists('vynx_admin_role')) {
    function vynx_admin_role(array $user): string
    {
        // VYNX-FEATURE: ADMIN_PERMISSIONS | Chuẩn hóa level về role đã biết; chuỗi lạ về member, không suy quyền từ tên hiển thị.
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
    /* VYNX-FEATURE: ADMIN_PERMISSIONS
     * Tra quyền theo tài khoản/role thực tế; bị khóa, member hoặc ai_bot không mặc định có quyền quản trị.
     */
    function vynx_admin_can(array $user, string $permission): bool
    {
        if (empty($user['id']) || !empty($user['banned'])) {
            return false;
        }

        $role = vynx_admin_role($user);
        // VYNX-FEATURE: AI_ACCOUNT | Tài khoản bot không được biến thành admin chỉ vì xuất hiện trong khu vực quản trị.
        if ($role === 'ai_bot' || $role === 'member') {
            return false;
        }

        if ($role === 'admin') {
            // VYNX-FEATURE: ADMIN_PERMISSIONS | Admin tối cao được mọi permission qua helper này, kể cả tên chưa nằm trong matrix.
            // Vì vậy caller phải dùng permission cố định của nghiệp vụ, không lấy tên quyền tùy ý từ request.
            return true;
        }

        // VYNX-FEATURE: ADMIN_PERMISSIONS | Role còn lại chỉ được dùng các quyền liệt kê; quyền không có trong bảng bị từ chối.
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
        // VYNX-FEATURE: ADMIN_PERMISSIONS | Helper chỉ kiểm quyền; không thay kiểm CSRF, tham số, sở hữu tài nguyên hoặc trạng thái giao dịch.
        if (vynx_admin_can($user, $permission)) {
            return;
        }

        // VYNX-FEATURE: ADMIN_PERMISSIONS | Endpoint JSON trả HTTP 403; trang HTML dùng nhánh từ chối/điều hướng bên dưới.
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
    /* VYNX-FEATURE: ADMIN_PERMISSIONS
     * Chặn sửa tài khoản hoặc nâng role ngoài thẩm quyền; tránh tự xóa/khóa tài khoản quản trị của mình.
     */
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
            // VYNX-FEATURE: ADMIN_PERMISSIONS | Không tự xóa chính mình dù đang có users.delete; tránh mất phiên quản trị đang dùng.
            return false;
        }

        $newRole = array_key_exists('level', $changes)
            // VYNX-FEATURE: ADMIN_PERMISSIONS | So cả role hiện tại và role dự kiến; hàm kiểm quyền này không thay validator allowlist role đầu vào.
            ? strtolower(trim((string)$changes['level']))
            : $targetRole;
        $newBanned = array_key_exists('banned', $changes) ? (string)$changes['banned'] : (string)($target['banned'] ?? '0');

        // VYNX-FEATURE: ADMIN_PERMISSIONS | Người không phải admin tối cao không được sửa tài khoản admin/bot hoặc nâng lên hai role đó.
        if ($actorRole !== 'admin') {
            if (in_array($targetRole, ['admin', 'ai_bot'], true)) {
                return false;
            }
            if (in_array($newRole, ['admin', 'ai_bot'], true)) {
                return false;
            }
        }

        // VYNX-FEATURE: ADMIN_PERMISSIONS | Chặn tự hạ quyền hoặc tự khóa admin đang thao tác, tránh mất lối quản trị.
        if ($actorRole === 'admin' && $actorId > 0 && $actorId === $targetId) {
            if ($newRole !== 'admin' || $newBanned === '1') {
                return false;
            }
        }

        return true;
    }
}
