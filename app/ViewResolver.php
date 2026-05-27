<?php
declare(strict_types=1);

namespace App;

final class ViewResolver
{
    public static function resolve(string $path, ?array $currentUser, string $publicDir): array
    {
        $viewsBaseDir = $publicDir . '/../views';
        $viewFile = null;
        $redirectRoute = null;
        $flashErrors = [];

        if ($path === '/') {
            $viewFile = $viewsBaseDir . '/home/index.php';
        } elseif ($path === '/search') {
            $viewFile = $viewsBaseDir . '/search/index.php';
        } elseif ($path === '/community') {
            $viewFile = $viewsBaseDir . '/community/index.php';
        } elseif ($path === '/login') {
            $viewFile = $viewsBaseDir . '/auth/login.php';
        } elseif ($path === '/register') {
            $viewFile = $viewsBaseDir . '/auth/register.php';
        } elseif ($path === '/email-action') {
            $viewFile = $viewsBaseDir . '/auth/email_action.php';
        } elseif ($path === '/workbench') {
            $viewFile = $viewsBaseDir . '/workbench/index.php';
        } elseif ($path === '/settings') {
            $perms = is_array($currentUser['permissions'] ?? null) ? $currentUser['permissions'] : [];
            if (empty($perms['all']) && empty($perms['manage_settings']) && empty($perms['manage_categories'])) {
                $redirectRoute = '/workbench';
                $flashErrors[] = '无权限访问系统设置';
            } else {
                $viewFile = $viewsBaseDir . '/settings/index.php';
            }
        } elseif ($path === '/users') {
            $perms = is_array($currentUser['permissions'] ?? null) ? $currentUser['permissions'] : [];
            $canAccessUsersPage = !empty($perms['all'])
                || !empty($perms['manage_users'])
                || !empty($perms['manage_users_approve'])
                || !empty($perms['manage_users_reject_blacklist'])
                || !empty($perms['manage_users_unban'])
                || !empty($perms['manage_users_toggle_status'])
                || !empty($perms['manage_users_edit'])
                || !empty($perms['manage_users_delete']);
            if (!$canAccessUsersPage) {
                $redirectRoute = '/workbench';
                $flashErrors[] = '无权限访问用户管理';
            } else {
                $viewFile = $viewsBaseDir . '/users/index.php';
            }
        } elseif ($path === '/article/view') {
            $viewFile = $viewsBaseDir . '/article/view.php';
        } elseif ($path === '/profile') {
            if (!$currentUser) {
                $redirectRoute = '/login';
            } else {
                $viewFile = $viewsBaseDir . '/profile/index.php';
            }
        }

        return [
            'view_file' => $viewFile,
            'redirect_route' => $redirectRoute,
            'flash_errors' => $flashErrors,
        ];
    }
}
