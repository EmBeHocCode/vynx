-- Academic Hosting simulation. Existing services and real wallet balances are retained.
ALTER TABLE purchased_hosting ADD COLUMN IF NOT EXISTS provider VARCHAR(12) NOT NULL DEFAULT 'live';

CREATE TABLE IF NOT EXISTS hosting_demo_wallets (
    user_id INT NOT NULL PRIMARY KEY,
    balance BIGINT NOT NULL DEFAULT 1000000
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hosting_demo_services (
    hosting_id INT NOT NULL PRIMARY KEY,
    domain_name VARCHAR(253) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL UNIQUE,
    settings_json MEDIUMTEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hosting_demo_orders (
    operation_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
    user_id INT NOT NULL,
    payload_hash CHAR(64) CHARACTER SET ascii NOT NULL,
    hosting_id INT NOT NULL,
    amount BIGINT NOT NULL,
    response_json MEDIUMTEXT NOT NULL,
    created_at DATETIME NOT NULL,
    KEY idx_demo_order_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO options (`key`, value)
SELECT 'hosting_provider_mode', 'demo'
WHERE NOT EXISTS (SELECT 1 FROM options WHERE `key`='hosting_provider_mode');

-- Only populate an empty catalog; never replace existing packages or prices.
INSERT INTO hosting_packages (whm_id, package_name, name, disk_quota, bandwidth_limit, max_subdomains, max_parked_domains, max_addon_domains, status, price)
SELECT 0, plans.code, plans.name, plans.quota, '0', '10', '10', '10', 1, plans.price
FROM (
    SELECT 'demo_basic' AS code, 'Hosting Basic' AS name, '1024' AS quota, 20000 AS price
    UNION ALL SELECT 'demo_plus', 'Hosting Plus', '2048', 40000
    UNION ALL SELECT 'demo_pro', 'Hosting Pro', '4096', 80000
) AS plans
WHERE NOT EXISTS (SELECT 1 FROM hosting_packages WHERE status=1);
