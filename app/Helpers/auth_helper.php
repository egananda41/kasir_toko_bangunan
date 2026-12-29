<?php

if (!function_exists('current_user')) {
    function current_user(): array
    {
        $session = session();

        return [
            'id'        => $session->get('user_id'),
            'username'  => $session->get('username'),
            'full_name' => $session->get('full_name'),
            'email'     => $session->get('email'),
            'role_id'   => $session->get('role_id'),
            'role_slug' => $session->get('role_slug'),
            'role_name' => $session->get('role_name'),
        ];
    }
}

if (!function_exists('user_role')) {
    function user_role(): string
    {
        return (string) session()->get('role_slug');
    }
}

if (!function_exists('has_role')) {
    function has_role(string|array $roles): bool
    {
        $currentRole = user_role();
        if ($currentRole === '') {
            return false;
        }

        if (is_string($roles)) {
            return $currentRole === $roles;
        }

        return in_array($currentRole, $roles, true);
    }
}

if (!function_exists('format_rupiah')) {
    function format_rupiah(float|int|string|null $amount): string
    {
        $val = (float) ($amount ?? 0);
        if ($val < 0) {
            return '-Rp ' . number_format(abs($val), 0, ',', '.');
        }

        return 'Rp ' . number_format($val, 0, ',', '.');
    }
}

if (!function_exists('format_qty')) {
    function format_qty(float|int|string|null $qty): string
    {
        $val = (float) ($qty ?? 0);
        if (fmod($val, 1.0) == 0.0) {
            return number_format($val, 0, ',', '.');
        }

        return rtrim(rtrim(number_format($val, 4, ',', '.'), '0'), ',');
    }
}
