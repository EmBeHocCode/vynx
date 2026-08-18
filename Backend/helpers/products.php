<?php
declare(strict_types=1);

function vynx_money(float $amount): string
{
    return number_format($amount, 0, ',', '.') . 'đ';
}

function vynx_catalog_categories(): array
{
    $stmt = vynx_db()->query(
        "SELECT id, name, slug, description
         FROM categories
         WHERE status = 'active' AND deleted_at IS NULL
         ORDER BY display_order ASC, id ASC"
    );

    return $stmt->fetchAll() ?: [];
}

function vynx_catalog_products(array $filters = []): array
{
    $where = ["p.status = 'active'", "p.deleted_at IS NULL", "c.status = 'active'", "c.deleted_at IS NULL"];
    $params = [];

    if (!empty($filters['category'])) {
        $where[] = 'c.slug = :category';
        $params['category'] = (string) $filters['category'];
    }

    if (!empty($filters['q'])) {
        $where[] = '(p.name LIKE :q OR p.short_description LIKE :q OR p.description LIKE :q OR p.specs LIKE :q)';
        $params['q'] = '%' . (string) $filters['q'] . '%';
    }

    $orderBy = match ((string) ($filters['sort'] ?? 'featured')) {
        'price_asc' => 'p.price ASC, p.display_order ASC',
        'price_desc' => 'p.price DESC, p.display_order ASC',
        'latest' => 'p.created_at DESC, p.id DESC',
        default => 'p.is_featured DESC, p.display_order ASC, p.price ASC',
    };

    $sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug
            FROM products p
            INNER JOIN categories c ON c.id = p.category_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY {$orderBy}";

    $stmt = vynx_db()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll() ?: [];
}

function vynx_product_find(int $id): ?array
{
    $stmt = vynx_db()->prepare(
        "SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM products p
         INNER JOIN categories c ON c.id = p.category_id
         WHERE p.id = :id AND p.status = 'active' AND p.deleted_at IS NULL
         LIMIT 1"
    );
    $stmt->execute(['id' => $id]);
    $product = $stmt->fetch();

    return is_array($product) ? $product : null;
}

function vynx_product_specs(array $product): array
{
    $specs = [];
    $lines = preg_split('/\r\n|\r|\n/', trim((string) ($product['specs'] ?? ''))) ?: [];

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }

        if (str_contains($line, ':')) {
            [$label, $value] = array_map('trim', explode(':', $line, 2));
            $specs[] = ['label' => $label, 'value' => $value];
            continue;
        }

        $specs[] = ['label' => 'Thông số', 'value' => $line];
    }

    return $specs;
}

function vynx_product_primary_specs(array $product): array
{
    $wanted = ['CPU', 'RAM', 'Disk', 'Bandwidth'];
    $items = [];

    foreach (vynx_product_specs($product) as $spec) {
        foreach ($wanted as $key) {
            if (stripos($spec['label'], $key) !== false && !isset($items[$key])) {
                $items[$key] = $spec['value'];
            }
        }
    }

    return $items;
}
