<?php
/*
 * VYNX-FEATURE: LEGAL_POLICIES | Chính sách và chấp thuận phiên bản
 * VYNX-FEATURE: REFUND_BOUNDARY | Yêu cầu hoàn tiền và ranh giới tự động
 */

/**
 * Các hàm quản lý chính sách theo phiên bản của website Vynx.
 *
 * Không sửa nội dung phiên bản chính sách đã xuất bản. Khi cần thay đổi, thêm một
 * phiên bản mới trong legal_default_documents() thay vì sửa bản người dùng đã chấp thuận.
 */

function legal_default_documents(): array
{
    // VYNX-FEATURE: LEGAL_POLICIES | Năm bộ nội dung seed cho đồ án; bản đang có hiệu lực phải đọc từ DB, không suy từ mảng mặc định này.
    // Mô tả SLA/provider/hoàn tiền là nội dung chính sách, không chứng minh hệ thống đã triển khai mọi khả năng nêu trong văn bản.
    return [
        'terms' => [
            'document_type' => 'terms',
            'slug' => 'terms',
            'version' => '1.0',
            'title' => 'Điều khoản sử dụng',
            'summary' => 'Quy định về tài khoản, giao dịch và trách nhiệm khi sử dụng Vynx.',
            'effective_at' => '2026-09-12 00:00:00',
            'sections' => [
                ['title' => '1. Phạm vi áp dụng', 'paragraphs' => [
                    'Điều khoản này áp dụng khi bạn truy cập, tạo tài khoản hoặc sử dụng dịch vụ được giới thiệu trên Vynx. Đây là website đồ án mô phỏng quy trình thương mại điện tử cho dịch vụ cloud.',
                    'Một số dịch vụ được cung cấp thông qua hạ tầng và API của nhà cung cấp thứ ba. Khả năng cấp phát, vận hành và khôi phục có thể phụ thuộc nhà cung cấp tương ứng.',
                ]],
                ['title' => '2. Tài khoản người dùng', 'bullets' => [
                    'Bạn chịu trách nhiệm cung cấp thông tin chính xác và bảo vệ thông tin đăng nhập.',
                    'Không chia sẻ tài khoản, mã 2FA hoặc sử dụng tài khoản để truy cập tài nguyên của người khác.',
                    'Vynx có thể tạm khóa tài khoản khi phát hiện dấu hiệu gian lận, tấn công hoặc vi phạm chính sách.',
                ]],
                ['title' => '3. Đặt hàng và thanh toán', 'paragraphs' => [
                    'Giá, chu kỳ và cấu hình hiển thị tại bước xác nhận là căn cứ của giao dịch. Đơn chỉ được coi là hoàn tất khi hệ thống ghi nhận thanh toán và trạng thái cấp phát thành công.',
                    'Khi nhà cung cấp trả lỗi hoặc trạng thái chưa xác định, đơn có thể được chuyển sang chờ xử lý để đối soát thay vì tự động tạo lại.',
                ]],
                ['title' => '4. Sử dụng hợp lệ', 'bullets' => [
                    'Không dùng dịch vụ cho mã độc, lừa đảo, spam, tấn công, dò quét trái phép hoặc nội dung vi phạm pháp luật.',
                    'Không gây ảnh hưởng bất thường tới hạ tầng dùng chung hoặc cố tình vượt giới hạn sản phẩm.',
                    'Người dùng tự chịu trách nhiệm với phần mềm, dữ liệu và cấu hình được triển khai trên dịch vụ của mình.',
                ]],
                ['title' => '5. Thay đổi và liên hệ', 'paragraphs' => [
                    'Mỗi phiên bản điều khoản có ngày hiệu lực riêng. Thay đổi quan trọng sẽ được thông báo và có thể yêu cầu người dùng xác nhận lại.',
                    'Câu hỏi hoặc khiếu nại có thể gửi qua hệ thống Ticket trong Console.',
                ]],
            ],
        ],
        'privacy' => [
            'document_type' => 'privacy',
            'slug' => 'privacy',
            'version' => '1.0',
            'title' => 'Chính sách bảo mật',
            'summary' => 'Cách Vynx thu thập, sử dụng, lưu giữ và bảo vệ dữ liệu cá nhân.',
            'effective_at' => '2026-09-12 00:00:00',
            'sections' => [
                ['title' => '1. Dữ liệu được xử lý', 'bullets' => [
                    'Thông tin tài khoản như username, email, tên hiển thị và phương thức đăng nhập.',
                    'Thông tin giao dịch, hóa đơn, dịch vụ đã mua và lịch sử hỗ trợ.',
                    'Dữ liệu kỹ thuật như IP, thiết bị, thời gian hoạt động và nhật ký bảo mật.',
                    'Nội dung người dùng chủ động gửi trong ticket, forum, chat hoặc phản hồi AI.',
                ]],
                ['title' => '2. Mục đích sử dụng', 'bullets' => [
                    'Xác thực tài khoản, xử lý giao dịch và bàn giao dịch vụ.',
                    'Hỗ trợ kỹ thuật, chống gian lận, bảo vệ hệ thống và điều tra lỗi.',
                    'Cải thiện sản phẩm và cung cấp phản hồi phù hợp khi người dùng sử dụng chatbot.',
                ]],
                ['title' => '3. Chia sẻ và nhà cung cấp', 'paragraphs' => [
                    'Vynx chỉ chuyển dữ liệu cần thiết cho nhà cung cấp hạ tầng, thanh toán, email hoặc AI khi chức năng tương ứng yêu cầu. Không gửi mật khẩu, token hay bí mật 2FA cho chatbot AI.',
                    'Nhà cung cấp có thể xử lý dữ liệu theo chính sách riêng của họ. Vynx cần lựa chọn và cấu hình nhà cung cấp phù hợp trước khi triển khai thật.',
                ]],
                ['title' => '4. Lưu giữ và bảo vệ', 'paragraphs' => [
                    'Dữ liệu được giữ trong thời gian cần thiết cho tài khoản, giao dịch, hỗ trợ và nghĩa vụ liên quan. Mật khẩu phải được băm; secret và credential phải nằm ngoài mã nguồn công khai.',
                ]],
                ['title' => '5. Quyền của người dùng', 'bullets' => [
                    'Yêu cầu xem, cập nhật hoặc chỉnh sửa thông tin tài khoản.',
                    'Yêu cầu giải thích về mục đích xử lý và bên nhận dữ liệu.',
                    'Yêu cầu xóa dữ liệu khi phù hợp với trạng thái dịch vụ và nghĩa vụ lưu giữ áp dụng.',
                    'Gửi khiếu nại qua Ticket nếu cho rằng dữ liệu bị xử lý không đúng.',
                ]],
            ],
        ],
        'payment-refund' => [
            'document_type' => 'payment_refund',
            'slug' => 'payment-refund',
            'version' => '1.0',
            'title' => 'Thanh toán, hủy và hoàn tiền',
            'summary' => 'Quy trình ghi nhận thanh toán, xử lý lỗi, hủy đơn và hoàn tiền.',
            'effective_at' => '2026-09-12 00:00:00',
            'sections' => [
                ['title' => '1. Ghi nhận thanh toán', 'paragraphs' => [
                    'Số tiền, chu kỳ, giảm giá và tổng thanh toán được hiển thị trước khi xác nhận. Giao dịch chỉ hoàn tất khi backend xác nhận và ghi nhận vào lịch sử.',
                ]],
                ['title' => '2. Đơn lỗi hoặc chưa rõ trạng thái', 'paragraphs' => [
                    'Nếu provider timeout hoặc chưa trả trạng thái rõ ràng, Vynx có thể tạm giữ đơn để đối soát. Người dùng không nên gửi lại liên tục vì có nguy cơ tạo yêu cầu trùng.',
                ]],
                ['title' => '3. Hoàn tiền', 'bullets' => [
                    'Khoản tiền bị trừ nhưng provider xác nhận cấp phát thất bại sẽ được đối soát và hoàn về số dư theo log giao dịch.',
                    'Dịch vụ đã cấp phát hoặc tài nguyên đã phát sinh chi phí chỉ được hoàn khi chính sách provider tương ứng cho phép.',
                    'Thời gian xử lý phụ thuộc phương thức thanh toán và kết quả đối soát.',
                ]],
                ['title' => '4. Hủy và gia hạn', 'paragraphs' => [
                    'Yêu cầu hủy không đồng nghĩa dữ liệu được giữ lại. Trước khi hủy hoặc hết hạn, người dùng cần tự sao lưu và kiểm tra chính sách của sản phẩm.',
                ]],
            ],
        ],
        'service' => [
            'document_type' => 'service',
            'slug' => 'service',
            'version' => '1.0',
            'title' => 'Chính sách dịch vụ',
            'summary' => 'Cấp phát, gia hạn, tạm ngưng, lưu dữ liệu và quy tắc sử dụng dịch vụ reseller.',
            'effective_at' => '2026-09-12 00:00:00',
            'sections' => [
                ['title' => '1. Mô hình reseller', 'paragraphs' => [
                    'Vynx cung cấp giao diện bán hàng, thanh toán, quản lý và hỗ trợ; tài nguyên hạ tầng có thể được cấp bởi nhà cung cấp thứ ba. Trạng thái cuối cùng của tài nguyên phụ thuộc khả năng và chính sách provider.',
                ]],
                ['title' => '2. Cấp phát và bàn giao', 'paragraphs' => [
                    'Thời gian cấp phát hiển thị là ước tính. Khi provider gặp lỗi, bảo trì hoặc hết tài nguyên, đơn sẽ được đối soát, chuyển cấu hình tương đương hoặc hoàn tiền theo kết quả xử lý.',
                ]],
                ['title' => '3. Hết hạn và tạm ngưng', 'paragraphs' => [
                    'Dịch vụ có thể bị dừng khi hết hạn. Thời gian grace period và thời điểm xóa phụ thuộc từng provider; Console sẽ hiển thị mốc áp dụng khi hệ thống có dữ liệu xác nhận.',
                    'Tắt nguồn VPS không mặc nhiên dừng tính phí vì tài nguyên vẫn có thể được provider giữ cho người dùng.',
                ]],
                ['title' => '4. Lưu và khôi phục dữ liệu', 'paragraphs' => [
                    'Khả năng lưu snapshot, mức phí và thời gian khôi phục chỉ áp dụng khi sản phẩm/provider hỗ trợ. Vynx không đảm bảo khôi phục sau deadline xóa đã thông báo.',
                ]],
                ['title' => '5. Trách nhiệm sao lưu', 'paragraphs' => [
                    'Người dùng cần duy trì bản sao lưu độc lập cho dữ liệu quan trọng. Snapshot của provider không thay thế chiến lược backup do người dùng kiểm soát.',
                ]],
            ],
        ],
        'support' => [
            'document_type' => 'support',
            'slug' => 'support',
            'version' => '1.0',
            'title' => 'SLA và hỗ trợ',
            'summary' => 'Kênh tiếp nhận, phạm vi hỗ trợ và cách ưu tiên yêu cầu kỹ thuật.',
            'effective_at' => '2026-09-12 00:00:00',
            'sections' => [
                ['title' => '1. Kênh hỗ trợ', 'paragraphs' => [
                    'Chatbot, ticket và cảnh báo có thể tiếp nhận yêu cầu 24/7. Điều này không đồng nghĩa luôn có kỹ thuật viên xử lý tức thời ngoài giờ.',
                ]],
                ['title' => '2. Thứ tự ưu tiên', 'bullets' => [
                    'P1: mất dịch vụ diện rộng hoặc nghi vấn bảo mật.',
                    'P2: một dịch vụ chính ngừng hoạt động hoặc suy giảm nghiêm trọng.',
                    'P3: thanh toán, cấu hình và hướng dẫn sử dụng.',
                    'P4: tư vấn gói hoặc yêu cầu không khẩn cấp.',
                ]],
                ['title' => '3. Phạm vi hỗ trợ', 'paragraphs' => [
                    'Vynx hỗ trợ tài khoản, thanh toán, trạng thái dịch vụ và các thao tác Console. Phần mềm tùy chỉnh do khách cài đặt có thể cần dịch vụ hỗ trợ riêng.',
                ]],
                ['title' => '4. Escalation', 'paragraphs' => [
                    'Sự cố thuộc hạ tầng provider sẽ được Vynx tổng hợp thông tin và chuyển tiếp. Thời gian xử lý cuối cùng phụ thuộc phản hồi của provider.',
                ]],
            ],
        ],
    ];
}

function legal_ensure_storage($db): void
{
    // VYNX-FEATURE: LEGAL_POLICIES | Có CREATE TABLE và seed dữ liệu khi được gọi, không phải hàm đọc thuần; ready chỉ cache trong request.
    static $ready = false;
    if ($ready) {
        return;
    }

    $db->query("CREATE TABLE IF NOT EXISTS `legal_documents` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `document_type` VARCHAR(40) NOT NULL,
        `slug` VARCHAR(64) NOT NULL,
        `version` VARCHAR(20) NOT NULL,
        `title` VARCHAR(180) NOT NULL,
        `summary` VARCHAR(500) NOT NULL,
        `content_json` LONGTEXT NOT NULL,
        `content_hash` CHAR(64) NOT NULL,
        `status` VARCHAR(20) NOT NULL DEFAULT 'active',
        `effective_at` DATETIME NOT NULL,
        `published_at` DATETIME NOT NULL,
        `created_at` DATETIME NOT NULL,
        `updated_at` DATETIME NOT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_legal_document_version` (`slug`, `version`),
        KEY `idx_legal_document_active` (`document_type`, `status`, `effective_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->query("CREATE TABLE IF NOT EXISTS `legal_acceptances` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `user_id` INT NOT NULL,
        `document_id` BIGINT UNSIGNED NOT NULL,
        `context` VARCHAR(40) NOT NULL,
        `reference_type` VARCHAR(40) DEFAULT NULL,
        `reference_id` VARCHAR(80) DEFAULT NULL,
        `content_hash` CHAR(64) NOT NULL,
        `ip_address` VARCHAR(45) DEFAULT NULL,
        `user_agent` VARCHAR(500) DEFAULT NULL,
        `accepted_at` DATETIME NOT NULL,
        PRIMARY KEY (`id`),
        KEY `idx_legal_acceptance_user` (`user_id`, `accepted_at`),
        KEY `idx_legal_acceptance_document` (`document_id`, `user_id`),
        CONSTRAINT `fk_legal_acceptance_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
        CONSTRAINT `fk_legal_acceptance_document` FOREIGN KEY (`document_id`) REFERENCES `legal_documents` (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    foreach (legal_default_documents() as $document) {
        // VYNX-FEATURE: LEGAL_POLICIES | Hash JSON và chỉ INSERT slug/version còn thiếu, không sửa nội dung version đã phát hành.
        $contentJson = json_encode($document['sections'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $contentHash = hash('sha256', $contentJson);
        $existing = $db->get_row_safe(
            'SELECT `id` FROM `legal_documents` WHERE `slug` = ? AND `version` = ? LIMIT 1',
            [$document['slug'], $document['version']]
        );

        if (!$existing) {
            $now = date('Y-m-d H:i:s');
            $db->insert_safe('legal_documents', [
                'document_type' => $document['document_type'],
                'slug' => $document['slug'],
                'version' => $document['version'],
                'title' => $document['title'],
                'summary' => $document['summary'],
                'content_json' => $contentJson,
                'content_hash' => $contentHash,
                'status' => 'active',
                'effective_at' => $document['effective_at'],
                'published_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    $ready = true;
}

function legal_publish_admin_privacy($db, string $html): void
{
    // VYNX-FEATURE: LEGAL_POLICIES | Tạo phiên bản privacy bất biến mới khi hash đổi; caller chịu transaction và quyền quản trị.
    $contentJson = json_encode(['html' => $html], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $contentHash = hash('sha256', $contentJson);
    $existing = $db->get_row_safe("SELECT * FROM `legal_documents` WHERE `slug` = ? AND `status` = 'active' AND `effective_at` <= NOW() ORDER BY `effective_at` DESC, `id` DESC LIMIT 1 FOR UPDATE", ['privacy']);
    // VYNX-FEATURE: LEGAL_POLICIES | Khóa bản hiệu lực hiện tại để so hash; bản mới ưu tiên theo effective_at rồi ID, không xóa lịch sử cũ.
    if (($existing['content_hash'] ?? '') === $contentHash) return;
    $now = date('Y-m-d H:i:s');
    $saved = $db->insert_safe('legal_documents', [
        'document_type' => 'privacy', 'slug' => 'privacy',
        'version' => date('ymdHis') . '-' . bin2hex(random_bytes(3)),
        'title' => $existing['title'] ?? 'Chính sách bảo mật',
        'summary' => $existing['summary'] ?? '',
        'content_json' => $contentJson, 'content_hash' => $contentHash, 'status' => 'active',
        'effective_at' => $now, 'published_at' => $now, 'created_at' => $now, 'updated_at' => $now,
    ]);
    if (!$saved) throw new RuntimeException('Không thể phát hành chính sách.');
}

/* VYNX-FEATURE: LEGAL_POLICIES
 * Đọc phiên bản chính sách đang có hiệu lực; bản mặc định trong source chưa phải nội dung đang xuất bản.
 */
function legal_get_active_documents($db, array $types = []): array
{
    legal_ensure_storage($db);
    $documents = [];
    $defaults = legal_default_documents();
    $wantedTypes = $types ?: array_column($defaults, 'document_type');

    foreach ($wantedTypes as $type) {
        $row = $db->get_row_safe(
            "SELECT * FROM `legal_documents`
             WHERE `document_type` = ? AND `status` = 'active' AND `effective_at` <= NOW()
             ORDER BY `effective_at` DESC, `id` DESC LIMIT 1",
            [$type]
        );
        if ($row) {
            $row['sections'] = json_decode((string)$row['content_json'], true) ?: [];
            $documents[$type] = $row;
        }
    }

    return $documents;
}

function legal_get_active_document_by_slug($db, string $slug)
{
    // VYNX-FEATURE: LEGAL_POLICIES | Bind slug và chỉ chọn active đã tới ngày hiệu lực; chưa có bản phù hợp trả false.
    legal_ensure_storage($db);
    $row = $db->get_row_safe(
        "SELECT * FROM `legal_documents`
         WHERE `slug` = ? AND `status` = 'active' AND `effective_at` <= NOW()
         ORDER BY `effective_at` DESC, `id` DESC LIMIT 1",
        [$slug]
    );
    if (!$row) {
        return false;
    }
    $row['sections'] = json_decode((string)$row['content_json'], true) ?: [];
    return $row;
}

/* VYNX-FEATURE: LEGAL_POLICIES
 * Ghi nhận người dùng đã chấp thuận đúng các phiên bản chính sách tại ngữ cảnh thao tác.
 */
function legal_record_acceptances(
    $db,
    int $userId,
    array $types,
    string $context,
    ?string $referenceType = null,
    ?string $referenceId = null
): bool {
    if ($userId <= 0 || $context === '') {
        return false;
    }

    $documents = legal_get_active_documents($db, $types);
    if (count($documents) !== count(array_unique($types))) {
        // VYNX-FEATURE: LEGAL_POLICIES | Thiếu một loại tài liệu yêu cầu thì không ghi nhận chấp thuận như đã đủ bộ.
        return false;
    }

    foreach ($documents as $document) {
        $alreadyAccepted = false;
        // VYNX-FEATURE: LEGAL_POLICIES | Register/account_consent bỏ lần lặp cùng version; console_entry chỉ bỏ lặp trong 24 giờ.
        // Các context khác vẫn tạo bằng chứng riêng gắn giao dịch; vòng lặp không tự mở transaction cho cả bộ.
        if ($context === 'account_consent' || $context === 'register') {
            $alreadyAccepted = (bool)$db->get_row_safe(
                'SELECT `id` FROM `legal_acceptances` WHERE `user_id` = ? AND `document_id` = ? LIMIT 1',
                [$userId, (int)$document['id']]
            );
        } elseif ($context === 'console_entry') {
            $alreadyAccepted = (bool)$db->get_row_safe(
                "SELECT `id` FROM `legal_acceptances`
                 WHERE `user_id` = ? AND `document_id` = ? AND `context` = 'console_entry'
                   AND `accepted_at` >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                 LIMIT 1",
                [$userId, (int)$document['id']]
            );
        }

        if ($alreadyAccepted) {
            continue;
        }

        // [Lưu chấp thuận có phiên bản] document_id trỏ bản nội dung, content_hash chứng minh đúng nội dung khách đã đồng ý.
        // reference_type/id gắn chấp thuận với đơn cụ thể, không chỉ lưu một checkbox chung cho mọi lần mua.
        $inserted = $db->insert_safe('legal_acceptances', [
            // VYNX-FEATURE: LEGAL_POLICIES | Lưu ID/hash version, context/reference và dấu vết IP/device, không chỉ một cờ đồng ý chung.
            'user_id' => $userId,
            'document_id' => (int)$document['id'],
            'context' => substr($context, 0, 40),
            'reference_type' => $referenceType !== null ? substr($referenceType, 0, 40) : null,
            'reference_id' => $referenceId !== null ? substr($referenceId, 0, 80) : null,
            'content_hash' => (string)$document['content_hash'],
            'ip_address' => function_exists('myip') ? myip() : ($_SERVER['REMOTE_ADDR'] ?? null),
            'user_agent' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500),
            'accepted_at' => date('Y-m-d H:i:s'),
        ]);
        if (!$inserted) {
            return false;
        }
    }

    return true;
}

function legal_user_has_current_acceptances($db, int $userId, array $types = ['terms', 'privacy']): bool
{
    // VYNX-FEATURE: LEGAL_POLICIES | Chỉ đạt khi mọi bản hiện hành có acceptance đúng document_id và content_hash của người dùng.
    if ($userId <= 0) {
        return false;
    }

    $documents = legal_get_active_documents($db, $types);
    if (count($documents) !== count(array_unique($types))) {
        return false;
    }

    foreach ($documents as $document) {
        $accepted = $db->get_row_safe(
            'SELECT `id` FROM `legal_acceptances` WHERE `user_id` = ? AND `document_id` = ? AND `content_hash` = ? LIMIT 1',
            [$userId, (int)$document['id'], (string)$document['content_hash']]
        );
        // [Chính sách mới cần chấp thuận mới] Có acceptance của phiên bản trước chưa đủ nếu document_id/hash hiện tại đã đổi.
        // Thiếu một tài liệu trong bộ yêu cầu cũng trả false, không cho coi đồng ý một phần là đầy đủ.
        if (!$accepted) {
            return false;
        }
    }

    return true;
}

function legal_safe_redirect(string $value, string $fallback = '/home'): string
{
    // VYNX-FEATURE: LEGAL_POLICIES | Chặn URL rỗng/không bắt đầu bằng /, dạng // và CR/LF; đây là kiểm cơ bản, không canonicalize mọi dạng URL.
    $value = trim($value);
    if ($value === '' || $value[0] !== '/' || str_starts_with($value, '//') || preg_match('/[\r\n]/', $value)) {
        return $fallback;
    }
    return $value;
}
