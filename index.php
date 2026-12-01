<?php 
require_once 'php_action/db_connect.php';
require_once 'includes/functions.php';
require_once 'includes/license_check.php';

if(isset($_SESSION['userId'])) {
  header('location: dashboard.php');  
  exit();
}

$msg = "";
$sts = "";

if($_POST) {    
  $username = $_POST['username'];
  $password = $_POST['pass'];

  if(empty($username) || empty($password)) {
    if($username == "") {
      $msg = "Username is required";
      $sts="danger";
    } 

    if($password == "") {
      $msg = "Password is required";
      $sts="danger";
    }
  } else {
    $sql = "SELECT * FROM users WHERE username = '$username'";
    $result = $connect->query($sql);

    if($result->num_rows == 1) {
      $password = md5($password);
      // exists
      $mainSql = "SELECT * FROM users WHERE username = '$username' AND password = '$password'";
      $mainResult = $connect->query($mainSql);

      if($mainResult->num_rows == 1) {
        $value = $mainResult->fetch_assoc();
        $user_id = $value['user_id'];
        $_SESSION['user_id']= $value['user_id'];
        setcookie("user_id",$user_id,time()+(86400),"/");

        // set session
        $_SESSION['userId'] = $user_id;
        header('location: dashboard.php');
        exit();
      } else {
        $msg = "Incorrect username/password combination";
        $sts="danger";
      } // /else
    } else {    
      $msg = "Username doesnot exists";   
      $sts="danger"; 
    } // /else
  } // /else not empty username // password
  
} // /if $_POST
?>
<!DOCTYPE html>
<html lang="en">
<?php include_once 'includes/head.php'; ?>
  <body class="light ">
    <div class="container vh-100">
      <div class="row align-items-center h-100">
        <div  class="col-lg-4 col-md-5 col-10 mx-auto text-center bg-white  shadow  rounded">
          
        <form action="" method="POST">
          <a class="navbar-brand mx-auto mt-2 flex-fill text-center" href="index.php">
            <?php
            $comp_logo = !empty($get_company['logo']) ? $get_company['logo'] : '';
            $comp_logo_dark = '';
            if ($comp_logo) {
                $ext = pathinfo($comp_logo, PATHINFO_EXTENSION);
                $base = pathinfo($comp_logo, PATHINFO_FILENAME);
                $cand = $base . '_dark.' . $ext;
                if (file_exists('img/logo/' . $cand)) {
                    $comp_logo_dark = $cand;
                }
            }
            ?>
            <img src="img/logo/<?=$comp_logo?>" class="logo-light" style="width: 200px;">
            <?php if ($comp_logo_dark): ?>
              <img src="img/logo/<?=$comp_logo_dark?>" class="logo-dark" style="width: 200px;">
            <?php endif; ?>
          </a>
          <h1 class="h4 mb-3"><?=$get_company['name']?></h1>
          <h1 class="h6 mb-3">Sign in</h1>
          <?=@getMessage($msg,$sts)?>
          <div class="form-group">
            <label for="inputEmail" class="sr-only">Email address</label>
            <input type="text" id="inputEmail" class="form-control form-control-lg" placeholder="Email address" required="" name="username" autofocus="">
          </div>
          <div class="form-group">
            <label for="inputPassword" class="sr-only">Password</label>
            <div class="input-group input-group-lg">
              <input type="password" name="pass" id="inputPassword" class="form-control form-control-lg" placeholder="Password" required="">
              <div class="input-group-append">
                <span class="input-group-text toggle-password" role="button" tabindex="-1" title="Show/Hide Password">
                  <i class="fe fe-eye"></i>
                </span>
              </div>
            </div>
          </div>
          <div class="checkbox mb-3">
            <label>
              <input type="checkbox" value="remember-me"> Stay logged in </label>
          </div>
          <button class="btn btn-lg btn-admin btn-block" type="submit">Signin</button>
          <p class="mt-5 mb-3 text-muted">TheWebConcept.Com©<?=date('Y')?></p>
        </form>
        </div>
      </div>
    </div>
    <?php include_once 'includes/foot.php'; ?>
    <style>
    .toggle-password {
      cursor: pointer;
      user-select: none;
    }
    .toggle-password:hover {
      color: #930027;
    }
    /* Prevent double eye icon in Edge/IE */
    input[type="password"]::-ms-reveal,
    input[type="password"]::-ms-clear {
      display: none;
    }
    </style>
    <script>
    $(document).ready(function() {
      $(document).off('click', '.toggle-password').on('click', '.toggle-password', function(e) {
        e.preventDefault();
        var $group = $(this).closest('.input-group');
        var $input = $group.find('input');
        if ($input.length) {
          var isPassword = $input.attr('type') === 'password';
          $input.attr('type', isPassword ? 'text' : 'password');
          
          var $icon = $(this).find('i, span');
          if ($icon.hasClass('fe-eye')) {
            $icon.removeClass('fe-eye').addClass('fe-eye-off');
          } else if ($icon.hasClass('fe-eye-off')) {
            $icon.removeClass('fe-eye-off').addClass('fe-eye');
          }
          
          if ($icon.hasClass('fa-eye')) {
            $icon.removeClass('fa-eye').addClass('fa-eye-slash');
          } else if ($icon.hasClass('fa-eye-slash')) {
            $icon.removeClass('fa-eye-slash').addClass('fa-eye');
          }
          
          $input.focus();
        }
      });
    });
    </script>
  </body>
</html>
