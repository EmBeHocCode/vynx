-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th10 02, 2026 lúc 09:39 AM
-- Phiên bản máy phục vụ: 10.4.32-MariaDB
-- Phiên bản PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `tvpslitecom_123`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `auth_tokens`
--

CREATE TABLE `auth_tokens` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(64) NOT NULL,
  `ip` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

--
-- Đang đổ dữ liệu cho bảng `auth_tokens`
--

INSERT INTO `auth_tokens` (`id`, `user_id`, `token`, `ip`, `expires_at`) VALUES
(687, 321, '93c7c4eab3e38b28ce454fa221f178121fa88814d96634ef86765ee7f792f0a6', '103.69.96.145', '2025-04-28 08:03:36'),
(688, 322, 'b7ac2f1188ecef513c71f8d146178bdda42023159c841112d96d919becc0324b', '2402:9d80:3e0:3c38:c97b:f69f:5b8b:ba8d', '2025-04-28 11:13:25'),
(689, 322, '2432fd555fab5013d97ae8b1efac8fb50979521c9b07b2df16159b499f2cdd46', '125.235.236.196', '2025-04-28 18:40:13'),
(690, 328, 'da3507177142d53d6e9131506680810468d94973db2a9a7390b373e7a8376032', '171.254.201.143', '2025-05-04 19:17:42'),
(691, 330, '8bcc0bcc84cf24bb875b1da7223170b1c32a14a76b277d773b2dc8069e093f3e', '127.0.0.1', '2027-06-21 08:25:39');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `bank`
--

CREATE TABLE `bank` (
  `id` int(11) NOT NULL,
  `short_name` text NOT NULL,
  `accountNumber` text NOT NULL,
  `accountName` text NOT NULL,
  `url_api` text DEFAULT NULL,
  `status` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `cards`
--

CREATE TABLE `cards` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL DEFAULT 0,
  `trans_id` varchar(255) DEFAULT NULL,
  `telco` varchar(255) DEFAULT NULL,
  `amount` int(11) NOT NULL DEFAULT 0,
  `price` int(11) NOT NULL DEFAULT 0,
  `serial` text DEFAULT NULL,
  `pin` text DEFAULT NULL,
  `status` varchar(55) NOT NULL DEFAULT 'pending',
  `create_date` datetime NOT NULL,
  `update_date` datetime NOT NULL,
  `reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `forum_categories`
--

CREATE TABLE `forum_categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(80) NOT NULL,
  `slug` varchar(80) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `forum_categories`
--

INSERT INTO `forum_categories` (`id`, `name`, `slug`, `description`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'Cloud VPS', 'cloud-vps', 'Trao đổi về Cloud VPS và vận hành máy chủ.', 1, 10, '2026-09-03 02:27:10', '2026-09-03 02:27:10'),
(2, 'Hosting', 'hosting', 'Hỏi đáp về hosting, tên miền và website.', 1, 20, '2026-09-03 02:27:10', '2026-09-03 02:27:10'),
(3, 'Thanh toán', 'thanh-toan', 'Hỗ trợ nạp tiền, hóa đơn và gia hạn.', 1, 30, '2026-09-03 02:27:10', '2026-09-03 02:27:10'),
(4, 'Linux & DevOps', 'linux-devops', 'Chia sẻ kiến thức Linux, Docker và triển khai.', 1, 40, '2026-09-03 02:27:10', '2026-09-03 02:27:10'),
(5, 'Cộng đồng', 'cong-dong', 'Thảo luận chung giữa các thành viên Vynx.', 1, 50, '2026-09-03 02:27:10', '2026-09-03 02:27:10');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `forum_chat_messages`
--

CREATE TABLE `forum_chat_messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `conversation_id` bigint(20) UNSIGNED NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `forum_comments`
--

CREATE TABLE `forum_comments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `post_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `content` text NOT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `forum_comments`
--

INSERT INTO `forum_comments` (`id`, `post_id`, `user_id`, `parent_id`, `content`, `is_deleted`, `created_at`, `updated_at`) VALUES
(3, 2, 333, NULL, '...', 0, '2026-09-03 02:43:20', '2026-09-03 02:43:20'),
(4, 2, 333, NULL, '...', 0, '2026-09-03 02:43:22', '2026-09-03 02:43:22'),
(5, 2, 333, NULL, '...', 0, '2026-09-03 02:43:22', '2026-09-03 02:43:22'),
(6, 2, 333, 4, 'nè nha', 0, '2026-09-03 02:43:42', '2026-09-03 02:43:42'),
(7, 2, 333, 4, 'nè nha', 0, '2026-09-03 02:43:44', '2026-09-03 02:43:44'),
(8, 3, 333, NULL, 'đúng rồi nhé bạn, hiện tại còn đang trong quá trình phát triển', 0, '2026-09-13 03:32:10', '2026-09-13 03:32:10'),
(9, 3, 336, 8, 'dạ shop', 0, '2026-09-13 03:56:24', '2026-09-13 03:56:24'),
(10, 3, 336, 9, 'oke', 0, '2026-09-13 04:11:28', '2026-09-13 04:11:28'),
(11, 3, 336, 9, 'oke', 0, '2026-09-13 04:11:28', '2026-09-13 04:11:28'),
(12, 3, 333, 11, 'oke', 0, '2026-09-13 04:28:06', '2026-09-13 04:28:06'),
(13, 3, 336, 12, 'oke', 0, '2026-09-13 04:32:46', '2026-09-13 04:32:46'),
(14, 3, 333, 13, 'ok', 0, '2026-09-13 04:40:38', '2026-09-13 04:40:38');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `forum_conversations`
--

CREATE TABLE `forum_conversations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'open',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `forum_notifications`
--

CREATE TABLE `forum_notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` varchar(40) NOT NULL,
  `title` varchar(180) NOT NULL,
  `message` varchar(500) NOT NULL,
  `related_type` varchar(30) DEFAULT NULL,
  `related_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `forum_notifications`
--

INSERT INTO `forum_notifications` (`id`, `user_id`, `type`, `title`, `message`, `related_type`, `related_id`, `is_read`, `created_at`) VALUES
(4, 336, 'comment', 'Có bình luận mới trong bài viết của bạn', 'meowadmin đã phản hồi tại “NẠP Tiền”.', 'post', 3, 1, '2026-09-13 03:32:10'),
(6, 333, 'reply', 'Có người trả lời bình luận của bạn', 'NGUYEN LAM HUNG đã phản hồi tại “NẠP Tiền”.', 'post', 3, 1, '2026-09-13 03:56:24'),
(7, 333, 'ticket_message', 'Ticket #7 mới', 'NGUYEN LAM HUNG: dạ', 'ticket', 7, 1, '2026-09-13 03:57:08'),
(8, 336, 'ticket_reply', 'Ticket #7 đã được phản hồi', 'meowadmin: bạn cần giúp gì nè', 'ticket', 7, 1, '2026-09-13 03:59:03'),
(9, 333, 'ticket_message', 'Tin nhắn mới tại Ticket #7', 'NGUYEN LAM HUNG: dạ hcj', 'ticket', 7, 1, '2026-09-13 04:00:05'),
(12, 336, 'ticket_reply', 'Ticket #7 đã được phản hồi', 'meowadmin: ok bạn', 'ticket', 7, 1, '2026-09-13 04:12:34'),
(13, 336, 'ticket_reply', 'Ticket #7 đã được phản hồi', 'meowadmin: bạn cần hỗ trợ gì thêm thì nhắn mình nhé', 'ticket', 7, 1, '2026-09-13 04:26:10'),
(14, 336, 'reply', 'Có người trả lời bình luận của bạn', 'meowadmin đã phản hồi tại “NẠP Tiền”.', 'post', 3, 1, '2026-09-13 04:28:06'),
(15, 336, 'reaction', 'Có lượt không thích mới', 'meowadmin đã không thích bài viết trong “NẠP Tiền”.', 'post', 3, 1, '2026-09-13 04:28:24'),
(16, 333, 'reply', 'Có người trả lời bình luận của bạn', 'NGUYEN LAM HUNG đã phản hồi tại “NẠP Tiền”.', 'post', 3, 1, '2026-09-13 04:32:46'),
(17, 336, 'reply', 'Có người trả lời bình luận của bạn', 'meowadmin đã phản hồi tại “NẠP Tiền”.', 'post', 3, 1, '2026-09-13 04:40:38');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `forum_posts`
--

CREATE TABLE `forum_posts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(180) NOT NULL,
  `content` text NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'published',
  `is_pinned` tinyint(1) NOT NULL DEFAULT 0,
  `view_count` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `forum_posts`
--

INSERT INTO `forum_posts` (`id`, `title`, `content`, `category_id`, `user_id`, `status`, `is_pinned`, `view_count`, `created_at`, `updated_at`) VALUES
(2, 'Uwu :>>', 'Xin chào các con zợ', 5, 333, 'published', 0, 8, '2026-09-03 02:42:37', '2026-09-03 02:43:44'),
(3, 'NẠP Tiền', 'Cho em hỏi, shop hiện tại chưa nạp tiền dc ạ ?', 3, 336, 'published', 0, 14, '2026-09-13 03:20:42', '2026-09-13 04:40:38');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `forum_post_views`
--

CREATE TABLE `forum_post_views` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `post_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `guest_key` char(64) DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `forum_post_views`
--

INSERT INTO `forum_post_views` (`id`, `post_id`, `user_id`, `guest_key`, `created_at`) VALUES
(3, 3, 336, NULL, '2026-09-13 04:11:12'),
(6, 3, 333, NULL, '2026-09-13 04:27:58');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `forum_reactions`
--

CREATE TABLE `forum_reactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `target_type` varchar(16) NOT NULL,
  `target_id` bigint(20) UNSIGNED NOT NULL,
  `reaction_type` varchar(16) NOT NULL,
  `emoji_value` varchar(16) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `forum_reactions`
--

INSERT INTO `forum_reactions` (`id`, `user_id`, `target_type`, `target_id`, `reaction_type`, `emoji_value`, `created_at`, `updated_at`) VALUES
(2, 333, 'post', 2, 'like', NULL, '2026-09-03 02:42:46', '2026-09-03 02:42:49'),
(3, 333, 'post', 3, 'dislike', NULL, '2026-09-13 03:31:31', '2026-09-13 04:28:24');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `hosting_packages`
--

CREATE TABLE `hosting_packages` (
  `id` int(11) NOT NULL,
  `whm_id` int(11) NOT NULL DEFAULT 0,
  `package_name` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `disk_quota` varchar(255) NOT NULL,
  `bandwidth_limit` varchar(255) NOT NULL,
  `max_subdomains` varchar(255) NOT NULL,
  `max_parked_domains` varchar(255) NOT NULL,
  `max_addon_domains` varchar(255) NOT NULL,
  `language` varchar(50) DEFAULT NULL,
  `cpanel_module` varchar(50) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 0,
  `price` int(11) NOT NULL DEFAULT 0,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

--
-- Đang đổ dữ liệu cho bảng `hosting_packages`
--

INSERT INTO `hosting_packages` (`id`, `whm_id`, `package_name`, `name`, `disk_quota`, `bandwidth_limit`, `max_subdomains`, `max_parked_domains`, `max_addon_domains`, `language`, `cpanel_module`, `status`, `price`, `description`, `created_at`) VALUES
(65, 3, 'ak1', 'AK1', '1000', '999999999999990', 'unlimited', 'unlimited', 'unlimited', 'vi', 'jupiter', 1, 8000, '', '2025-03-31 22:36:29'),
(66, 3, 'ak2', 'AK2', '2000', '999999999999990', 'unlimited', 'unlimited', 'unlimited', 'vi', 'jupiter', 1, 16000, '', '2025-03-31 22:36:56'),
(67, 3, 'ak3', 'AK3', '3000', '999999999999990', 'unlimited', 'unlimited', 'unlimited', 'vi', 'jupiter', 1, 24000, '', '2025-03-31 22:37:14'),
(68, 3, 'ak4', 'AK4', '4000', '999999999999990', 'unlimited', 'unlimited', 'unlimited', 'vi', 'jupiter', 1, 32000, '', '2025-03-31 22:37:36'),
(69, 3, 'ak5', 'AK5', '10000', '999999999999990', 'unlimited', 'unlimited', 'unlimited', 'vi', 'jupiter', 1, 40000, '', '2025-03-31 22:37:57');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `invoices`
--

CREATE TABLE `invoices` (
  `id` int(11) NOT NULL,
  `user_id` text DEFAULT NULL,
  `trans_id` text DEFAULT NULL,
  `payment_method` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `amount` text DEFAULT NULL,
  `create_time` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `legal_acceptances`
--

CREATE TABLE `legal_acceptances` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `document_id` bigint(20) UNSIGNED NOT NULL,
  `context` varchar(40) NOT NULL,
  `reference_type` varchar(40) DEFAULT NULL,
  `reference_id` varchar(80) DEFAULT NULL,
  `content_hash` char(64) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `accepted_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `legal_acceptances`
--

INSERT INTO `legal_acceptances` (`id`, `user_id`, `document_id`, `context`, `reference_type`, `reference_id`, `content_hash`, `ip_address`, `user_agent`, `accepted_at`) VALUES
(1, 333, 1, 'account_consent', NULL, NULL, 'e35d068940396facc0eb75e2fa6106a80c892144a177d0f6b527742b3d20af72', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 11:34:52'),
(2, 333, 4, 'account_consent', NULL, NULL, '9d6a2d83e21747ea62a5cde25e3e291debe42d606c106fb9e184bebc73fd8d63', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 11:34:52'),
(3, 333, 1, 'console_entry', NULL, NULL, 'e35d068940396facc0eb75e2fa6106a80c892144a177d0f6b527742b3d20af72', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 12:03:01'),
(4, 333, 4, 'console_entry', NULL, NULL, '9d6a2d83e21747ea62a5cde25e3e291debe42d606c106fb9e184bebc73fd8d63', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 12:03:01'),
(5, 336, 1, 'register', NULL, NULL, 'e35d068940396facc0eb75e2fa6106a80c892144a177d0f6b527742b3d20af72', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 03:19:36'),
(6, 336, 4, 'register', NULL, NULL, '9d6a2d83e21747ea62a5cde25e3e291debe42d606c106fb9e184bebc73fd8d63', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 03:19:36'),
(7, 336, 1, 'console_entry', NULL, NULL, 'e35d068940396facc0eb75e2fa6106a80c892144a177d0f6b527742b3d20af72', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 03:19:55'),
(8, 336, 4, 'console_entry', NULL, NULL, '9d6a2d83e21747ea62a5cde25e3e291debe42d606c106fb9e184bebc73fd8d63', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 03:19:55'),
(9, 336, 1, 'console_entry', NULL, NULL, 'e35d068940396facc0eb75e2fa6106a80c892144a177d0f6b527742b3d20af72', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-16 08:30:02'),
(10, 336, 4, 'console_entry', NULL, NULL, '9d6a2d83e21747ea62a5cde25e3e291debe42d606c106fb9e184bebc73fd8d63', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-16 08:30:02');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `legal_documents`
--

CREATE TABLE `legal_documents` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `document_type` varchar(40) NOT NULL,
  `slug` varchar(64) NOT NULL,
  `version` varchar(20) NOT NULL,
  `title` varchar(180) NOT NULL,
  `summary` varchar(500) NOT NULL,
  `content_json` longtext NOT NULL,
  `content_hash` char(64) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `effective_at` datetime NOT NULL,
  `published_at` datetime NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `legal_documents`
--

INSERT INTO `legal_documents` (`id`, `document_type`, `slug`, `version`, `title`, `summary`, `content_json`, `content_hash`, `status`, `effective_at`, `published_at`, `created_at`, `updated_at`) VALUES
(1, 'terms', 'terms', '1.0', 'Điều khoản sử dụng', 'Quy định về tài khoản, giao dịch và trách nhiệm khi sử dụng Vynx.', '[{\"title\":\"1. Phạm vi áp dụng\",\"paragraphs\":[\"Điều khoản này áp dụng khi bạn truy cập, tạo tài khoản hoặc sử dụng dịch vụ được giới thiệu trên Vynx. Đây là website đồ án mô phỏng quy trình thương mại điện tử cho dịch vụ cloud.\",\"Một số dịch vụ được cung cấp thông qua hạ tầng và API của nhà cung cấp thứ ba. Khả năng cấp phát, vận hành và khôi phục có thể phụ thuộc nhà cung cấp tương ứng.\"]},{\"title\":\"2. Tài khoản người dùng\",\"bullets\":[\"Bạn chịu trách nhiệm cung cấp thông tin chính xác và bảo vệ thông tin đăng nhập.\",\"Không chia sẻ tài khoản, mã 2FA hoặc sử dụng tài khoản để truy cập tài nguyên của người khác.\",\"Vynx có thể tạm khóa tài khoản khi phát hiện dấu hiệu gian lận, tấn công hoặc vi phạm chính sách.\"]},{\"title\":\"3. Đặt hàng và thanh toán\",\"paragraphs\":[\"Giá, chu kỳ và cấu hình hiển thị tại bước xác nhận là căn cứ của giao dịch. Đơn chỉ được coi là hoàn tất khi hệ thống ghi nhận thanh toán và trạng thái cấp phát thành công.\",\"Khi nhà cung cấp trả lỗi hoặc trạng thái chưa xác định, đơn có thể được chuyển sang chờ xử lý để đối soát thay vì tự động tạo lại.\"]},{\"title\":\"4. Sử dụng hợp lệ\",\"bullets\":[\"Không dùng dịch vụ cho mã độc, lừa đảo, spam, tấn công, dò quét trái phép hoặc nội dung vi phạm pháp luật.\",\"Không gây ảnh hưởng bất thường tới hạ tầng dùng chung hoặc cố tình vượt giới hạn sản phẩm.\",\"Người dùng tự chịu trách nhiệm với phần mềm, dữ liệu và cấu hình được triển khai trên dịch vụ của mình.\"]},{\"title\":\"5. Thay đổi và liên hệ\",\"paragraphs\":[\"Mỗi phiên bản điều khoản có ngày hiệu lực riêng. Thay đổi quan trọng sẽ được thông báo và có thể yêu cầu người dùng xác nhận lại.\",\"Câu hỏi hoặc khiếu nại có thể gửi qua hệ thống Ticket trong Console.\"]}]', 'e35d068940396facc0eb75e2fa6106a80c892144a177d0f6b527742b3d20af72', 'active', '2026-09-12 00:00:00', '2026-09-12 11:16:18', '2026-09-12 11:16:18', '2026-09-12 11:16:18'),
(4, 'privacy', 'privacy', '1.0', 'Chính sách bảo mật', 'Cách Vynx thu thập, sử dụng, lưu giữ và bảo vệ dữ liệu cá nhân.', '[{\"title\":\"1. Dữ liệu được xử lý\",\"bullets\":[\"Thông tin tài khoản như username, email, tên hiển thị và phương thức đăng nhập.\",\"Thông tin giao dịch, hóa đơn, dịch vụ đã mua và lịch sử hỗ trợ.\",\"Dữ liệu kỹ thuật như IP, thiết bị, thời gian hoạt động và nhật ký bảo mật.\",\"Nội dung người dùng chủ động gửi trong ticket, forum, chat hoặc phản hồi AI.\"]},{\"title\":\"2. Mục đích sử dụng\",\"bullets\":[\"Xác thực tài khoản, xử lý giao dịch và bàn giao dịch vụ.\",\"Hỗ trợ kỹ thuật, chống gian lận, bảo vệ hệ thống và điều tra lỗi.\",\"Cải thiện sản phẩm và cung cấp phản hồi phù hợp khi người dùng sử dụng chatbot.\"]},{\"title\":\"3. Chia sẻ và nhà cung cấp\",\"paragraphs\":[\"Vynx chỉ chuyển dữ liệu cần thiết cho nhà cung cấp hạ tầng, thanh toán, email hoặc AI khi chức năng tương ứng yêu cầu. Không gửi mật khẩu, token hay bí mật 2FA cho chatbot AI.\",\"Nhà cung cấp có thể xử lý dữ liệu theo chính sách riêng của họ. Vynx cần lựa chọn và cấu hình nhà cung cấp phù hợp trước khi triển khai thật.\"]},{\"title\":\"4. Lưu giữ và bảo vệ\",\"paragraphs\":[\"Dữ liệu được giữ trong thời gian cần thiết cho tài khoản, giao dịch, hỗ trợ và nghĩa vụ liên quan. Mật khẩu phải được băm; secret và credential phải nằm ngoài mã nguồn công khai.\"]},{\"title\":\"5. Quyền của người dùng\",\"bullets\":[\"Yêu cầu xem, cập nhật hoặc chỉnh sửa thông tin tài khoản.\",\"Yêu cầu giải thích về mục đích xử lý và bên nhận dữ liệu.\",\"Yêu cầu xóa dữ liệu khi phù hợp với trạng thái dịch vụ và nghĩa vụ lưu giữ áp dụng.\",\"Gửi khiếu nại qua Ticket nếu cho rằng dữ liệu bị xử lý không đúng.\"]}]', '9d6a2d83e21747ea62a5cde25e3e291debe42d606c106fb9e184bebc73fd8d63', 'active', '2026-09-12 00:00:00', '2026-09-12 11:16:18', '2026-09-12 11:16:18', '2026-09-12 11:16:18'),
(5, 'payment_refund', 'payment-refund', '1.0', 'Thanh toán, hủy và hoàn tiền', 'Quy trình ghi nhận thanh toán, xử lý lỗi, hủy đơn và hoàn tiền.', '[{\"title\":\"1. Ghi nhận thanh toán\",\"paragraphs\":[\"Số tiền, chu kỳ, giảm giá và tổng thanh toán được hiển thị trước khi xác nhận. Giao dịch chỉ hoàn tất khi backend xác nhận và ghi nhận vào lịch sử.\"]},{\"title\":\"2. Đơn lỗi hoặc chưa rõ trạng thái\",\"paragraphs\":[\"Nếu provider timeout hoặc chưa trả trạng thái rõ ràng, Vynx có thể tạm giữ đơn để đối soát. Người dùng không nên gửi lại liên tục vì có nguy cơ tạo yêu cầu trùng.\"]},{\"title\":\"3. Hoàn tiền\",\"bullets\":[\"Khoản tiền bị trừ nhưng provider xác nhận cấp phát thất bại sẽ được đối soát và hoàn về số dư theo log giao dịch.\",\"Dịch vụ đã cấp phát hoặc tài nguyên đã phát sinh chi phí chỉ được hoàn khi chính sách provider tương ứng cho phép.\",\"Thời gian xử lý phụ thuộc phương thức thanh toán và kết quả đối soát.\"]},{\"title\":\"4. Hủy và gia hạn\",\"paragraphs\":[\"Yêu cầu hủy không đồng nghĩa dữ liệu được giữ lại. Trước khi hủy hoặc hết hạn, người dùng cần tự sao lưu và kiểm tra chính sách của sản phẩm.\"]}]', '3cd365cc23665bed4c650d9eb4f55fc2b8ad25058da8e4c951bd1067aa1f0936', 'active', '2026-09-12 00:00:00', '2026-09-12 11:16:18', '2026-09-12 11:16:18', '2026-09-12 11:16:18'),
(6, 'service', 'service', '1.0', 'Chính sách dịch vụ', 'Cấp phát, gia hạn, tạm ngưng, lưu dữ liệu và quy tắc sử dụng dịch vụ reseller.', '[{\"title\":\"1. Mô hình reseller\",\"paragraphs\":[\"Vynx cung cấp giao diện bán hàng, thanh toán, quản lý và hỗ trợ; tài nguyên hạ tầng có thể được cấp bởi nhà cung cấp thứ ba. Trạng thái cuối cùng của tài nguyên phụ thuộc khả năng và chính sách provider.\"]},{\"title\":\"2. Cấp phát và bàn giao\",\"paragraphs\":[\"Thời gian cấp phát hiển thị là ước tính. Khi provider gặp lỗi, bảo trì hoặc hết tài nguyên, đơn sẽ được đối soát, chuyển cấu hình tương đương hoặc hoàn tiền theo kết quả xử lý.\"]},{\"title\":\"3. Hết hạn và tạm ngưng\",\"paragraphs\":[\"Dịch vụ có thể bị dừng khi hết hạn. Thời gian grace period và thời điểm xóa phụ thuộc từng provider; Console sẽ hiển thị mốc áp dụng khi hệ thống có dữ liệu xác nhận.\",\"Tắt nguồn VPS không mặc nhiên dừng tính phí vì tài nguyên vẫn có thể được provider giữ cho người dùng.\"]},{\"title\":\"4. Lưu và khôi phục dữ liệu\",\"paragraphs\":[\"Khả năng lưu snapshot, mức phí và thời gian khôi phục chỉ áp dụng khi sản phẩm/provider hỗ trợ. Vynx không đảm bảo khôi phục sau deadline xóa đã thông báo.\"]},{\"title\":\"5. Trách nhiệm sao lưu\",\"paragraphs\":[\"Người dùng cần duy trì bản sao lưu độc lập cho dữ liệu quan trọng. Snapshot của provider không thay thế chiến lược backup do người dùng kiểm soát.\"]}]', '8aaae2129ba21ec0b684e1452f0970171c95f668250ec3003080db902113eb4e', 'active', '2026-09-12 00:00:00', '2026-09-12 11:16:18', '2026-09-12 11:16:18', '2026-09-12 11:16:18'),
(7, 'support', 'support', '1.0', 'SLA và hỗ trợ', 'Kênh tiếp nhận, phạm vi hỗ trợ và cách ưu tiên yêu cầu kỹ thuật.', '[{\"title\":\"1. Kênh hỗ trợ\",\"paragraphs\":[\"Chatbot, ticket và cảnh báo có thể tiếp nhận yêu cầu 24/7. Điều này không đồng nghĩa luôn có kỹ thuật viên xử lý tức thời ngoài giờ.\"]},{\"title\":\"2. Thứ tự ưu tiên\",\"bullets\":[\"P1: mất dịch vụ diện rộng hoặc nghi vấn bảo mật.\",\"P2: một dịch vụ chính ngừng hoạt động hoặc suy giảm nghiêm trọng.\",\"P3: thanh toán, cấu hình và hướng dẫn sử dụng.\",\"P4: tư vấn gói hoặc yêu cầu không khẩn cấp.\"]},{\"title\":\"3. Phạm vi hỗ trợ\",\"paragraphs\":[\"Vynx hỗ trợ tài khoản, thanh toán, trạng thái dịch vụ và các thao tác Console. Phần mềm tùy chỉnh do khách cài đặt có thể cần dịch vụ hỗ trợ riêng.\"]},{\"title\":\"4. Escalation\",\"paragraphs\":[\"Sự cố thuộc hạ tầng provider sẽ được Vynx tổng hợp thông tin và chuyển tiếp. Thời gian xử lý cuối cùng phụ thuộc phản hồi của provider.\"]}]', 'dffa91d607a00a7d121601ca2e43c504cad7073a8bc40e569695912a57790fc8', 'active', '2026-09-12 00:00:00', '2026-09-12 11:16:18', '2026-09-12 11:16:18', '2026-09-12 11:16:18');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `logs`
--

CREATE TABLE `logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `ip` text DEFAULT NULL,
  `device` text DEFAULT NULL,
  `create_date` datetime DEFAULT NULL,
  `action` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

--
-- Đang đổ dữ liệu cho bảng `logs`
--

INSERT INTO `logs` (`id`, `user_id`, `ip`, `device`, `create_date`, `action`) VALUES
(1, 333, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-02 20:06:18', 'Đăng nhập vào hệ thống bằng phương thức tài khoản'),
(2, 333, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-02 20:41:20', 'Đăng nhập vào hệ thống bằng phương thức tài khoản'),
(3, 333, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-02 21:43:43', 'Đăng nhập vào hệ thống bằng phương thức tài khoản'),
(4, 333, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-02 21:50:59', 'Đăng nhập vào hệ thống bằng phương thức tài khoản'),
(5, 333, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-02 23:05:11', 'Cập nhật ảnh đại diện'),
(6, 333, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-03 00:19:04', 'Đăng nhập vào hệ thống bằng phương thức tài khoản'),
(7, 333, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-03 00:22:28', 'Cập nhật ảnh đại diện'),
(8, 333, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-03 00:54:53', 'Cập nhật ảnh đại diện'),
(9, 333, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-03 01:30:01', 'Cập nhật ảnh đại diện'),
(10, 333, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-03 01:44:59', 'Đăng nhập vào hệ thống bằng phương thức tài khoản'),
(11, 333, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-03 02:10:47', 'Cập nhật ảnh đại diện'),
(12, 333, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-03 02:11:41', 'Cập nhật ảnh đại diện'),
(13, 334, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-03 02:37:00', 'Đăng nhập vào hệ thống bằng phương thức tài khoản'),
(14, 333, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-03 03:26:14', 'Cập nhật ảnh đại diện'),
(15, 333, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-03 13:36:06', 'Đăng nhập vào hệ thống bằng phương thức tài khoản'),
(16, 333, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-03 14:35:50', 'Cập nhật ảnh đại diện'),
(17, 333, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-05 12:38:11', 'Đăng nhập vào hệ thống bằng phương thức tài khoản'),
(18, 333, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 08:42:44', 'Đăng nhập vào hệ thống bằng phương thức tài khoản'),
(19, 333, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 12:01:01', 'Đăng nhập vào hệ thống bằng phương thức tài khoản'),
(20, 333, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 12:22:43', 'Đăng nhập vào hệ thống bằng phương thức tài khoản'),
(21, 333, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 23:04:33', 'Đăng nhập vào hệ thống bằng phương thức tài khoản'),
(22, 333, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-12 23:35:17', 'Chỉnh sửa máy chủ máy chủ WHM (36.50.134.11).'),
(23, 333, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 01:53:47', 'Đăng nhập vào hệ thống bằng phương thức tài khoản'),
(24, 336, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-13 03:19:43', 'Đăng nhập vào hệ thống bằng phương thức tài khoản'),
(25, 333, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', '2026-09-13 03:21:40', 'Đăng nhập vào hệ thống bằng phương thức tài khoản'),
(26, 336, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-16 08:29:50', 'Đăng nhập vào hệ thống bằng phương thức tài khoản'),
(27, 336, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-16 08:31:25', 'Cập nhật ảnh đại diện');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `log_balance`
--

CREATE TABLE `log_balance` (
  `id` int(11) NOT NULL,
  `money_before` text DEFAULT NULL,
  `money_change` text DEFAULT NULL,
  `money_after` text DEFAULT NULL,
  `time` datetime DEFAULT NULL,
  `content` text DEFAULT NULL,
  `user_id` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `log_ref`
--

CREATE TABLE `log_ref` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT 0,
  `sotientruoc` int(11) DEFAULT 0,
  `sotienthaydoi` int(11) DEFAULT 0,
  `sotienhientai` int(11) DEFAULT 0,
  `reason` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `operation_locks`
--

CREATE TABLE `operation_locks` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `operation_key` varchar(120) NOT NULL,
  `operation` varchar(60) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `payload_hash` char(64) NOT NULL,
  `status` enum('processing','success','failed') NOT NULL DEFAULT 'processing',
  `response_json` mediumtext DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `operation_locks`
--

INSERT INTO `operation_locks` (`id`, `operation_key`, `operation`, `user_id`, `payload_hash`, `status`, `response_json`, `created_at`, `updated_at`, `expires_at`) VALUES
(1, 'topup_card:b7acea65999da6e46c56a35664c1758bee4f18b2272e0b5fdb666f9e8858f486', 'topup_card', 333, '696082e9d84e8025b51b17b0b191f359db82883bb1870ec93b060361be8ff9a1', 'failed', '{\"status\":\"error\",\"msg\":null}', '2026-09-12 23:08:00', '2026-09-12 23:08:00', '2026-09-12 23:23:00'),
(2, 'topup_card:d98c31cceb6df56dde2dbc58255de4ec16399cafcb66aa12f35d1c07ec07bd19', 'topup_card', 333, 'c03773fa7d4628063280412c5462a1f372c7a0ac64f7e0a203ae3c74546a3ac9', 'failed', '{\"status\":\"error\",\"msg\":null}', '2026-09-12 23:08:09', '2026-09-12 23:08:09', '2026-09-12 23:23:09');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `options`
--

CREATE TABLE `options` (
  `id` int(11) NOT NULL,
  `key` varchar(255) DEFAULT NULL,
  `value` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_vietnamese_ci ROW_FORMAT=DYNAMIC;

--
-- Đang đổ dữ liệu cho bảng `options`
--

INSERT INTO `options` (`id`, `key`, `value`) VALUES
(1, 'title', 'Cloud VPS & Hosting Giá Rẻ Nhất Việt Nam - Nhanh, Ổn Định, Tiết Kiệm!'),
(2, 'description', 'Cung cấp dịch vụ Cloud VPS và hosting giá rẻ, ổn định, giúp bạn xây dựng và phát triển website một cách chuyên nghiệp.'),
(3, 'keywords', ''),
(4, 'author', ''),
(5, 'email_smtp', NULL),
(6, 'pass_email_smtp', NULL),
(11, 'noidung_naptien', 'NAPTIEN_'),
(12, 'thongbao', ''),
(13, 'anhbia', '/upload/theme/QT6YIUO.png'),
(14, 'favicon', '/upload/theme/K69JI4XYT.ico'),
(17, 'logo', '/upload/theme/vynx-logo.png'),
(18, 'chinhsach', '<p>Báº°NG VIá»†C Sá»¬ Dá»¤NG C&Aacute;C Dá»CH Vá»¤ HOáº¶C Má» Má»˜T T&Agrave;I KHOáº¢N, Báº N CHO BIáº¾T Ráº°NG Báº N CHáº¤P NHáº¬N, KH&Ocirc;NG R&Uacute;T Láº I, C&Aacute;C ÄIá»€U KHOáº¢N Dá»CH Vá»¤ N&Agrave;Y. Náº¾U Báº N KH&Ocirc;NG Äá»’NG &Yacute; Vá»I C&Aacute;C ÄIá»€U KHOáº¢N N&Agrave;Y, VUI L&Ograve;NG KH&Ocirc;NG Sá»¬ Dá»¤NG C&Aacute;C Dá»CH Vá»¤ Cá»¦A CH&Uacute;NG T&Ocirc;I HAY TRUY Cáº¬P TRANG WEB. Náº¾U Báº N DÆ¯á»I 18 TUá»”I HOáº¶C &quot;Äá»˜ TUá»”I TRÆ¯á»NG TH&Agrave;NH&quot;PH&Ugrave; Há»¢P á» NÆ I Báº N Sá»NG, Báº N PHáº¢I XIN PH&Eacute;P CHA Máº¸ HOáº¶C NGÆ¯á»œI GI&Aacute;M Há»˜ Há»¢P PH&Aacute;P Äá»‚ Má» Má»˜T T&Agrave;I KHOáº¢N V&Agrave; CHA Máº¸ HOáº¶C NGÆ¯á»œI GI&Aacute;M Há»˜ Há»¢P PH&Aacute;P PHáº¢I Äá»’NG &Yacute; Vá»I C&Aacute;C ÄIá»€U KHOáº¢N Dá»CH Vá»¤ N&Agrave;Y. Náº¾U Báº N KH&Ocirc;NG BIáº¾T Báº N C&Oacute; THUá»˜C &quot;Äá»˜ TUá»”I TRÆ¯á»NG TH&Agrave;NH&quot; á» NÆ I Báº N Sá»NG HAY KH&Ocirc;NG, HOáº¶C KH&Ocirc;NG HIá»‚U PHáº¦N N&Agrave;Y, VUI L&Ograve;NG KH&Ocirc;NG Táº O T&Agrave;I KHOáº¢N CHO Äáº¾N KHI Báº N Ä&Atilde; NHá»œ CHA Máº¸ HOáº¶C NGÆ¯á»œI GI&Aacute;M Há»˜ Há»¢P PH&Aacute;P Cá»¦A Báº N GI&Uacute;P Äá» . Náº¾U Báº N L&Agrave; CHA Máº¸ HOáº¶C NGÆ¯á»œI GI&Aacute;M Há»˜ Há»¢P PH&Aacute;P Cá»¦A Má»˜T TRáºº Vá» TH&Agrave;NH NI&Ecirc;N MUá»N Táº O Má»˜T T&Agrave;I KHOáº¢N, Báº N PHáº¢I CHáº¤P NHáº¬N C&Aacute;C ÄIá»€U KHOáº¢N Dá»CH Vá»¤ N&Agrave;Y THAY Máº¶T CHO TRáºº Vá» TH&Agrave;NH NI&Ecirc;N Ä&Oacute; V&Agrave; Báº N Sáº¼ CHá»U TR&Aacute;CH NHIá»†M Äá»I Vá»I Táº¤T Cáº¢ HOáº T Äá»˜NG Sá»¬ Dá»¤NG T&Agrave;I KHOáº¢N HAY C&Aacute;C Dá»CH Vá»¤, BAO Gá»’M C&Aacute;C GIAO Dá»CH MUA H&Agrave;NG DO TRáºº Vá» TH&Agrave;NH NI&Ecirc;N THá»°C HIá»†N, CHO D&Ugrave; T&Agrave;I KHOáº¢N Cá»¦A TRáºº Vá» TH&Agrave;NH NI&Ecirc;N Ä&Oacute; ÄÆ¯á»¢C Má» V&Agrave;O L&Uacute;C N&Agrave;Y HAY ÄÆ¯á»¢C Táº O SAU N&Agrave;Y V&Agrave; CHO D&Ugrave; TRáºº Vá» TH&Agrave;NH NI&Ecirc;N C&Oacute; ÄÆ¯á»¢C Báº N GI&Aacute;M S&Aacute;T TRONG GIAO Dá»CH MUA H&Agrave;NG Ä&Oacute; HAY KH&Ocirc;NG.</p>\r\n'),
(27, 'min_ruttien', '100000'),
(28, 'ck_con', '15'),
(29, 'facebook', NULL),
(30, 'popup_home', '<p>yuy5ir78er</p>\r\n'),
(31, 'hotline', ''),
(32, 'email', ''),
(33, 'theme_color', '#007ea8'),
(34, 'modal_thongbao', 'dsa'),
(42, 'zalo', ''),
(43, 'notice_home', 'Hệ thống giải captcha tự động'),
(44, 'card_partner_id', '3452433716'),
(45, 'card_partner_key', '8e9b22a858fd18cbd99b5809895f9436'),
(46, 'card_url_api', 'https://card246.net/chargingws/v2'),
(47, 'bank_status', '1'),
(48, 'telegram', ''),
(49, 'status_thesieure', '1'),
(50, 'token_momo', '90f7d531-93af-4351-afdd-a2c965d8b9d0'),
(51, 'status_momo', '1'),
(52, 'display_api_tsr', '1'),
(53, 'status_captcha', '0'),
(54, 'money_api_tsr', '15000'),
(55, 'display_api_tpbank', '1'),
(56, 'limit_api_tpbank', '1'),
(57, 'money_api_tpbank', '20000'),
(58, 'display_api_momo', '1'),
(59, 'limit_api_momo', '5'),
(60, 'money_api_momo', '130000'),
(61, 'noidungnap', 'hd'),
(62, 'sdt_momo', NULL),
(63, 'card_status', '1'),
(64, 'card_ck', '20'),
(65, 'page_policy', '<p><strong>CH&Iacute;NH S&Aacute;CH BẢO MẬT</strong></p>\r\n\r\n<p>Ch&uacute;ng t&ocirc;i cam kết bảo vệ an to&agrave;n th&ocirc;ng tin c&aacute; nh&acirc;n của bạn khi sử dụng dịch vụ Hosting v&agrave; VPS tại trang web của ch&uacute;ng t&ocirc;i. Ch&iacute;nh s&aacute;ch bảo mật n&agrave;y gi&uacute;p bạn hiểu r&otilde; về c&aacute;ch ch&uacute;ng t&ocirc;i thu thập, sử dụng v&agrave; bảo vệ dữ liệu c&aacute; nh&acirc;n.</p>\r\n\r\n<hr />\r\n<p><strong>1. Thu thập v&agrave; Sử dụng Th&ocirc;ng tin</strong></p>\r\n\r\n<p>Ch&uacute;ng t&ocirc;i c&oacute; thể thu thập c&aacute;c th&ocirc;ng tin c&aacute; nh&acirc;n bao gồm:</p>\r\n\r\n<ul>\r\n	<li>\r\n	<p>Họ t&ecirc;n, địa chỉ email, số điện thoại.</p>\r\n	</li>\r\n	<li>\r\n	<p>Th&ocirc;ng tin thanh to&aacute;n v&agrave; giao dịch.</p>\r\n	</li>\r\n	<li>\r\n	<p>Lịch sử truy cập v&agrave; h&agrave;nh vi sử dụng trang web.</p>\r\n	</li>\r\n</ul>\r\n\r\n<p>Mục đ&iacute;ch sử dụng th&ocirc;ng tin:</p>\r\n\r\n<ul>\r\n	<li>\r\n	<p>Cung cấp v&agrave; duy tr&igrave; dịch vụ Hosting, VPS.</p>\r\n	</li>\r\n	<li>\r\n	<p>Xử l&yacute; giao dịch, hỗ trợ kh&aacute;ch h&agrave;ng.</p>\r\n	</li>\r\n	<li>\r\n	<p>N&acirc;ng cao trải nghiệm dịch vụ v&agrave; bảo vệ an to&agrave;n t&agrave;i khoản.</p>\r\n	</li>\r\n</ul>\r\n\r\n<hr />\r\n<p><strong>2. Bảo Vệ Th&ocirc;ng Tin</strong></p>\r\n\r\n<p>Ch&uacute;ng t&ocirc;i &aacute;p dụng c&aacute;c biện ph&aacute;p an ninh nghi&ecirc;m ngặt như m&atilde; h&oacute;a dữ liệu, tường lửa bảo vệ v&agrave; giảm thiểu nguy cơ r&ograve; rỉ th&ocirc;ng tin.</p>\r\n\r\n<p>Tuy nhi&ecirc;n, việc truyền dữ liệu qua Internet kh&ocirc;ng thể bảo đảm an to&agrave;n tuyệt đối. Ch&uacute;ng t&ocirc;i khuy&ecirc;n bạn bảo vệ t&agrave;i khoản c&aacute; nh&acirc;n bằng c&aacute;ch tạo mật khẩu mạnh v&agrave; kh&ocirc;ng chia sẻ với người kh&aacute;c.</p>\r\n\r\n<hr />\r\n<p><strong>3. Chia Sẻ Th&ocirc;ng Tin</strong></p>\r\n\r\n<p>Ch&uacute;ng t&ocirc;i cam kết kh&ocirc;ng b&aacute;n, trao đổi th&ocirc;ng tin c&aacute; nh&acirc;n của bạn cho b&ecirc;n thứ ba, trừ c&aacute;c trường hợp:</p>\r\n\r\n<ul>\r\n	<li>\r\n	<p>Theo y&ecirc;u cầu của cơ quan chức năng.</p>\r\n	</li>\r\n	<li>\r\n	<p>C&aacute;c đối t&aacute;c cung cấp dịch vụ thanh to&aacute;n hoặc hỗ trợ kh&aacute;ch h&agrave;ng.</p>\r\n	</li>\r\n</ul>\r\n\r\n<hr />\r\n<p><strong>4. Li&ecirc;n Kết Trang Web Kh&aacute;c</strong></p>\r\n\r\n<p>Trang web c&oacute; thể chứa c&aacute;c li&ecirc;n kết đến b&ecirc;n thứ ba. Ch&uacute;ng t&ocirc;i kh&ocirc;ng chịu tr&aacute;ch nhiệm về ch&iacute;nh s&aacute;ch bảo mật của họ. H&atilde;y đọc ch&iacute;nh s&aacute;ch bảo mật của c&aacute;c trang web li&ecirc;n quan trước khi cung cấp th&ocirc;ng tin c&aacute; nh&acirc;n.</p>\r\n\r\n<hr />\r\n<p><strong>5. Thay Đổi Ch&iacute;nh S&aacute;ch</strong></p>\r\n\r\n<p>Ch&uacute;ng t&ocirc;i c&oacute; thể cập nhật ch&iacute;nh s&aacute;ch n&agrave;y bất kỳ l&uacute;c n&agrave;o. Th&ocirc;ng b&aacute;o về sự thay đổi sẽ được đăng tải tr&ecirc;n trang web. Việc tiếp tục sử dụng dịch vụ đồng nghĩa với việc đồng &yacute; với c&aacute;c thay đổi mới nhất.</p>\r\n\r\n<hr />\r\n<p>&nbsp;</p>\r\n\r\n<p>Ch&uacute;ng t&ocirc;i tr&acirc;n trọng sự tin tưởng của bạn v&agrave; cam kết bảo vệ th&ocirc;ng tin c&aacute; nh&acirc;n của bạn một c&aacute;ch tốt nhất.</p>\r\n'),
(66, 'limit_api_mbbank', '3'),
(67, 'display_api_zalopay', '1'),
(68, 'money_api_zalopay', '30000'),
(69, 'limit_api_zalopay', '3'),
(70, 'money_api_momo_unlimit', '30000'),
(71, 'limit_api_momo_unlimit', '1000'),
(72, 'display_api_momo_unlimit', '1'),
(73, 'display_api_vcb', '1'),
(74, 'card_notice', '<p><span style=\"color:#e74c3c\"><strong>Lưu &yacute;: Theo quy định của nh&agrave; mạng, nạp sai mệnh gi&aacute; sẽ bị mất thẻ.</strong></span></p>\r\n'),
(75, 'money_api_vcb', '30000'),
(80, 'secret_key', '6Ld9eokpAAAAAErqv0TBwTMGDTz92iXLivM40sND'),
(81, 'site_key', '6Ld9eokpAAAAADZtf6i0DL7z3vtwDSZIIyrvlI7j'),
(83, 'ck_ref', '20'),
(84, 'notice_ref', '<p>Chia sáº»&nbsp;li&ecirc;n káº¿t n&agrave;y l&ecirc;n máº¡ng x&atilde; há»™i hoáº·c báº¡n b&egrave; cá»§a báº¡n.</p>\r\n'),
(85, 'minrut_ref', '10000'),
(86, 'listbank_ref', 'VCB\r\nMBBANK\r\nACB\r\nBIDV'),
(87, 'status_ref', '1'),
(88, 'prefix_autobank', NULL),
(89, 'bank_min', '1000'),
(90, 'bank_max', '10000000'),
(91, 'bank_notice', '<p>sdsfdsfdsfs</p>\r\n'),
(92, 'google_app_id', '142912439624-pau717qep09ljne5ic324ih76n7rpvab.apps.googleusercontent.com'),
(93, 'google_app_secret', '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'),
(94, 'telegram_status', '1'),
(95, 'telegram_chat_id', NULL),
(96, 'telegram_token', NULL),
(97, 'noti_recharge', '[{time}] <b>{username}</b> vừa nạp {amount} vào {method} thực nhận {price}.'),
(98, 'noti_action', '[{time}] \r\n- <b>Domain</b>: <code>{domain}</code>\r\n- <b>Username</b>: <code>{username}</code>\r\n- <b>Action</b>:  <code>{action}</code>\r\n- <b>IP</b>: <code>{ip}</code>'),
(104, 'vps_addon_cpu_price', '30000'),
(105, 'vps_addon_ram_price', '20000'),
(106, 'vps_addon_disk_price', '10000'),
(107, 'vps_api_url', 'https://sunihost.com/api/v1/cloudvps/'),
(108, 'vps_api_token', '260a842d7f57d97c3ab45d06a8b937cbc6817fdfa1d26ba89d13f08488eaf0d2'),
(109, 'vps_profit_margin_percent', '30'),
(110, 'cronjob_status', '1'),
(111, 'agency_api_token', NULL),
(112, 'cronjob_markup_percent', '20'),
(113, 'cronjob_discount_status', '1'),
(114, 'cronjob_affiliate_percent', '0'),
(115, 'timezone', 'Asia/Ho_Chi_Minh'),
(116, 'custom_cursor_status', '0');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `promotions`
--

CREATE TABLE `promotions` (
  `id` int(11) NOT NULL,
  `amount` int(11) NOT NULL DEFAULT 0,
  `discount` float NOT NULL DEFAULT 0,
  `create_date` datetime DEFAULT NULL,
  `update_date` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `purchased_hosting`
--

CREATE TABLE `purchased_hosting` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `package_id` int(11) NOT NULL,
  `ip` text DEFAULT NULL,
  `start_date` int(11) NOT NULL,
  `end_date` int(11) NOT NULL,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `domain_name` varchar(255) NOT NULL,
  `server_whm` text DEFAULT NULL,
  `info_package` text DEFAULT NULL,
  `price` int(11) NOT NULL DEFAULT 0,
  `month` int(11) NOT NULL DEFAULT 1,
  `total` int(11) NOT NULL DEFAULT 0,
  `status` enum('active','suspended','expired') NOT NULL,
  `trash` int(11) NOT NULL DEFAULT 0,
  `extend` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

--
-- Đang đổ dữ liệu cho bảng `purchased_hosting`
--

INSERT INTO `purchased_hosting` (`id`, `user_id`, `package_id`, `ip`, `start_date`, `end_date`, `username`, `password`, `email`, `domain_name`, `server_whm`, `info_package`, `price`, `month`, `total`, `status`, `trash`, `extend`, `created_at`) VALUES
(567, 330, 1, '103.142.152.11', 1782054922, 1789830922, 'truongvu2_host', 'Pass@123!', 'truongvu2@example.com', 'example-hosting.com', 'Server 1', '{\"name\":\"G\\u00f3i Hosting Pro\",\"ram\":\"2GB\",\"disk\":\"20GB\"}', 150000, 3, 450000, 'active', 0, 1, '2026-06-21 15:15:22');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tbl_cloudvps`
--

CREATE TABLE `tbl_cloudvps` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `vps_id` int(11) NOT NULL,
  `os_id` int(11) NOT NULL,
  `package_id` int(11) NOT NULL,
  `ip_address` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'pending',
  `start_date` int(11) NOT NULL,
  `end_date` int(11) NOT NULL,
  `cpu` int(11) NOT NULL DEFAULT 0,
  `ram` int(11) NOT NULL DEFAULT 0,
  `disk` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tbl_cloudvps_packages`
--

CREATE TABLE `tbl_cloudvps_packages` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `cpu` varchar(50) NOT NULL,
  `ram` varchar(50) NOT NULL,
  `disk` varchar(50) NOT NULL,
  `price_1_month` double NOT NULL DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `tbl_cloudvps_packages`
--

INSERT INTO `tbl_cloudvps_packages` (`id`, `product_id`, `name`, `cpu`, `ram`, `disk`, `price_1_month`, `status`) VALUES
(1, 14, 'CS 1-1-20', '0', '0', '0', 52500, 1),
(2, 15, 'CS 1-2-25', '0', '0', '0', 67500, 1),
(3, 16, 'CS 2-4-30', '0', '0', '0', 112500, 1),
(4, 17, 'CS 4-8-50', '0', '0', '0', 225000, 1),
(5, 18, 'CS 8-16-70', '0', '0', '0', 435000, 1),
(6, 19, 'CS 16-32-100', '0', '0', '0', 825000, 1),
(7, 1, 'VPS NVME 1', '0', '0', '0', 100000, 1),
(8, 2, 'VPS NVME 2', '0', '0', '0', 200000, 1),
(9, 3, 'VPS NVME 3', '0', '0', '0', 400000, 1),
(10, 4, 'VPS NVME 4', '0', '0', '0', 800000, 1);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tbl_coupons`
--

CREATE TABLE `tbl_coupons` (
  `id` int(11) NOT NULL,
  `code` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `amount` int(11) NOT NULL DEFAULT 0,
  `used` int(11) NOT NULL DEFAULT 0,
  `discount` float NOT NULL DEFAULT 0,
  `createdate` datetime NOT NULL,
  `updatedate` datetime NOT NULL,
  `min` int(11) NOT NULL DEFAULT 1000,
  `max` int(11) NOT NULL DEFAULT 10000000
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `tbl_coupons`
--

INSERT INTO `tbl_coupons` (`id`, `code`, `amount`, `used`, `discount`, `createdate`, `updatedate`, `min`, `max`) VALUES
(21, 'F56UC8TP', 1, 0, 50, '2026-06-21 22:20:09', '2026-06-21 22:20:09', 100000, 100000000);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tbl_coupon_used`
--

CREATE TABLE `tbl_coupon_used` (
  `id` int(11) NOT NULL,
  `coupon_id` int(11) NOT NULL DEFAULT 0,
  `user_id` int(11) NOT NULL DEFAULT 0,
  `trans_id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `createdate` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tbl_cronjobs`
--

CREATE TABLE `tbl_cronjobs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `trans_id` varchar(100) NOT NULL,
  `server_id` int(11) NOT NULL,
  `url` varchar(500) NOT NULL,
  `cron_expression` varchar(50) NOT NULL,
  `method` varchar(10) DEFAULT 'GET',
  `headers` text DEFAULT NULL,
  `body` text DEFAULT NULL,
  `start_date` int(11) NOT NULL,
  `end_date` int(11) NOT NULL,
  `price` decimal(15,2) NOT NULL,
  `status` varchar(50) DEFAULT 'Active',
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `tbl_cronjobs`
--

INSERT INTO `tbl_cronjobs` (`id`, `user_id`, `trans_id`, `server_id`, `url`, `cron_expression`, `method`, `headers`, `body`, `start_date`, `end_date`, `price`, `status`, `created_at`) VALUES
(2, 330, 'CJ1782049994118OJYV', 12, 'https://sunihost.com/cloudvps/api', '*/1 * * * * *', 'GET', '', '', 1782049978, 1784641978, 12000.00, 'Stopped', '2026-06-21 20:52:58');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tbl_invoices`
--

CREATE TABLE `tbl_invoices` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount` decimal(15,0) NOT NULL,
  `description` text NOT NULL,
  `status` enum('paid','unpaid','cancelled') DEFAULT 'paid',
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tbl_tickets`
--

CREATE TABLE `tbl_tickets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `status` enum('open','answered','closed') DEFAULT 'open',
  `channel` varchar(32) NOT NULL DEFAULT 'console',
  `guest_token_hash` char(64) DEFAULT NULL,
  `guest_name` varchar(100) DEFAULT NULL,
  `guest_email` varchar(190) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `tbl_tickets`
--

INSERT INTO `tbl_tickets` (`id`, `user_id`, `subject`, `status`, `channel`, `guest_token_hash`, `guest_name`, `guest_email`, `created_at`, `updated_at`) VALUES
(1, 330, 'ngjg', 'closed', 'console', NULL, NULL, NULL, '2026-06-21 01:27:09', '2026-06-21 22:25:47'),
(2, 330, 'ịkiopjk', 'closed', 'console', NULL, NULL, NULL, '2026-06-21 01:37:30', '2026-06-21 01:50:08'),
(3, 330, 'try { const footer = document.getElementById(\\\'page-footer\\\'); const container = document.getElementById(\\\'page-container\\\'); const getStyles = (el) => { if (!el) return \\\"not found\\\"; const s = window.getComputedStyle(el); return \\\"margin-bottom: \\\" + s.', 'closed', 'console', NULL, NULL, NULL, '2026-06-21 09:13:14', '2026-06-21 22:25:00'),
(4, 333, 'Lỗi vps', 'open', 'console', NULL, NULL, NULL, '2026-09-03 03:27:25', '2026-09-12 09:53:55'),
(6, 333, 'Chat hỗ trợ trực tuyến', 'open', 'landing_chat', 'e36e74737bc2513fcf5a861930af92ec99a739065fc64c65ec5b351b068b773e', NULL, NULL, '2026-09-13 02:55:25', '2026-09-13 03:57:33'),
(7, 336, 'sp', 'answered', 'console', NULL, NULL, NULL, '2026-09-13 03:57:08', '2026-09-13 04:26:10');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tbl_ticket_replies`
--

CREATE TABLE `tbl_ticket_replies` (
  `id` int(11) NOT NULL,
  `ticket_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `message` text NOT NULL,
  `is_admin` tinyint(1) DEFAULT 0,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `tbl_ticket_replies`
--

INSERT INTO `tbl_ticket_replies` (`id`, `ticket_id`, `user_id`, `message`, `is_admin`, `created_at`) VALUES
(1, 1, 330, 'Xin chào, em cần hỗ trợ cấu hình VPS ạ.', 0, '2026-06-21 01:27:09'),
(2, 1, 330, 'iuohjioj', 0, '2026-06-21 01:34:51'),
(3, 2, 330, ',polk,op', 0, '2026-06-21 01:37:30'),
(4, 2, 330, 'ygyguyg', 1, '2026-06-21 01:46:44'),
(5, 2, 330, 'jkhn', 1, '2026-06-21 01:46:54'),
(6, 2, 330, 'njhnoiu', 0, '2026-06-21 01:49:47'),
(7, 2, 330, 'ộp', 1, '2026-06-21 01:49:55'),
(8, 1, 330, 'try { const footer = document.getElementById(\\\'page-footer\\\'); const container = document.getElementById(\\\'page-container\\\'); const getStyles = (el) => { if (!el) return \\\"not found\\\"; const s = window.getComputedStyle(el); return \\\"margin-bottom: \\\" + s.marginBottom + \\\", position: \\\" + s.position + \\\", display: \\\" + s.display + \\\", height: \\\" + s.height + \\\", bottom: \\\" + s.bottom; }; console.log(\\\"COMPUTED_STYLES_FOOTER: \\\" + getStyles(footer)); console.log(\\\"COMPUTED_STYLES_CONTAINER: \\\" + getStyles(container)); } catch(e) { console.error(\\\"XSS_ERROR: \\\" + e.message); } ', 1, '2026-06-21 09:12:13'),
(9, 3, 330, 'try { const footer = document.getElementById(\\\'page-footer\\\'); const container = document.getElementById(\\\'page-container\\\'); const getStyles = (el) => { if (!el) return \\\"not found\\\"; const s = window.getComputedStyle(el); return \\\"margin-bottom: \\\" + s.marginBottom + \\\", position: \\\" + s.position + \\\", display: \\\" + s.display + \\\", height: \\\" + s.height + \\\", bottom: \\\" + s.bottom; }; console.log(\\\"COMPUTED_STYLES_FOOTER: \\\" + getStyles(footer)); console.log(\\\"COMPUTED_STYLES_CONTAINER: \\\" + getStyles(container)); } catch(e) { console.error(\\\"XSS_ERROR: \\\" + e.message); } ', 0, '2026-06-21 09:13:14'),
(10, 4, 333, 'em cần hỗ trợ không thể kết nối VPS, và VPS quá là lag', 0, '2026-09-03 03:27:25'),
(11, 4, 333, 'shop thấy bth mà ní', 1, '2026-09-12 09:36:57'),
(12, 4, 333, 'ổn chưa bạn', 1, '2026-09-12 09:49:49'),
(13, 4, 333, 'alo', 1, '2026-09-12 09:50:06'),
(14, 4, 333, 'ổn ạ', 0, '2026-09-12 09:53:38'),
(15, 4, 333, 'shop oi cho em hỏi ạ', 0, '2026-09-12 09:53:55'),
(17, 6, 333, 'hi', 0, '2026-09-13 02:55:25'),
(18, 7, 336, 'dạ', 0, '2026-09-13 03:57:08'),
(19, 6, 333, 'bạn cần hỗ trợ vấn đề gì', 0, '2026-09-13 03:57:33'),
(20, 7, 333, 'bạn cần giúp gì nè', 1, '2026-09-13 03:59:03'),
(21, 7, 336, 'dạ hcj', 0, '2026-09-13 04:00:05'),
(22, 7, 333, 'ok bạn', 1, '2026-09-13 04:12:34'),
(23, 7, 333, 'bạn cần hỗ trợ gì thêm thì nhắn mình nhé', 1, '2026-09-13 04:26:10');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tb_pusher`
--

CREATE TABLE `tb_pusher` (
  `id` int(10) UNSIGNED NOT NULL,
  `pusher_app_id` varchar(255) NOT NULL,
  `pusher_cluster` varchar(255) NOT NULL,
  `pusher_key` varchar(255) NOT NULL,
  `pusher_secret` varchar(255) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `tb_pusher`
--

INSERT INTO `tb_pusher` (`id`, `pusher_app_id`, `pusher_cluster`, `pusher_key`, `pusher_secret`) VALUES
(1, '1480595', 'ap1', 'c9bc97f3df0bcbdaac9f', '36d054c24dc95cea587b');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` text DEFAULT NULL,
  `password` text DEFAULT NULL,
  `name` text DEFAULT NULL,
  `email` text DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `cccd` varchar(20) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `level` text DEFAULT NULL,
  `ctv` int(11) DEFAULT 0,
  `token` text DEFAULT NULL,
  `ip` text DEFAULT NULL,
  `device` text DEFAULT NULL,
  `otp` text DEFAULT NULL,
  `token_password` text CHARACTER SET utf8 COLLATE utf8_vietnamese_ci DEFAULT NULL,
  `money` int(11) NOT NULL DEFAULT 0,
  `total_money` int(11) NOT NULL DEFAULT 0,
  `chietkhau` int(11) NOT NULL DEFAULT 0,
  `banned` int(11) NOT NULL DEFAULT 0,
  `telegram_id` text DEFAULT NULL,
  `telegram_token` text DEFAULT NULL,
  `status_telegram` int(11) NOT NULL DEFAULT 0,
  `create_date` text DEFAULT NULL,
  `time_session` text DEFAULT NULL,
  `time_request` int(11) DEFAULT 0,
  `login_attempts` int(11) DEFAULT 0,
  `provider` text DEFAULT NULL,
  `provider_id` text DEFAULT NULL,
  `secretkey` text DEFAULT NULL,
  `status_2fa` int(11) DEFAULT 0,
  `ref_id` int(11) DEFAULT 0,
  `ref_click` int(11) DEFAULT 0,
  `ref_money` int(11) DEFAULT 0,
  `ref_total_money` int(11) DEFAULT 0,
  `ref_amount` int(11) DEFAULT 0,
  `ref_ck` int(11) DEFAULT 0,
  `wallet` int(11) DEFAULT 0,
  `noti_extend` int(11) DEFAULT 0,
  `last_activity_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

--
-- Đang đổ dữ liệu cho bảng `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `name`, `email`, `phone`, `cccd`, `avatar`, `level`, `ctv`, `token`, `ip`, `device`, `otp`, `token_password`, `money`, `total_money`, `chietkhau`, `banned`, `telegram_id`, `telegram_token`, `status_telegram`, `create_date`, `time_session`, `time_request`, `login_attempts`, `provider`, `provider_id`, `secretkey`, `status_2fa`, `ref_id`, `ref_click`, `ref_money`, `ref_total_money`, `ref_amount`, `ref_ck`, `wallet`, `noti_extend`, `last_activity_at`) VALUES
(333, 'meowadmin', 'e587fe3b936d13ea0dd0a0c9457c496d319f46c3', NULL, 'tieubaoboi532005@gmail.com', NULL, NULL, '/upload/avatars/avatar-333-layer-a186-9c6326200258a3ddd6868a6ce2c0e7fb.webp', 'admin', 0, '038de29426f4355df5b6f5bec2e4d08d', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36', NULL, NULL, 0, 0, 0, 0, NULL, NULL, 0, '2026/09/02 20:05:39', '1789244500', 0, 0, NULL, NULL, 'C2LF37Q4DMOEBNVE', 0, 0, 0, 0, 0, 0, 0, 0, 0, '2026-09-13 04:40:27'),
(336, 'meowtest', 'e587fe3b936d13ea0dd0a0c9457c496d319f46c3', 'NGUYEN LAM HUNG', 'tieubaoboi532000@gmail.com', '0888941220', '052205015328', '/upload/avatars/avatar-336-layer-a187-ee9577d6bb52a4f27a9d3bd1c91fc1aa.webp', NULL, 0, 'a3c8d619949adf07164aa548b9bc6243', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', NULL, NULL, 0, 0, 0, 0, NULL, NULL, 0, '2026/09/13 03:19:36', '1789522190', 0, 0, NULL, NULL, 'RUDZPKPPZ25ASP6S', 0, 0, 0, 0, 0, 0, 0, 0, 0, '2026-09-16 09:54:23');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `whm_info`
--

CREATE TABLE `whm_info` (
  `id` int(11) NOT NULL,
  `ip` text DEFAULT NULL,
  `username` text DEFAULT NULL,
  `password` text DEFAULT NULL,
  `status` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

--
-- Đang đổ dữ liệu cho bảng `whm_info`
--

INSERT INTO `whm_info` (`id`, `ip`, `username`, `password`, `status`, `created_at`) VALUES
(3, '36.50.134.11', 'root', 'p2cloud_net', 1, '2025-03-30 13:48:14');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `auth_tokens`
--
ALTER TABLE `auth_tokens`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `bank`
--
ALTER TABLE `bank`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- Chỉ mục cho bảng `cards`
--
ALTER TABLE `cards`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `trans_id` (`trans_id`);

--
-- Chỉ mục cho bảng `forum_categories`
--
ALTER TABLE `forum_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_forum_categories_slug` (`slug`),
  ADD KEY `idx_forum_categories_active_order` (`is_active`,`sort_order`);

--
-- Chỉ mục cho bảng `forum_chat_messages`
--
ALTER TABLE `forum_chat_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_forum_chat_conversation` (`conversation_id`,`created_at`),
  ADD KEY `idx_forum_chat_receiver` (`receiver_id`,`is_read`),
  ADD KEY `fk_forum_chat_sender` (`sender_id`);

--
-- Chỉ mục cho bảng `forum_comments`
--
ALTER TABLE `forum_comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_forum_comments_post` (`post_id`,`parent_id`,`created_at`),
  ADD KEY `idx_forum_comments_user` (`user_id`),
  ADD KEY `fk_forum_comments_parent` (`parent_id`);

--
-- Chỉ mục cho bảng `forum_conversations`
--
ALTER TABLE `forum_conversations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_forum_conversation_user` (`user_id`),
  ADD KEY `idx_forum_conversations_admin` (`admin_id`,`updated_at`);

--
-- Chỉ mục cho bảng `forum_notifications`
--
ALTER TABLE `forum_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_forum_notifications_user` (`user_id`,`is_read`,`created_at`);

--
-- Chỉ mục cho bảng `forum_posts`
--
ALTER TABLE `forum_posts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_forum_posts_feed` (`status`,`is_pinned`,`created_at`),
  ADD KEY `idx_forum_posts_category` (`category_id`,`status`),
  ADD KEY `idx_forum_posts_user` (`user_id`);

--
-- Chỉ mục cho bảng `forum_post_views`
--
ALTER TABLE `forum_post_views`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_forum_post_views_user` (`post_id`,`user_id`),
  ADD UNIQUE KEY `uq_forum_post_views_guest` (`post_id`,`guest_key`),
  ADD KEY `idx_forum_post_views_created` (`created_at`),
  ADD KEY `fk_forum_post_views_user` (`user_id`);

--
-- Chỉ mục cho bảng `forum_reactions`
--
ALTER TABLE `forum_reactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_forum_reaction_target` (`user_id`,`target_type`,`target_id`),
  ADD KEY `idx_forum_reactions_target` (`target_type`,`target_id`,`reaction_type`);

--
-- Chỉ mục cho bảng `hosting_packages`
--
ALTER TABLE `hosting_packages`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `legal_acceptances`
--
ALTER TABLE `legal_acceptances`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_legal_acceptance_user` (`user_id`,`accepted_at`),
  ADD KEY `idx_legal_acceptance_document` (`document_id`,`user_id`);

--
-- Chỉ mục cho bảng `legal_documents`
--
ALTER TABLE `legal_documents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_legal_document_version` (`slug`,`version`),
  ADD KEY `idx_legal_document_active` (`document_type`,`status`,`effective_at`);

--
-- Chỉ mục cho bảng `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `log_balance`
--
ALTER TABLE `log_balance`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `log_ref`
--
ALTER TABLE `log_ref`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `operation_locks`
--
ALTER TABLE `operation_locks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_operation_key` (`operation_key`),
  ADD KEY `idx_operation_user_status` (`operation`,`user_id`,`status`),
  ADD KEY `idx_operation_expires` (`expires_at`);

--
-- Chỉ mục cho bảng `options`
--
ALTER TABLE `options`
  ADD PRIMARY KEY (`id`) USING BTREE;

--
-- Chỉ mục cho bảng `promotions`
--
ALTER TABLE `promotions`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `purchased_hosting`
--
ALTER TABLE `purchased_hosting`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `tbl_cloudvps`
--
ALTER TABLE `tbl_cloudvps`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `tbl_cloudvps_packages`
--
ALTER TABLE `tbl_cloudvps_packages`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `tbl_coupons`
--
ALTER TABLE `tbl_coupons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Chỉ mục cho bảng `tbl_coupon_used`
--
ALTER TABLE `tbl_coupon_used`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `tbl_cronjobs`
--
ALTER TABLE `tbl_cronjobs`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `tbl_invoices`
--
ALTER TABLE `tbl_invoices`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `tbl_tickets`
--
ALTER TABLE `tbl_tickets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tickets_guest_chat` (`guest_token_hash`,`status`,`updated_at`),
  ADD KEY `idx_tickets_user_channel` (`user_id`,`channel`,`status`,`updated_at`);

--
-- Chỉ mục cho bảng `tbl_ticket_replies`
--
ALTER TABLE `tbl_ticket_replies`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `tb_pusher`
--
ALTER TABLE `tb_pusher`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_users_last_activity` (`last_activity_at`);

--
-- Chỉ mục cho bảng `whm_info`
--
ALTER TABLE `whm_info`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `auth_tokens`
--
ALTER TABLE `auth_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=692;

--
-- AUTO_INCREMENT cho bảng `bank`
--
ALTER TABLE `bank`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT cho bảng `cards`
--
ALTER TABLE `cards`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT cho bảng `forum_categories`
--
ALTER TABLE `forum_categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT cho bảng `forum_chat_messages`
--
ALTER TABLE `forum_chat_messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT cho bảng `forum_comments`
--
ALTER TABLE `forum_comments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT cho bảng `forum_conversations`
--
ALTER TABLE `forum_conversations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT cho bảng `forum_notifications`
--
ALTER TABLE `forum_notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT cho bảng `forum_posts`
--
ALTER TABLE `forum_posts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT cho bảng `forum_post_views`
--
ALTER TABLE `forum_post_views`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT cho bảng `forum_reactions`
--
ALTER TABLE `forum_reactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT cho bảng `hosting_packages`
--
ALTER TABLE `hosting_packages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT cho bảng `invoices`
--
ALTER TABLE `invoices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `legal_acceptances`
--
ALTER TABLE `legal_acceptances`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT cho bảng `legal_documents`
--
ALTER TABLE `legal_documents`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT cho bảng `logs`
--
ALTER TABLE `logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT cho bảng `log_balance`
--
ALTER TABLE `log_balance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `log_ref`
--
ALTER TABLE `log_ref`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `operation_locks`
--
ALTER TABLE `operation_locks`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT cho bảng `options`
--
ALTER TABLE `options`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=117;

--
-- AUTO_INCREMENT cho bảng `promotions`
--
ALTER TABLE `promotions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `purchased_hosting`
--
ALTER TABLE `purchased_hosting`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=568;

--
-- AUTO_INCREMENT cho bảng `tbl_cloudvps`
--
ALTER TABLE `tbl_cloudvps`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `tbl_cloudvps_packages`
--
ALTER TABLE `tbl_cloudvps_packages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT cho bảng `tbl_coupons`
--
ALTER TABLE `tbl_coupons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT cho bảng `tbl_coupon_used`
--
ALTER TABLE `tbl_coupon_used`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `tbl_cronjobs`
--
ALTER TABLE `tbl_cronjobs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT cho bảng `tbl_invoices`
--
ALTER TABLE `tbl_invoices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `tbl_tickets`
--
ALTER TABLE `tbl_tickets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT cho bảng `tbl_ticket_replies`
--
ALTER TABLE `tbl_ticket_replies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT cho bảng `tb_pusher`
--
ALTER TABLE `tb_pusher`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT cho bảng `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=337;

--
-- AUTO_INCREMENT cho bảng `whm_info`
--
ALTER TABLE `whm_info`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `forum_chat_messages`
--
ALTER TABLE `forum_chat_messages`
  ADD CONSTRAINT `fk_forum_chat_conversation` FOREIGN KEY (`conversation_id`) REFERENCES `forum_conversations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_forum_chat_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_forum_chat_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `forum_comments`
--
ALTER TABLE `forum_comments`
  ADD CONSTRAINT `fk_forum_comments_parent` FOREIGN KEY (`parent_id`) REFERENCES `forum_comments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_forum_comments_post` FOREIGN KEY (`post_id`) REFERENCES `forum_posts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_forum_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `forum_conversations`
--
ALTER TABLE `forum_conversations`
  ADD CONSTRAINT `fk_forum_conversations_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_forum_conversations_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `forum_notifications`
--
ALTER TABLE `forum_notifications`
  ADD CONSTRAINT `fk_forum_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `forum_posts`
--
ALTER TABLE `forum_posts`
  ADD CONSTRAINT `fk_forum_posts_category` FOREIGN KEY (`category_id`) REFERENCES `forum_categories` (`id`),
  ADD CONSTRAINT `fk_forum_posts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `forum_post_views`
--
ALTER TABLE `forum_post_views`
  ADD CONSTRAINT `fk_forum_post_views_post` FOREIGN KEY (`post_id`) REFERENCES `forum_posts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_forum_post_views_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `forum_reactions`
--
ALTER TABLE `forum_reactions`
  ADD CONSTRAINT `fk_forum_reactions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `legal_acceptances`
--
ALTER TABLE `legal_acceptances`
  ADD CONSTRAINT `fk_legal_acceptance_document` FOREIGN KEY (`document_id`) REFERENCES `legal_documents` (`id`),
  ADD CONSTRAINT `fk_legal_acceptance_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
