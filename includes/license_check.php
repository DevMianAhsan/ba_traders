<?php
/**
 * Software License & Annual Subscription Manager
 * Developed for Chairman Management System
 * Author: TheWebConcept.com
 */

if (!defined('LICENSE_SALT')) {
    define('LICENSE_SALT', 'TheWebConcept_Chairman_2026_Salt_#k9X!z');
}

if (!function_exists('get_license_file_path')) {
    function get_license_file_path() {
        return __DIR__ . '/../license.json';
    }
}

if (!function_exists('generate_license_signature')) {
    function generate_license_signature($client, $installed, $expiry, $salt = LICENSE_SALT) {
        return hash_hmac('sha256', "{$client}|{$installed}|{$expiry}", $salt);
    }
}

/**
 * Generate a valid activation/renewal key
 * Types: ACTIVATE or RENEW
 * Example: ACTIVATE-12M-20271119-A1B2C3D4
 */
if (!function_exists('generate_renewal_token')) {
    function generate_renewal_token($months = 12, $base_date = null, $prefix = 'ACTIVATE') {
        $prefix = strtoupper($prefix);
        if (!in_array($prefix, ['ACTIVATE', 'RENEW', 'KEY', 'CHAIRMAN'])) {
            $prefix = 'ACTIVATE';
        }

        $base = $base_date ? strtotime($base_date) : time();
        $new_expiry = date('Y-m-d', strtotime("+{$months} months", $base));
        $date_compact = str_replace('-', '', $new_expiry);
        $payload = "{$prefix}-{$months}M-{$date_compact}";
        $sig = strtoupper(substr(hash_hmac('sha256', $payload, LICENSE_SALT), 0, 8));
        return "{$payload}-{$sig}";
    }
}

/**
 * Verify and apply an activation or renewal key
 */
if (!function_exists('apply_renewal_token')) {
    function apply_renewal_token($token) {
        $token = strtoupper(trim($token));
        $parts = explode('-', $token);
        $valid_prefixes = ['ACTIVATE', 'RENEW', 'KEY', 'CHAIRMAN'];

        if (count($parts) !== 4 || !in_array($parts[0], $valid_prefixes)) {
            return ['success' => false, 'message' => 'Invalid license key format.'];
        }

        $months = (int)str_replace('M', '', $parts[1]);
        $date_compact = $parts[2];
        $sig_provided = $parts[3];

        $payload = "{$parts[0]}-{$parts[1]}-{$date_compact}";
        $expected_sig = strtoupper(substr(hash_hmac('sha256', $payload, LICENSE_SALT), 0, 8));

        if (!hash_equals($expected_sig, $sig_provided)) {
            return ['success' => false, 'message' => 'Invalid or forged license key.'];
        }

        // Calculate new expiration date
        $today = date('Y-m-d');
        $license = load_license_data();
        $is_new_activation = (($license['status'] ?? '') !== 'active' || empty($license['expiry_date']));

        // Calculate expiration date directly from key
        if (strlen($date_compact) === 8) {
            $new_expiry = substr($date_compact, 0, 4) . '-' . substr($date_compact, 4, 2) . '-' . substr($date_compact, 6, 2);
        } else {
            $new_expiry = date('Y-m-d', strtotime("+{$months} months", strtotime($today)));
        }

        $new_installed = !empty($license['installed_date']) ? $license['installed_date'] : $today;

        $license['installed_date'] = $new_installed;
        $license['expiry_date'] = $new_expiry;
        $license['status'] = 'active';
        $license['signature'] = generate_license_signature($license['client_name'], $new_installed, $new_expiry);

        if (save_license_data($license)) {
            $action_word = $is_new_activation ? "activated" : "renewed";
            return [
                'success' => true, 
                'message' => "Software successfully {$action_word} until " . date('d M, Y', strtotime($new_expiry)) . "!"
            ];
        } else {
            return ['success' => false, 'message' => 'Failed to save updated license file. Check write permissions.'];
        }
    }
}

/**
 * Load or initialize license data
 */
if (!function_exists('load_license_data')) {
    function load_license_data() {
        $file = get_license_file_path();
        if (file_exists($file)) {
            $data = json_decode(file_get_contents($file), true);
            if (is_array($data) && isset($data['client_name'])) {
                return $data;
            }
        }

        // Default state when fresh files are uploaded: UNACTIVATED
        $today = date('Y-m-d');
        $client = "BA Traders";

        $default = [
            'client_name'        => $client,
            'software_name'      => 'Chairman Management System',
            'developer_name'     => 'TheWebConcept.com',
            'developer_phone'    => '0313-7573667',
            'developer_whatsapp' => '923137573667',
            'developer_email'    => 'info@thewebconcept.com',
            'installed_date'     => $today,
            'expiry_date'        => '',          // Empty: requires activation key!
            'status'             => 'unactivated', // Locked until key is entered
            'master_pin'         => '7573',
            'signature'          => ''
        ];

        save_license_data($default);
        return $default;
    }
}

if (!function_exists('save_license_data')) {
    function save_license_data($data) {
        $file = get_license_file_path();
        return (bool)file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
    }
}

/**
 * Check if the license is currently valid & active
 */
if (!function_exists('is_license_valid')) {
    function is_license_valid() {
        $license = load_license_data();

        // Must be in active status with an expiry date
        if (($license['status'] ?? '') !== 'active' || empty($license['expiry_date'])) {
            return false;
        }

        // Verify cryptographic signature
        $expected_sig = generate_license_signature(
            $license['client_name'], 
            $license['installed_date'] ?? '', 
            $license['expiry_date']
        );

        if (!hash_equals($expected_sig, $license['signature'] ?? '')) {
            return false; // Tampered!
        }

        // Verify date has not passed
        $today = date('Y-m-d');
        if ($today > $license['expiry_date']) {
            return false; // Expired!
        }

        return true;
    }
}

/**
 * Days remaining in license
 */
if (!function_exists('get_license_days_remaining')) {
    function get_license_days_remaining() {
        $license = load_license_data();
        if (empty($license['expiry_date']) || ($license['status'] ?? '') !== 'active') {
            return 0;
        }
        $now = strtotime(date('Y-m-d'));
        $expiry = strtotime($license['expiry_date']);
        return (int)round(($expiry - $now) / 86400);
    }
}

/**
 * Enforce license check across all web pages
 */
if (!function_exists('enforce_license')) {
    function enforce_license() {
        $currentPage = basename(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($currentPage === 'expired.php' || $currentPage === 'generate_key.php' || $currentPage === 'test_license.php') {
            return;
        }

        if (!is_license_valid()) {
            if (!headers_sent()) {
                header('Location: expired.php');
                exit();
            } else {
                echo "<script>window.location.href = 'expired.php';</script>";
                exit();
            }
        }
    }
}

// Automatically enforce check if loaded in web request
if (php_sapi_name() !== 'cli') {
    enforce_license();
}
