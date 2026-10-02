-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Máy chủ: localhost:3306
-- Thời gian đã tạo: Th7 08, 2026 lúc 01:50 AM
-- Phiên bản máy phục vụ: 10.5.29-MariaDB
-- Phiên bản PHP: 8.3.31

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
(14, 'favicon', '/upload/theme/75DACSMBN.png'),
(17, 'logo', '/upload/theme/DA163.png'),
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
(108, 'vps_api_token', NULL),
(109, 'vps_profit_margin_percent', '30'),
(110, 'cronjob_status', '1'),
(111, 'agency_api_token', NULL),
(112, 'cronjob_markup_percent', '20'),
(113, 'cronjob_discount_status', '1'),
(114, 'cronjob_affiliate_percent', '0');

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
  `user_id` int(11) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `status` enum('open','answered','closed') DEFAULT 'open',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `tbl_tickets`
--

INSERT INTO `tbl_tickets` (`id`, `user_id`, `subject`, `status`, `created_at`, `updated_at`) VALUES
(1, 330, 'ngjg', 'closed', '2026-06-21 01:27:09', '2026-06-21 22:25:47'),
(2, 330, 'ịkiopjk', 'closed', '2026-06-21 01:37:30', '2026-06-21 01:50:08'),
(3, 330, 'try { const footer = document.getElementById(\\\'page-footer\\\'); const container = document.getElementById(\\\'page-container\\\'); const getStyles = (el) => { if (!el) return \\\"not found\\\"; const s = window.getComputedStyle(el); return \\\"margin-bottom: \\\" + s.', 'closed', '2026-06-21 09:13:14', '2026-06-21 22:25:00');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tbl_ticket_replies`
--

CREATE TABLE `tbl_ticket_replies` (
  `id` int(11) NOT NULL,
  `ticket_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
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
(9, 3, 330, 'try { const footer = document.getElementById(\\\'page-footer\\\'); const container = document.getElementById(\\\'page-container\\\'); const getStyles = (el) => { if (!el) return \\\"not found\\\"; const s = window.getComputedStyle(el); return \\\"margin-bottom: \\\" + s.marginBottom + \\\", position: \\\" + s.position + \\\", display: \\\" + s.display + \\\", height: \\\" + s.height + \\\", bottom: \\\" + s.bottom; }; console.log(\\\"COMPUTED_STYLES_FOOTER: \\\" + getStyles(footer)); console.log(\\\"COMPUTED_STYLES_CONTAINER: \\\" + getStyles(container)); } catch(e) { console.error(\\\"XSS_ERROR: \\\" + e.message); } ', 0, '2026-06-21 09:13:14');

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
  `noti_extend` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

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
(3, '36.50.134.12', 'root', 'p2cloud_net', 1, '2025-03-30 13:48:14');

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
  ADD PRIMARY KEY (`id`);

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
  ADD PRIMARY KEY (`id`);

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
-- AUTO_INCREMENT cho bảng `logs`
--
ALTER TABLE `logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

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
-- AUTO_INCREMENT cho bảng `options`
--
ALTER TABLE `options`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=115;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT cho bảng `tbl_ticket_replies`
--
ALTER TABLE `tbl_ticket_replies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT cho bảng `tb_pusher`
--
ALTER TABLE `tb_pusher`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT cho bảng `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=333;

--
-- AUTO_INCREMENT cho bảng `whm_info`
--
ALTER TABLE `whm_info`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
