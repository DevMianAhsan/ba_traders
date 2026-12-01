<?php
if (!ob_get_level()) {
    ob_start();
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set("Asia/Karachi");

require_once 'includes/license_check.php';
$license = load_license_data();
$msg = "";
$msg_type = "";

$is_unactivated = (($license['status'] ?? '') !== 'active' || empty($license['expiry_date']));
$is_active = is_license_valid();

// Handle Key Submission (Activation or Renewal)
if (isset($_POST['apply_license_key'])) {
    $key = trim($_POST['license_key'] ?? '');
    if (!empty($key)) {
        $res = apply_renewal_token($key);
        if ($res['success']) {
            $msg = $res['message'];
            $msg_type = "success";
            $license = load_license_data(); // reload
            $is_active = true;
            $is_unactivated = false;
            echo "<script>
                setTimeout(function(){
                    window.location.href = 'index.php';
                }, 2000);
            </script>";
        } else {
            $msg = $res['message'];
            $msg_type = "danger";
        }
    } else {
        $msg = "Please enter a valid license key.";
        $msg_type = "danger";
    }
}

// Handle Developer Master PIN Unlock
if (isset($_POST['developer_unlock'])) {
    $pin = trim($_POST['dev_pin'] ?? '');
    $period = (int)($_POST['extend_period'] ?? 12);

    if ($pin === ($license['master_pin'] ?? '7573')) {
        $today = date('Y-m-d');
        $base = (!empty($license['expiry_date']) && strtotime($license['expiry_date']) > time()) 
            ? strtotime($license['expiry_date']) 
            : strtotime($today);

        $new_expiry = date('Y-m-d', strtotime("+{$period} months", $base));
        $new_installed = !empty($license['installed_date']) ? $license['installed_date'] : $today;

        $license['installed_date'] = $new_installed;
        $license['expiry_date'] = $new_expiry;
        $license['status'] = 'active';
        $license['signature'] = generate_license_signature($license['client_name'], $new_installed, $new_expiry);

        if (save_license_data($license)) {
            $msg = "Software unlocked and activated successfully until " . date('d M, Y', strtotime($new_expiry)) . "!";
            $msg_type = "success";
            $is_active = true;
            $is_unactivated = false;
            echo "<script>
                setTimeout(function(){
                    window.location.href = 'index.php';
                }, 1500);
            </script>";
        } else {
            $msg = "Failed to update license file. Check folder write permissions.";
            $msg_type = "danger";
        }
    } else {
        $msg = "Incorrect Developer Master PIN.";
        $msg_type = "danger";
    }
}

$expiry_display = !empty($license['expiry_date']) ? date('d F, Y', strtotime($license['expiry_date'])) : 'Not Activated';
$wa_number = preg_replace('/[^0-9]/', '', $license['developer_whatsapp'] ?? '923137573667');
$wa_intent = $is_unactivated 
    ? "Hello TheWebConcept, I have installed TWC Software for '{$license['client_name']}'. Please provide the 1-year product activation key."
    : "Hello TheWebConcept, our software license for '{$license['client_name']}' has expired. We want to renew our annual plan.";
$wa_link = "https://wa.me/{$wa_number}?text=" . urlencode($wa_intent);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title><?=$is_unactivated ? 'Product Activation Required' : 'Software Subscription Expired'?> - <?=$license['software_name']?></title>
  <link rel="stylesheet" href="css/feather.css">
  <link rel="stylesheet" href="css/fontawesome.min.css">
  <link rel="stylesheet" href="css/app-light.css">
  <style>
    body {
      background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      padding: 20px;
    }
    .expired-card {
      background: #ffffff;
      border-radius: 16px;
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
      max-width: 680px;
      width: 100%;
      overflow: hidden;
      border: none;
    }
    .header-unactivated {
      background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
    }
    .header-expired {
      background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
    }
    .expired-header {
      color: #ffffff;
      padding: 35px 25px 30px;
      text-align: center;
      position: relative;
    }
    .expired-header .icon-wrap {
      width: 72px;
      height: 72px;
      background: rgba(255, 255, 255, 0.2);
      border-radius: 50%;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 32px;
      margin-bottom: 12px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    }
    .expired-body {
      padding: 35px 35px 25px;
    }
    .contact-box {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 20px;
      margin: 20px 0;
    }
    .btn-whatsapp {
      background-color: #25D366;
      color: #ffffff !important;
      font-weight: 600;
      border: none;
      transition: all 0.2s ease;
    }
    .btn-whatsapp:hover {
      background-color: #1ebc59;
      transform: translateY(-1px);
    }
    .btn-call {
      background-color: #0284c7;
      color: #ffffff !important;
      font-weight: 600;
      border: none;
    }
    .btn-call:hover {
      background-color: #0369a1;
      transform: translateY(-1px);
    }
  </style>
</head>
<body>

  <div class="expired-card">
    
    <!-- Header -->
    <div class="expired-header <?=($is_unactivated ? 'header-unactivated' : 'header-expired')?>">
      <div class="icon-wrap">
        <i class="fe <?=($is_unactivated ? 'fe-shield' : 'fe-lock')?>"></i>
      </div>
      <h2 class="font-weight-bold mb-1">
        <?=($is_unactivated ? 'Product Activation Required' : 'Software Subscription Expired')?>
      </h2>
      <p class="mb-0 opacity-90 text-white-50">
        <?=($is_unactivated ? 'Enter your 1-Year License Key to start using the system' : 'Annual Subscription & Support Renewal Required')?>
      </p>
    </div>

    <!-- Body -->
    <div class="expired-body">
      
      <?php if (!empty($msg)): ?>
        <div class="alert alert-<?=$msg_type?> alert-dismissible fade show mb-4" role="alert">
          <strong><?=($msg_type === 'success' ? 'Success:' : 'Notice:')?></strong> <?=$msg?>
        </div>
      <?php endif; ?>

      <?php if ($is_active): ?>
        <div class="alert alert-success text-center mb-4">
          <i class="fe fe-check-circle mr-2"></i> Your software license is currently <b>ACTIVE</b> until <b><?=$expiry_display?></b>.
          <br><a href="dashboard.php" class="btn btn-sm btn-success mt-2 font-weight-bold">Go to Dashboard</a>
        </div>
      <?php else: ?>
        <p class="text-secondary text-center lead mb-4" style="font-size: 1.05rem;">
          <?php if ($is_unactivated): ?>
            Welcome to <b><?=htmlspecialchars($license['software_name'])?></b> for <b><?=htmlspecialchars($license['client_name'])?></b>. 
            This copy requires a valid <b>License Key</b> to activate and begin operation.
          <?php else: ?>
            Your annual license for <b><?=htmlspecialchars($license['client_name'])?></b> expired on <b class="text-danger"><?=$expiry_display?></b>. 
            Please contact support to renew your subscription plan.
          <?php endif; ?>
        </p>
      <?php endif; ?>

      <!-- Key Entry Card -->
      <div class="card border-primary bg-light mb-4 shadow-sm">
        <div class="card-body p-4">
          <h6 class="font-weight-bold text-dark mb-2 text-uppercase small">
            <i class="fe fe-key mr-1 text-primary"></i> 
            <?=($is_unactivated ? 'Enter Activation License Key' : 'Enter 1-Year Renewal Key')?>
          </h6>
          <form action="" method="post">
            <div class="input-group mb-2">
              <input type="text" name="license_key" class="form-control text-uppercase font-weight-bold" 
                     placeholder="<?=($is_unactivated ? 'e.g. ACTIVATE-12M-...' : 'e.g. RENEW-12M-...')?>" 
                     required autocomplete="off" style="letter-spacing: 0.5px;">
              <div class="input-group-append">
                <button type="submit" name="apply_license_key" class="btn btn-primary font-weight-bold px-4">
                  <i class="fe fe-check mr-1"></i> <?=($is_unactivated ? 'Activate Software' : 'Renew Plan')?>
                </button>
              </div>
            </div>
            <small class="text-muted">
              <?=($is_unactivated 
                ? 'Enter the 1-year product key provided by the developer to activate this installation.' 
                : 'Enter the renewal key sent after annual payment to unlock immediately.')?>
            </small>
          </form>
        </div>
      </div>

      <!-- Contact Details Box -->
      <div class="contact-box">
        <h6 class="text-uppercase text-muted font-weight-bold mb-3 small" style="letter-spacing: 0.5px;">
          <i class="fe fe-phone-call mr-1"></i> Contact Developer For License Key / Support
        </h6>
        
        <div class="d-flex justify-content-between align-items-center mb-3">
          <div>
            <h5 class="mb-0 font-weight-bold text-dark"><?=htmlspecialchars($license['developer_name'])?></h5>
            <span class="text-muted small">Official Software Developer & Maintenance</span>
          </div>
          <span class="badge <?=($is_unactivated ? 'badge-primary' : 'badge-danger')?> px-3 py-2">
            <?=($is_unactivated ? 'Not Activated' : 'Plan Expired')?>
          </span>
        </div>

        <div class="row pt-2">
          <!-- WhatsApp Button -->
          <div class="col-sm-6 mb-2">
            <a href="<?=$wa_link?>" target="_blank" class="btn btn-whatsapp btn-block py-2">
              <i class="fe fe-message-circle mr-1"></i> Chat on WhatsApp
            </a>
          </div>

          <!-- Phone Call Button -->
          <div class="col-sm-6 mb-2">
            <a href="tel:<?=htmlspecialchars($license['developer_phone'])?>" class="btn btn-call btn-block py-2">
              <i class="fe fe-phone mr-1"></i> Call: <?=htmlspecialchars($license['developer_phone'])?>
            </a>
          </div>
        </div>

        <div class="text-center mt-2 small text-muted">
          <span><i class="fe fe-mail mr-1"></i> Email: <b><?=htmlspecialchars($license['developer_email'] ?? 'support@thewebconcept.com')?></b></span>
        </div>
      </div>

      <!-- Developer Master Unlock Trigger -->
      <div class="text-center mt-3">
        <button type="button" class="btn btn-link btn-sm text-muted" data-toggle="modal" data-target="#devUnlockModal">
          <i class="fe fe-lock mr-1"></i> Developer Master Access
        </button>
      </div>

    </div> <!-- .expired-body -->
  </div> <!-- .expired-card -->

  <!-- Developer Modal -->
  <div class="modal fade" id="devUnlockModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content">
        <form action="" method="post">
          <div class="modal-header bg-dark text-white">
            <h5 class="modal-title font-weight-bold">
              <i class="fe fe-shield mr-2"></i> Developer Master Unlock
            </h5>
            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
          <div class="modal-body">
            <p class="text-muted small">Enter the Developer Master PIN to activate or extend the software license directly without a key.</p>
            
            <div class="form-group">
              <label class="font-weight-bold">Master PIN:</label>
              <input type="password" name="dev_pin" class="form-control" required placeholder="Enter developer master PIN">
            </div>

            <div class="form-group">
              <label class="font-weight-bold">Plan Duration:</label>
              <select name="extend_period" class="form-control">
                <option value="12">1 Year (12 Months) - Standard</option>
                <option value="24">2 Years</option>
                <option value="6">6 Months</option>
                <option value="3">3 Months</option>
                <option value="1">1 Month (Trial / Grace)</option>
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="submit" name="developer_unlock" class="btn btn-dark font-weight-bold">
              <i class="fe fe-unlock mr-1"></i> Unlock & Activate
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="js/jquery.min.js"></script>
  <script src="js/bootstrap.min.js"></script>
</body>
</html>
