<?php
/**
 * Production Guard dùng chung cho toàn bộ test suite PHP ghi/sửa DB trên VinFast Minh Ngân.
 * Kiểm tra đồng thời:
 *   1. wp_get_environment_type() === 'local'
 *   2. home_url() và site_url() thuộc allowlist local của Minh Ngân (localhost:10011 / 127.0.0.1:10011 / vinfastminhnganphutho-3s.local)
 *   3. DB_NAME === 'local'
 */

defined('ABSPATH') || exit;

if (!function_exists('vf_test_evaluate_production_guard')) {
    /**
     * @return array{ok:bool,reasons:array<int,string>}
     */
    function vf_test_evaluate_production_guard(string $env_type, string $home_url, string $site_url, string $db_name): array {
        $reasons       = [];
        $allowed_hosts = ['localhost', '127.0.0.1', 'vinfastminhnganphutho-3s.local'];
        $home_parts    = wp_parse_url($home_url);
        $site_parts    = wp_parse_url($site_url);
        $home_host     = strtolower((string) ($home_parts['host'] ?? ''));
        $site_host     = strtolower((string) ($site_parts['host'] ?? ''));
        $home_port     = isset($home_parts['port']) ? (int) $home_parts['port'] : null;
        $site_port     = isset($site_parts['port']) ? (int) $site_parts['port'] : null;

        if ($env_type !== 'local') {
            $reasons[] = "wp_get_environment_type()='{$env_type}' !== 'local'";
        }
        if (!in_array($home_host, $allowed_hosts, true)) {
            $reasons[] = "home_url host '{$home_host}' không thuộc allowlist local Minh Ngân";
        } elseif (in_array($home_host, ['localhost', '127.0.0.1'], true) && $home_port !== null && $home_port !== 10011) {
            $reasons[] = "home_url port '{$home_port}' !== 10011";
        }
        if (!in_array($site_host, $allowed_hosts, true)) {
            $reasons[] = "site_url host '{$site_host}' không thuộc allowlist local Minh Ngân";
        } elseif (in_array($site_host, ['localhost', '127.0.0.1'], true) && $site_port !== null && $site_port !== 10011) {
            $reasons[] = "site_url port '{$site_port}' !== 10011";
        }
        if ($db_name !== 'local') {
            $reasons[] = "DB_NAME='{$db_name}' !== 'local'";
        }

        return [
            'ok'      => empty($reasons),
            'reasons' => $reasons,
        ];
    }
}

if (!defined('VF_TEST_GUARD_LIBRARY_ONLY')) {
    $env_type = function_exists('wp_get_environment_type') ? (string) wp_get_environment_type() : '';
    $db_name  = defined('DB_NAME') ? (string) DB_NAME : '';
    $guard    = vf_test_evaluate_production_guard($env_type, (string) home_url(), (string) site_url(), $db_name);
    if (!$guard['ok']) {
        fwrite(STDERR, "ABORT [Production Guard]: Từ chối chạy test ghi DB — " . implode('; ', $guard['reasons']) . "\n");
        exit(2);
    }
}
