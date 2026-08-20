<?php
declare(strict_types=1);

function vynx_order_ensure_schema(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    $db = vynx_db();
    $db->exec("CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        order_code VARCHAR(60) NOT NULL UNIQUE,
        product_id INT NULL,
        product_name VARCHAR(180) NULL,
        total_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
        billing_months INT NOT NULL DEFAULT 1,
        status ENUM('pending','paid','processing','completed','cancelled','failed') NOT NULL DEFAULT 'processing',
        vps_cpu VARCHAR(40) NULL,
        vps_ram VARCHAR(40) NULL,
        vps_disk VARCHAR(60) NULL,
        vps_bandwidth VARCHAR(80) NULL,
        vps_price DECIMAL(15,2) NULL,
        os VARCHAR(120) NULL,
        hostname VARCHAR(120) NULL,
        server_ip VARCHAR(45) NULL,
        ssh_username VARCHAR(80) NULL,
        ssh_port INT NULL,
        vps_region VARCHAR(80) NULL,
        setup_note TEXT NULL,
        activated_at DATETIME NULL,
        expires_at DATETIME NULL,
        completed_at DATETIME NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        deleted_at DATETIME NULL,
        CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        CONSTRAINT fk_orders_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
        INDEX idx_orders_user_created (user_id, created_at),
        INDEX idx_orders_status (status),
        INDEX idx_orders_vps_lifecycle (status, expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        product_id INT NULL,
        product_name VARCHAR(180) NULL,
        quantity INT NOT NULL DEFAULT 1,
        unit_price DECIMAL(15,2) NOT NULL DEFAULT 0,
        total_price DECIMAL(15,2) NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
        CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
        INDEX idx_order_items_order (order_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS wallet_transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        transaction_code VARCHAR(60) NOT NULL UNIQUE,
        transaction_type ENUM('deposit','spend','refund','adjustment') NOT NULL DEFAULT 'deposit',
        payment_method VARCHAR(40) NOT NULL DEFAULT 'wallet',
        direction ENUM('credit','debit') NOT NULL DEFAULT 'credit',
        amount DECIMAL(15,2) NOT NULL DEFAULT 0,
        balance_before DECIMAL(15,2) NOT NULL DEFAULT 0,
        balance_after DECIMAL(15,2) NOT NULL DEFAULT 0,
        status ENUM('pending','completed','failed') NOT NULL DEFAULT 'completed',
        description VARCHAR(255) NULL,
        provider VARCHAR(40) NULL,
        external_reference VARCHAR(120) NULL,
        completed_at DATETIME NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_wallet_transactions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_wallet_user_created (user_id, created_at),
        INDEX idx_wallet_status_type (status, transaction_type)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $ready = true;
}

function vynx_order_status_label(string $status): string
{
    return [
        'pending' => 'Chờ thanh toán',
        'paid' => 'Đã thanh toán',
        'processing' => 'Đang setup',
        'completed' => 'Đã sẵn sàng',
        'cancelled' => 'Đã hủy',
        'failed' => 'Lỗi xử lý',
    ][strtolower(trim($status))] ?? 'Đang xử lý';
}

function vynx_order_status_class(string $status): string
{
    return match (strtolower(trim($status))) {
        'completed' => 'is-success',
        'processing', 'paid' => 'is-warning',
        'cancelled', 'failed' => 'is-danger',
        default => 'is-muted',
    };
}

function vynx_order_base_config(array $product): array
{
    $specs = (string) ($product['specs'] ?? '');
    $cpu = preg_match('/CPU:\s*(\d+)/i', $specs, $match) ? (int) $match[1] : 1;
    $ram = preg_match('/RAM:\s*(\d+)/i', $specs, $match) ? (int) $match[1] : 1;
    $disk = preg_match('/(?:Disk|SSD|NVMe|Storage):\s*(\d+)/i', $specs, $match) ? (int) $match[1] : 20;
    $bandwidth = preg_match('/Bandwidth:\s*([^\r\n]+)/i', $specs, $match) ? trim((string) $match[1]) : 'Theo gói';

    return [
        'cpu' => max(1, $cpu) . ' vCPU',
        'ram' => max(1, $ram) . ' GB RAM',
        'disk' => max(10, $disk) . ' GB NVMe',
        'bandwidth' => $bandwidth !== '' ? $bandwidth : 'Theo gói',
    ];
}

function vynx_generate_code(string $prefix, string $table, string $column): string
{
    do {
        $code = $prefix . '-' . date('YmdHis') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $stmt = vynx_db()->prepare("SELECT id FROM {$table} WHERE {$column} = :code LIMIT 1");
        $stmt->execute(['code' => $code]);
    } while ($stmt->fetch());

    return $code;
}

function vynx_create_wallet_deposit(int $userId, float $amount, string $note = ''): bool
{
    vynx_order_ensure_schema();
    $amount = round($amount, 2);
    if ($userId <= 0 || $amount < 10000 || $amount > 20000000) {
        return false;
    }

    $db = vynx_db();
    try {
        $db->beginTransaction();
        $stmt = $db->prepare('SELECT id, COALESCE(wallet_balance, 0) AS wallet_balance FROM users WHERE id = :id AND deleted_at IS NULL LIMIT 1 FOR UPDATE');
        $stmt->execute(['id' => $userId]);
        $user = $stmt->fetch();
        if (!$user) {
            $db->rollBack();
            return false;
        }

        $before = (float) ($user['wallet_balance'] ?? 0);
        $after = $before + $amount;
        $db->prepare('UPDATE users SET wallet_balance = :balance, updated_at = NOW() WHERE id = :id')->execute([
            'balance' => $after,
            'id' => $userId,
        ]);
        $db->prepare('INSERT INTO wallet_transactions (user_id, transaction_code, transaction_type, payment_method, direction, amount, balance_before, balance_after, status, description, completed_at, created_at, updated_at)
            VALUES (:user_id, :code, "deposit", "manual", "credit", :amount, :before_balance, :after_balance, "completed", :description, NOW(), NOW(), NOW())')->execute([
            'user_id' => $userId,
            'code' => vynx_generate_code('WAL', 'wallet_transactions', 'transaction_code'),
            'amount' => $amount,
            'before_balance' => $before,
            'after_balance' => $after,
            'description' => $note !== '' ? $note : 'Nạp ví tài khoản',
        ]);

        $db->commit();
        return true;
    } catch (Throwable) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        return false;
    }
}

function vynx_checkout_create_order(int $userId, int $productId, int $months, string $os, string $setupNote = ''): array
{
    vynx_order_ensure_schema();

    $months = in_array($months, [1, 3, 6, 12], true) ? $months : 1;
    $os = trim($os) !== '' ? mb_substr(trim($os), 0, 120) : 'Ubuntu 22.04 LTS';
    $setupNote = mb_substr(trim($setupNote), 0, 1000);
    $product = vynx_product_find($productId);

    if ($userId <= 0 || !$product) {
        return ['ok' => false, 'status' => 'not_found'];
    }
    if ((string) ($product['stock_status'] ?? 'in_stock') !== 'in_stock') {
        return ['ok' => false, 'status' => 'out_of_stock'];
    }

    $unitPrice = (float) ($product['price'] ?? 0);
    $total = round($unitPrice * $months, 2);
    if ($total <= 0) {
        return ['ok' => false, 'status' => 'invalid_price'];
    }

    $db = vynx_db();
    $config = vynx_order_base_config($product);

    try {
        $db->beginTransaction();

        $userStmt = $db->prepare('SELECT id, COALESCE(wallet_balance, 0) AS wallet_balance FROM users WHERE id = :id AND deleted_at IS NULL LIMIT 1 FOR UPDATE');
        $userStmt->execute(['id' => $userId]);
        $user = $userStmt->fetch();
        if (!$user) {
            $db->rollBack();
            return ['ok' => false, 'status' => 'user_not_found'];
        }

        $balanceBefore = (float) ($user['wallet_balance'] ?? 0);
        if ($balanceBefore + 0.009 < $total) {
            $db->rollBack();
            return ['ok' => false, 'status' => 'insufficient_balance', 'need' => $total - $balanceBefore, 'total' => $total];
        }

        $balanceAfter = $balanceBefore - $total;
        $orderCode = vynx_generate_code('ORD', 'orders', 'order_code');
        $hostname = 'vynx-' . strtolower(substr(hash('crc32b', $orderCode), 0, 6));

        $orderStmt = $db->prepare('INSERT INTO orders (user_id, order_code, product_id, product_name, total_amount, billing_months, status, vps_cpu, vps_ram, vps_disk, vps_bandwidth, vps_price, os, hostname, setup_note, created_at, updated_at)
            VALUES (:user_id, :order_code, :product_id, :product_name, :total_amount, :billing_months, "processing", :vps_cpu, :vps_ram, :vps_disk, :vps_bandwidth, :vps_price, :os, :hostname, :setup_note, NOW(), NOW())');
        $orderStmt->execute([
            'user_id' => $userId,
            'order_code' => $orderCode,
            'product_id' => $productId,
            'product_name' => (string) ($product['name'] ?? 'Cloud VPS'),
            'total_amount' => $total,
            'billing_months' => $months,
            'vps_cpu' => $config['cpu'],
            'vps_ram' => $config['ram'],
            'vps_disk' => $config['disk'],
            'vps_bandwidth' => $config['bandwidth'],
            'vps_price' => $unitPrice,
            'os' => $os,
            'hostname' => $hostname,
            'setup_note' => $setupNote !== '' ? $setupNote : null,
        ]);
        $orderId = (int) $db->lastInsertId();

        $db->prepare('INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, total_price, created_at)
            VALUES (:order_id, :product_id, :product_name, 1, :unit_price, :total_price, NOW())')->execute([
            'order_id' => $orderId,
            'product_id' => $productId,
            'product_name' => (string) ($product['name'] ?? 'Cloud VPS'),
            'unit_price' => $unitPrice,
            'total_price' => $total,
        ]);

        $db->prepare('UPDATE users SET wallet_balance = :balance, updated_at = NOW() WHERE id = :id')->execute([
            'balance' => $balanceAfter,
            'id' => $userId,
        ]);

        $db->prepare('INSERT INTO wallet_transactions (user_id, transaction_code, transaction_type, payment_method, direction, amount, balance_before, balance_after, status, description, external_reference, completed_at, created_at, updated_at)
            VALUES (:user_id, :code, "spend", "wallet", "debit", :amount, :before_balance, :after_balance, "completed", :description, :external_reference, NOW(), NOW(), NOW())')->execute([
            'user_id' => $userId,
            'code' => vynx_generate_code('WAL', 'wallet_transactions', 'transaction_code'),
            'amount' => $total,
            'before_balance' => $balanceBefore,
            'after_balance' => $balanceAfter,
            'description' => 'Thanh toán gói ' . (string) ($product['name'] ?? 'Cloud VPS'),
            'external_reference' => 'order:' . $orderId,
        ]);

        $db->commit();

        return ['ok' => true, 'order_id' => $orderId, 'order_code' => $orderCode, 'total' => $total];
    } catch (Throwable) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        return ['ok' => false, 'status' => 'failed'];
    }
}

function vynx_user_orders(int $userId, int $limit = 20): array
{
    vynx_order_ensure_schema();
    $stmt = vynx_db()->prepare('SELECT o.*, p.slug AS product_slug
        FROM orders o
        LEFT JOIN products p ON p.id = o.product_id
        WHERE o.user_id = :user_id AND o.deleted_at IS NULL
        ORDER BY o.created_at DESC, o.id DESC
        LIMIT :limit');
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll() ?: [];
}

function vynx_user_wallet_transactions(int $userId, int $limit = 20): array
{
    vynx_order_ensure_schema();
    $stmt = vynx_db()->prepare('SELECT * FROM wallet_transactions WHERE user_id = :user_id ORDER BY created_at DESC, id DESC LIMIT :limit');
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll() ?: [];
}

function vynx_user_vps_services(int $userId, int $limit = 20): array
{
    vynx_order_ensure_schema();
    $stmt = vynx_db()->prepare("SELECT * FROM orders
        WHERE user_id = :user_id
          AND deleted_at IS NULL
          AND (COALESCE(vps_cpu, '') <> '' OR COALESCE(product_name, '') LIKE '%VPS%' OR COALESCE(product_name, '') LIKE '%Cloud%')
        ORDER BY created_at DESC, id DESC
        LIMIT :limit");
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll() ?: [];
}

function vynx_order_find_for_user(int $orderId, int $userId): ?array
{
    vynx_order_ensure_schema();
    $stmt = vynx_db()->prepare('SELECT o.*, p.specs AS product_specs, p.short_description AS product_short_description
        FROM orders o
        LEFT JOIN products p ON p.id = o.product_id
        WHERE o.id = :id AND o.user_id = :user_id AND o.deleted_at IS NULL
        LIMIT 1');
    $stmt->execute(['id' => $orderId, 'user_id' => $userId]);
    $order = $stmt->fetch();
    return is_array($order) ? $order : null;
}
