<?php
declare(strict_types=1);

if (!function_exists('vynx_routes')) {
    function vynx_routes(): array
    {
        return [
            'home' => vc_url(),
            'home_anchor' => vc_url('#home'),
            'pricing' => vc_url('products/'),
            'products' => vc_url('products/'),
            'control' => vc_url('#control'),
            'solutions' => vc_url('#solutions'),
            'workflow' => vc_url('#workflow'),
            'faq' => vc_url('#faq'),
            'support' => vc_url('#support'),
            'login' => vc_url('auth/login.php'),
            'register' => vc_url('auth/register.php'),
            'forgot_password' => vc_url('auth/forgot-password.php'),
            'reset_password' => vc_url('auth/reset-password.php'),
            'profile' => vc_url('profile/index.php'),
            'logout' => vc_url('auth/logout.php'),
        ];
    }
}

if (!function_exists('vynx_render_layout')) {
    function vynx_render_layout(callable $contentRenderer, array $options = []): void
    {
        global $site, $pageTitle, $pageDescription, $bodyClass, $stylesheetPath, $layoutRoutes, $layoutShowHeader;

        $layoutRoutes = vynx_routes();
        $pageTitle = (string) ($options['title'] ?? ($pageTitle ?? $site['name']));
        $pageDescription = (string) ($options['description'] ?? ($pageDescription ?? $site['description']));
        $bodyClass = (string) ($options['body_class'] ?? ($bodyClass ?? ''));
        $stylesheetPath = (string) ($options['stylesheet'] ?? ($stylesheetPath ?? 'assets/css/vynx-bundle.min.css'));
        $layoutShowHeader = (bool) ($options['show_header'] ?? true);

        require dirname(__DIR__) . '/partials/head.php';

        if ($layoutShowHeader) {
            require dirname(__DIR__) . '/partials/header.php';
        }

        $contentRenderer($layoutRoutes);

        require dirname(__DIR__) . '/partials/footer.php';
    }
}
