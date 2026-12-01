<?php
/**
 * Developer License Key Generator Tool
 * Run from CLI: php generate_key.php [months] [type]
 * e.g. php generate_key.php 12 ACTIVATE
 * Or browser: generate_key.php?pin=7573&months=12&type=ACTIVATE
 */

require_once __DIR__ . '/includes/license_check.php';
$license = load_license_data();

$is_cli = (php_sapi_name() === 'cli');

if (!$is_cli) {
    $pin = $_GET['pin'] ?? '';
    if ($pin !== ($license['master_pin'] ?? '7573')) {
        die("<h3>Access Denied. Pass ?pin=YOUR_PIN to generate key.</h3>");
    }
}

$months = 12;
$type = 'ACTIVATE';

if ($is_cli) {
    if (isset($argv[1])) $months = (int)$argv[1];
    if (isset($argv[2])) $type = strtoupper($argv[2]);
} else {
    if (isset($_GET['months'])) $months = (int)$_GET['months'];
    if (isset($_GET['type'])) $type = strtoupper($_GET['type']);
}

if (!in_array($type, ['ACTIVATE', 'RENEW'])) {
    $type = 'ACTIVATE';
}

$base_date = (!empty($license['expiry_date']) && strtotime($license['expiry_date']) > time()) 
    ? $license['expiry_date'] 
    : date('Y-m-d');

$new_expiry = date('Y-m-d', strtotime("+{$months} months", strtotime($base_date)));
$key = generate_renewal_token($months, $base_date, $type);

if ($is_cli) {
    echo "====================================================\n";
    echo "  CHAIRMAN SOFTWARE - LICENSE KEY GENERATOR\n";
    echo "====================================================\n";
    echo "Client:       " . $license['client_name'] . "\n";
    echo "Key Type:     " . $type . "\n";
    echo "Duration:     " . $months . " Months\n";
    echo "Valid Until:  " . $new_expiry . "\n";
    echo "LICENSE KEY:  " . $key . "\n";
    echo "====================================================\n";
} else {
    header('Content-Type: text/html');
    echo "<div style='font-family: -apple-system, sans-serif; max-width: 620px; margin: 40px auto; padding: 25px; border: 2px solid #0284c7; border-radius: 12px; background:#fff;'>";
    echo "<h2 style='color:#0284c7; margin-top:0;'>License Key Generated ({$type})</h2>";
    echo "<p><b>Client:</b> " . htmlspecialchars($license['client_name']) . "</p>";
    echo "<p><b>Key Type:</b> {$type} Key</p>";
    echo "<p><b>Duration:</b> {$months} Months</p>";
    echo "<p><b>Expiry Date:</b> " . date('d M, Y', strtotime($new_expiry)) . "</p>";
    echo "<div style='background:#f0f9ff; padding:18px; border:1px solid #bae6fd; border-radius:8px; font-size:1.35em; font-family:monospace; font-weight:bold; letter-spacing:1px; color:#0369a1;'>{$key}</div>";
    echo "<p style='color:#666; margin-top:15px; font-size:0.9em;'>Send this key to your client. They paste it into <b>expired.php</b> to unlock and activate their software.</p>";
    echo "</div>";
}
