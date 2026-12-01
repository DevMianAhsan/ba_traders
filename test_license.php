<?php
/**
 * Developer Testing Tool for Software License States
 * Use this to test the 30-day warning alert or the expired screen, and reset back to 1 year.
 */

require_once __DIR__ . '/includes/license_check.php';

$action = $_GET['action'] ?? '';
$msg = '';

if ($action === 'set_warning') {
    // Set expiry to 15 days from today
    $days = (int)($_GET['days'] ?? 15);
    $new_expiry = date('Y-m-d', strtotime("+{$days} days"));
    $license = load_license_data();
    $license['expiry_date'] = $new_expiry;
    $license['status'] = 'active';
    $license['signature'] = generate_license_signature($license['client_name'], $license['installed_date'], $new_expiry);
    save_license_data($license);
    $msg = "License set to expire in {$days} days ({$new_expiry})! Go to Dashboard to see the warning banner.";
} elseif ($action === 'set_expired') {
    // Set expiry to yesterday
    $new_expiry = date('Y-m-d', strtotime("-1 day"));
    $license = load_license_data();
    $license['expiry_date'] = $new_expiry;
    $license['status'] = 'active';
    $license['signature'] = generate_license_signature($license['client_name'], $license['installed_date'], $new_expiry);
    save_license_data($license);
    $msg = "License set to EXPIRED ({$new_expiry})! Any page you open will redirect to expired.php.";
} elseif ($action === 'set_unactivated') {
    // Set to fresh unactivated state
    $license = load_license_data();
    $license['expiry_date'] = '';
    $license['status'] = 'unactivated';
    $license['signature'] = '';
    save_license_data($license);
    $msg = "License set to UNACTIVATED (Fresh Server Upload state)! Open any page to see the First-Time Activation Screen.";
} elseif ($action === 'reset_1year') {
    // Reset to 1 year
    $new_expiry = date('Y-m-d', strtotime("+1 year"));
    $license = load_license_data();
    $license['expiry_date'] = $new_expiry;
    $license['status'] = 'active';
    $license['signature'] = generate_license_signature($license['client_name'], $license['installed_date'], $new_expiry);
    save_license_data($license);
    $msg = "License successfully reset to 1 Full Year ({$new_expiry})!";
}

$license = load_license_data();
$days_remaining = get_license_days_remaining();
$is_valid = is_license_valid();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>License Simulator / Test Tool</title>
  <link rel="stylesheet" href="css/app-light.css">
  <link rel="stylesheet" href="css/feather.css">
  <style>
    body { background: #f1f5f9; padding: 40px 20px; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
    .test-box { max-width: 620px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.08); }
    .status-badge { font-size: 0.95rem; padding: 6px 14px; border-radius: 20px; font-weight: 600; }
  </style>
</head>
<body>
  <div class="test-box">
    <h3 class="font-weight-bold mb-1"><i class="fe fe-tool text-primary mr-2"></i> License Testing Tool</h3>
    <p class="text-muted small">Easily switch between different license states to test alerts and screen behaviors.</p>
    <hr>

    <?php if (!empty($msg)): ?>
      <div class="alert alert-success alert-dismissible fade show">
        <strong>Done:</strong> <?=$msg?>
      </div>
    <?php endif; ?>

    <!-- Current Status -->
    <div class="bg-light p-3 rounded mb-4 border">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="text-muted">Current Status:</span>
        <?php if ($days_remaining > 30): ?>
          <span class="badge badge-success status-badge"><i class="fe fe-check-circle mr-1"></i> Active (Safe)</span>
        <?php elseif ($days_remaining > 0): ?>
          <span class="badge badge-warning status-badge"><i class="fe fe-alert-triangle mr-1"></i> Warning (Expires soon)</span>
        <?php else: ?>
          <span class="badge badge-danger status-badge"><i class="fe fe-lock mr-1"></i> Expired</span>
        <?php endif; ?>
      </div>
      <div><b>Expiry Date:</b> <?=date('d F, Y', strtotime($license['expiry_date']))?></div>
      <div><b>Days Remaining:</b> <?=$days_remaining?> day(s)</div>
    </div>

    <!-- Testing Buttons -->
    <h6 class="font-weight-bold text-uppercase text-secondary small mb-3">Choose State to Test:</h6>

    <!-- 1. Test Fresh Upload (Unactivated) -->
    <div class="mb-3">
      <a href="test_license.php?action=set_unactivated" class="btn btn-primary btn-block text-left p-3 font-weight-bold">
        <i class="fe fe-shield mr-2"></i> 1. Set to Fresh Upload State (Requires License Key First)
        <span class="d-block small font-weight-normal mt-1 opacity-80">Simulates fresh server upload. Software locks and requires Activation Key before proceeding.</span>
      </a>
    </div>

    <!-- 2. Test 30-Day Warning -->
    <div class="mb-3">
      <a href="test_license.php?action=set_warning&days=15" class="btn btn-warning btn-block text-left p-3 font-weight-bold">
        <i class="fe fe-alert-triangle mr-2"></i> 2. Set Expiry to 15 Days (Test Warning Alert)
        <span class="d-block small font-weight-normal mt-1 opacity-80">Sets expiry date within 30 days to test the dashboard alert banner.</span>
      </a>
    </div>

    <!-- 3. Test Expired Screen -->
    <div class="mb-3">
      <a href="test_license.php?action=set_expired" class="btn btn-danger btn-block text-left p-3 font-weight-bold">
        <i class="fe fe-lock mr-2"></i> 3. Set Expiry to Yesterday (Test Locked Screen)
        <span class="d-block small font-weight-normal mt-1 opacity-80">Locks the software after 1 year has ended.</span>
      </a>
    </div>

    <!-- 4. Reset to 1 Year -->
    <div class="mb-4">
      <a href="test_license.php?action=reset_1year" class="btn btn-success btn-block text-left p-3 font-weight-bold">
        <i class="fe fe-check-circle mr-2"></i> 4. Reset to 1 Full Year (Normal Active State)
        <span class="d-block small font-weight-normal mt-1 opacity-80">Restores the full 365-day license.</span>
      </a>
    </div>

    <div class="d-flex justify-content-between">
      <a href="dashboard.php" class="btn btn-primary"><i class="fe fe-home mr-1"></i> Open Dashboard</a>
      <a href="expired.php" class="btn btn-outline-secondary"><i class="fe fe-eye mr-1"></i> View expired.php</a>
    </div>

  </div>
</body>
</html>
