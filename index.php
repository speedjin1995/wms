<?php
require_once 'php/db_connect.php';
require_once 'php/lookup.php';
require_once 'php/permissions.php';

session_start();

if(!isset($_SESSION['userID'])){
  echo '<script type="text/javascript">';
  echo 'window.location.href = "login.html";</script>';
}
else{
  $company = $_SESSION['customer'];
  $user = $_SESSION['userID'];
  $module = $_SESSION['module'] ?? '';
  $packages = $_SESSION['packages'] ?? [];
  $products = $_SESSION['products'] ?? [];
  $enableDailySales = $_SESSION['enableDailySales'];

  // Feature Flagging
  $_SESSION['featureFlags'] = searchCompanyFeatureById($company, $db) ?? [];
  $allowPrice = $_SESSION['featureFlags']['include_price'] ?? 'N';
  $allowDeliveryOrder = $_SESSION['featureFlags']['include_delivery_order'] ?? 'N';
  $allowProcessing = $_SESSION['featureFlags']['include_processing'] ?? 'N';
  $allowApiIntegration = $_SESSION['featureFlags']['include_api_integration'] ?? 'N';

  // User Details
  $stmt = $db->prepare("SELECT * from users where id = ?");
	$stmt->bind_param('s', $user);
	$stmt->execute();
	$result = $stmt->get_result();
  $role = 'NORMAL';
  $name = '';
  $username = '';
  $userAllowAdd = 'N';
	$userAllowEdit = 'N';
  $userAllowDelete = 'N';
  $userAllowPrice = 'N';
  $userLocationId = null;
  $userModuleAccess = [];
	
	if(($row = $result->fetch_assoc()) !== null){
    $role = $row['role_code'];
    $name = $row['name'];
    $username = $row['username'];
    // Flags now come from the role's permissions (users.allow_* are no longer read)
    $_SESSION['role'] = $role;
    loadPermissions($db, $role);
    $userAllowAdd = can('record.add') ? 'Y' : 'N';
    $userAllowEdit = can('record.edit') ? 'Y' : 'N';
    $userAllowDelete = can('record.delete') ? 'Y' : 'N';
    $userAllowPrice = can('price.view') ? 'Y' : 'N';
    $userLocationId = $row['location'];
    $userModuleAccess = json_decode($row['module_access'], true);

    // Store user permissions in session
    $_SESSION['userAllowAdd'] = $userAllowAdd;
    $_SESSION['userAllowEdit'] = $userAllowEdit;
    $_SESSION['userAllowDelete'] = $userAllowDelete;
    $_SESSION['userAllowPrice'] = $userAllowPrice;
    $_SESSION['userLocationId'] = $userLocationId;
    $_SESSION['userModuleAccess'] = $userModuleAccess;
    $_SESSION['role'] = $role;
  }

  // Language
  $language = $_SESSION['language'];

  // Load message resource
  if (in_array('P', $packages, true)) {
    $message_resource = $db->query("SELECT * FROM message_resource WHERE company = '$company'");
  }else{
    $message_resource = $db->query("SELECT * FROM message_resource WHERE company = 0");
  }
  
  $languageArray = Array();

  while($row=mysqli_fetch_assoc($message_resource)){
    $languageArray[$row['message_key_code']] = array("en"=>$row['en'],"zh"=>$row['zh'],"my"=>$row['my'],"ne"=>$row['ne'], "ja"=>$row['ja']);
  }

  $_SESSION['languageArray'] = $languageArray;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta http-equiv="x-ua-compatible" content="ie=edge">

  <title>WMS</title>

  <link rel="icon" href="assets/wms-logo-white-site-icon.png" type="image">
  <!-- Font Awesome Icons -->
  <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
  <!-- IonIcons -->
  <link rel="stylesheet" href="http://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
  <!-- Theme style -->
  <link rel="stylesheet" href="dist/css/adminlte.min.css">
  <!-- Google Font: Source Sans Pro -->
  <link href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700" rel="stylesheet">
  <!-- daterange picker -->
  <link rel="stylesheet" href="plugins/daterangepicker/daterangepicker.css">
  <link rel="stylesheet" href="plugins/tempusdominus-bootstrap-4/css/tempusdominus-bootstrap-4.min.css">
  <!-- iCheck for checkboxes and radio inputs -->
  
  <link rel="stylesheet" href="plugins/icheck-bootstrap/icheck-bootstrap.min.css">
  <!-- Bootstrap Color Picker -->
  <link rel="stylesheet" href="plugins/bootstrap-colorpicker/css/bootstrap-colorpicker.min.css">
  <!-- Select2 -->
  <link rel="stylesheet" href="plugins/select2/css/select2.min.css">
  <link rel="stylesheet" href="plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
  <!-- Bootstrap4 Duallistbox -->
  <link rel="stylesheet" href="plugins/bootstrap4-duallistbox/bootstrap-duallistbox.min.css">
  <!-- Toastr -->
  <link rel="stylesheet" href="plugins/toastr/toastr.min.css">
  <link rel="stylesheet" href="dist/css/adminlte.min.css?v=3.2.0">
  
  <!-- Custom CSS -->
  <link rel="stylesheet" href="assets/css/modal-global.css?ver=<?=$_SESSION['ver'] ?? '1.0.0'?>">
  <link rel="stylesheet" href="assets/css/page-global.css?ver=<?=$_SESSION['ver'] ?? '1.0.0'?>">

  <style>
    body {
      background: #eee;
      font-family: Assistant, sans-serif
    }
  
    .cell-1 {
      border-collapse: separate;
      border-spacing: 0 4em;
      background: #ffffff;
      border-bottom: 5px solid transparent;
      background-clip: padding-box;
      cursor: pointer
    }
  
    /* .table-striped > tbody > tr{
      background-color: #007bff; 
      color:white;
    }

    .table-striped > tbody > tr:nth-of-type(odd){
      background-color: #14a2b8; 
      color:white;
    } */

    thead {
      background-color: #007bff; 
      color:white;
    }
  
    .table-elipse {
      cursor: pointer
    }
  
    .expand-body {
      -webkit-transition: all 0.3s ease-in-out;
      -moz-transition: all 0.3s ease-in-out;
      -o-transition: all 0.3s 0.1s ease-in-out;
      transition: all 0.3s ease-in-out
    }
  
    .row-child {
      background-color: #000;
    }

    /*.hidden {
      display: none !important;
    }*/

    div.loading{
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(16, 16, 16, 0.5);
      z-index: 99999;
      pointer-events: all;
    }

    @-webkit-keyframes uil-ring-anim {
      0% {
        -ms-transform: rotate(0deg);
        -moz-transform: rotate(0deg);
        -webkit-transform: rotate(0deg);
        -o-transform: rotate(0deg);
        transform: rotate(0deg);
      }
      100% {
        -ms-transform: rotate(360deg);
        -moz-transform: rotate(360deg);
        -webkit-transform: rotate(360deg);
        -o-transform: rotate(360deg);
        transform: rotate(360deg);
      }
    }

    @-webkit-keyframes uil-ring-anim {
      0% {
        -ms-transform: rotate(0deg);
        -moz-transform: rotate(0deg);
        -webkit-transform: rotate(0deg);
        -o-transform: rotate(0deg);
        transform: rotate(0deg);
      }
      100% {
        -ms-transform: rotate(360deg);
        -moz-transform: rotate(360deg);
        -webkit-transform: rotate(360deg);
        -o-transform: rotate(360deg);
        transform: rotate(360deg);
      }
    }

    @-moz-keyframes uil-ring-anim {
      0% {
        -ms-transform: rotate(0deg);
        -moz-transform: rotate(0deg);
        -webkit-transform: rotate(0deg);
        -o-transform: rotate(0deg);
        transform: rotate(0deg);
      }
      100% {
        -ms-transform: rotate(360deg);
        -moz-transform: rotate(360deg);
        -webkit-transform: rotate(360deg);
        -o-transform: rotate(360deg);
        transform: rotate(360deg);
      }
    }

    @-ms-keyframes uil-ring-anim {
      0% {
        -ms-transform: rotate(0deg);
        -moz-transform: rotate(0deg);
        -webkit-transform: rotate(0deg);
        -o-transform: rotate(0deg);
        transform: rotate(0deg);
      }
      100% {
        -ms-transform: rotate(360deg);
        -moz-transform: rotate(360deg);
        -webkit-transform: rotate(360deg);
        -o-transform: rotate(360deg);
        transform: rotate(360deg);
      }
    }

    @-moz-keyframes uil-ring-anim {
      0% {
        -ms-transform: rotate(0deg);
        -moz-transform: rotate(0deg);
        -webkit-transform: rotate(0deg);
        -o-transform: rotate(0deg);
        transform: rotate(0deg);
      }
      100% {
        -ms-transform: rotate(360deg);
        -moz-transform: rotate(360deg);
        -webkit-transform: rotate(360deg);
        -o-transform: rotate(360deg);
        transform: rotate(360deg);
      }
    }

    @-webkit-keyframes uil-ring-anim {
      0% {
        -ms-transform: rotate(0deg);
        -moz-transform: rotate(0deg);
        -webkit-transform: rotate(0deg);
        -o-transform: rotate(0deg);
        transform: rotate(0deg);
      }
      100% {
        -ms-transform: rotate(360deg);
        -moz-transform: rotate(360deg);
        -webkit-transform: rotate(360deg);
        -o-transform: rotate(360deg);
        transform: rotate(360deg);
      }
    }

    @-o-keyframes uil-ring-anim {
      0% {
        -ms-transform: rotate(0deg);
        -moz-transform: rotate(0deg);
        -webkit-transform: rotate(0deg);
        -o-transform: rotate(0deg);
        transform: rotate(0deg);
      }
      100% {
        -ms-transform: rotate(360deg);
        -moz-transform: rotate(360deg);
        -webkit-transform: rotate(360deg);
        -o-transform: rotate(360deg);
        transform: rotate(360deg);
      }
    }

    @keyframes uil-ring-anim {
      0% {
        -ms-transform: rotate(0deg);
        -moz-transform: rotate(0deg);
        -webkit-transform: rotate(0deg);
        -o-transform: rotate(0deg);
        transform: rotate(0deg);
      }
      100% {
        -ms-transform: rotate(360deg);
        -moz-transform: rotate(360deg);
        -webkit-transform: rotate(360deg);
        -o-transform: rotate(360deg);
        transform: rotate(360deg);
      }
    }

    .uil-ring-css {
      margin: auto;
      position: absolute;
      top: 0;
      left: 0;
      bottom: 0;
      right: 0;
      width: 200px;
      height: 200px;
    }

    .uil-ring-css > div {
      position: absolute;
      display: block;
      width: 160px;
      height: 160px;
      top: 20px;
      left: 20px;
      border-radius: 80px;
      box-shadow: 0 6px 0 0 #ffffff;
      -ms-animation: uil-ring-anim 1s linear infinite;
      -moz-animation: uil-ring-anim 1s linear infinite;
      -webkit-animation: uil-ring-anim 1s linear infinite;
      -o-animation: uil-ring-anim 1s linear infinite;
      animation: uil-ring-anim 1s linear infinite;
    }

    /*.nav-item.has-treeview.menu-is-opening.menu-open {
      background-color: #00501a; /* Replace "your-color" with the desired background color 
    }*/

  </style>
</head>
<!--
BODY TAG OPTIONS:
=================
Apply one or more of the following classes to to the body tag
to get the desired effect
|---------------------------------------------------------|
|LAYOUT OPTIONS | sidebar-collapse                        |
|               | sidebar-mini                            |
|---------------------------------------------------------|
-->
<body class="hold-transition sidebar-mini">
<div class="loading" id="spinnerLoading">
  <div class='uil-ring-css' style='transform:scale(0.79);'>
    <div></div>
  </div>
</div>

<div class="wrapper">
  <!-- Navbar -->
  <nav class="main-header navbar navbar-expand navbar-modern">
    <!-- Left navbar links -->
    <ul class="navbar-nav">
      <li class="nav-item">
        <a class="nav-link pushmenu-btn" data-widget="pushmenu" href="#" role="button">
          <i class="fas fa-bars"></i>
        </a>
      </li>
    </ul>
    
    <!-- Right navbar links -->
    <ul class="navbar-nav ml-auto">
      <li class="nav-item dropdown">
        <a class="nav-link user-dropdown-toggle" data-toggle="dropdown" href="#" role="button">
          <div class="user-avatar">
            <?=strtoupper(substr($name, 0, 1))?>
          </div>
          <div class="user-info d-none d-md-block">
            <span class="user-info-name"><?=$name?></span>
            <span class="user-info-role"><?=$role?></span>
          </div>
          <i class="fas fa-chevron-down ml-2" style="font-size: 0.625rem; color: #94a3b8;"></i>
        </a>
        <div class="dropdown-menu dropdown-menu-right">
          <h6 class="dropdown-header"><?=$languageArray['welcome_code'][$language]?>, <?=$username?>!</h6>
          <a href="#myprofile" data-file="myprofile.php" class="dropdown-item link">
            <i class="fas fa-user-circle"></i>
            <span><?=$languageArray['profile_code'][$language]?></span>
          </a>
          <a href="#changepassword" data-file="changePassword.php" class="dropdown-item link">
            <i class="fas fa-key"></i>
            <span><?=$languageArray['change_password_code'][$language]?></span>
          </a>
          <a class="dropdown-item dropdown-item-logout" href="php/logout.php">
            <i class="fas fa-sign-out-alt"></i>
            <span><?=$languageArray['logout_code'][$language]?></span>
          </a>
        </div>
      </li>
    </ul>
  </nav>

  <!-- Main Sidebar Container -->
  <aside class="main-sidebar elevation-4 sidebar-modern">
    <!-- Brand Logo -->
    <a href="#" class="brand-link logo-switch">
      <img src="assets/wms-logo-white-site-icon.png" alt="WMS Logo" class="brand-image-xl logo-xs">
      <img src="assets/wms-logo-white-2.png" alt="WMS Logo" class="brand-image-xl logo-xl">
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
      <!-- User Panel -->
      <div class="user-panel d-flex">
        <div class="image" style="align-self: center;">
          <img src="assets/user-avatar.png" class="img-circle" alt="User Image">
        </div>
        <div class="info">
          <span class="user-welcome"><?=$languageArray['welcome_code'][$language]?></span>
          <a href="#myprofile" data-file="myprofile.php" id="goToProfile" class="user-name"><?=$name?></a>
        </div>
      </div>

      <!-- Sidebar Menu -->
      <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column" id="sideMenu" data-widget="treeview" role="menu" data-accordion="false">
          <!-- Add icons to the links using the .nav-icon class
            with font-awesome or any other icon font library -->
          <!--li class="nav-item">
            <a href="#dashboard" data-file="dashboard.php" class="nav-link link">
              <i class="nav-icon fas fa-user"></i>
              <p>Dashboard</p>
            </a>
          </li-->
          <li class="nav-item">
            <a href="home.php" class="nav-link link">
              <i class="nav-icon fas fa-home"></i>
              <p><?=$languageArray['home_code'][$language]?></p>
            </a>
          </li>
          <?php if ($module == 'dashboard') { ?>
          <li class="nav-item">
            <a href="#dashboard" data-file="dashboard.php" class="nav-link link">
              <i class="nav-icon fas fa-tachometer-alt"></i>
              <p><?=$languageArray['dashboard_code'][$language]?></p>
            </a>
          </li>
          <?php } ?>
          <?php if ($module != 'dashboard' && $module == 'pricing') { ?>
          <li class="nav-item has-treeview menu-open">
            <a href="#" class="nav-link">
              <i class="nav-icon fas fa-tachometer-alt"></i>
              <p><?=$languageArray['pricing_code'][$language]?><i class="fas fa-angle-left right"></i></p>
            </a>
            <ul class="nav nav-treeview" style="display: block;">
              <li class="nav-item">
                <a href="#pricingSales" data-file="pricingSales.php" class="nav-link link">
                  <i class="nav-icon fas fa-cubes"></i>
                  <p><?=$languageArray['sales_code'][$language]?></p>
                </a>
              </li>
              <li class="nav-item">
                <a href="#reportsPricingSales" data-file="reportsPricingSales.php" class="nav-link link">
                  <i class="nav-icon fas fa-chart-bar"></i>
                  <p><?=$languageArray['sales_report_code'][$language]?></p>
                </a>
              </li>
              <li class="nav-item">
                <a href="#pricingPurchase" data-file="pricingPurchase.php" class="nav-link link">
                  <i class="nav-icon fas fa-truck"></i>
                  <p><?=$languageArray['purchase_code'][$language]?></p>
                </a>
              </li>
              <li class="nav-item">
                <a href="#pricingInventory" data-file="pricingInventory.php" class="nav-link link">
                  <i class="nav-icon fas fa-warehouse"></i>
                  <p><?=$languageArray['inventory_code'][$language]?></p>
                </a>
              </li>
              <li class="nav-item">
                <a href="#repacking" data-file="modules/repacking/repacking.php" class="nav-link link">
                  <i class="nav-icon fas fa-dolly"></i>
                  <p><?=$languageArray['repacking_code'][$language]?></p>
                </a>
              </li>
            </ul>
          </li>
          <?php } ?>
          <?php if ($module != 'dashboard' && $module == 'processing') { ?>
          <li class="nav-item has-treeview menu-open">
            <a href="#" class="nav-link">
              <i class="nav-icon fas fa-cog"></i>
              <p><?=$languageArray['processing_code'][$language]?><i class="fas fa-angle-left right"></i></p>
            </a>
            <ul class="nav nav-treeview" style="display: block;">
              <li class="nav-item">
                <a href="#wholesales" data-file="modules/wholesales/wholesales.php" class="nav-link link">
                  <i class="nav-icon fas fa-cubes"></i>
                  <p><?=$languageArray['wholesales_code'][$language]?></p>
                </a>
              </li>
              <?php if ($allowPrice == 'Y' && $userAllowPrice == 'Y') { ?>
                <li class="nav-item">
                  <a href="#bulkPriceUpdate" data-file="modules/wholesales/bulkPriceUpdate.php" class="nav-link link">
                    <i class="nav-icon fas fa-tags"></i>
                    <p><?=$languageArray['bulk_price_update_code'][$language] ?? 'Bulk Price Update'?></p>
                  </a>
                </li>
              <?php } ?>
              <li class="nav-item">
                <a href="#grading" data-file="grading.php" class="nav-link link">
                  <i class="nav-icon fas fa-clipboard-check"></i>
                  <p><?=$languageArray['grading_code'][$language]?></p>
                </a>
              </li>
              <li class="nav-item">
                <a href="#packagingBatches" data-file="packagingBatches.php" class="nav-link link">
                  <i class="nav-icon fas fa-box-open"></i>
                  <p><?=$languageArray['batch_packaging_code'][$language]?></p>
                </a>
              </li>
              <li class="nav-item">
                <a href="#repacking" data-file="modules/repacking/repacking.php" class="nav-link link">
                  <i class="nav-icon fas fa-dolly"></i>
                  <p><?=$languageArray['repacking_code'][$language]?></p>
                </a>
              </li>
            </ul>
          </li>
          <?php } ?>
          <?php if ($module != 'dashboard' && $module != 'pricing' && $module != 'processing' && $module != 'accounting' && $module != 'stocks') { ?>
          <li class="nav-item has-treeview menu-open">
            <a href="#" class="nav-link">
              <i class="nav-icon fas fa-weight"></i>
              <p><?=$languageArray['weighing_code'][$language]?><i class="fas fa-angle-left right"></i></p>
            </a>
            <ul class="nav nav-treeview" style="display: block;">
              <!-- <li class="nav-item">
                <a href="#weighing" data-file="weightPage.php" class="nav-link link">
                  <i class="nav-icon fas fa-balance-scale"></i>
                  <p>Weight Weighing</p>
                </a>
              </li> -->
              <?php if ($module == 'wholesale') { ?>
                <?php if ($allowDeliveryOrder == 'Y') { ?>
                <li class="nav-item">
                  <a href="#deliveryOrder" data-file="modules/deliveryOrder/deliveryOrder.php" class="nav-link link">
                    <i class="nav-icon fas fa-truck-loading"></i>
                    <p><?=$languageArray['delivery_order_code'][$language] ?? 'Delivery Order'?></p>
                  </a>
                </li>
                <?php } ?>
                <li class="nav-item">
                  <a href="#wholesales" data-file="modules/wholesales/wholesales.php" class="nav-link link">
                    <i class="nav-icon fas fa-cubes"></i>
                    <p><?=$languageArray['wholesales_code'][$language]?></p>
                  </a>
                </li>
                <?php if ($allowPrice == 'Y' && $userAllowPrice == 'Y') { ?>
                <li class="nav-item">
                  <a href="#bulkPriceUpdate" data-file="modules/wholesales/bulkPriceUpdate.php" class="nav-link link">
                    <i class="nav-icon fas fa-tags"></i>
                    <p><?=$languageArray['bulk_price_update_code'][$language] ?? 'Bulk Price Update'?></p>
                  </a>
                </li>
                <?php } ?>
              <?php } ?>
              <?php if ($module == 'weighing') { ?>
              <li class="nav-item">
                <a href="#weighbridges" data-file="modules/wb/weighbridges.php" class="nav-link link">
                  <i class="nav-icon fas fa-cubes"></i>
                  <p><?=$languageArray['weighbridge_code'][$language]?></p>
                </a>
              </li>
              <?php } ?>
              <?php if ($module == 'industrial') { ?>
              <li class="nav-item">
                <a href="#industrial" data-file="modules/industrial/industrial.php" class="nav-link link">
                  <i class="nav-icon fas fa-cubes"></i>
                  <p><?=$languageArray['pulp_and_paste_code'][$language]?></p>
                </a>
              </li>
              <?php } ?>
              <?php if ($module == 'packing') { ?>
              <li class="nav-item">
                <a href="#packing" data-file="packing.php" class="nav-link link">
                  <i class="nav-icon fas fa-cubes"></i>
                  <p><?=$languageArray['packing_code'][$language]?></p>
                </a>
              </li>
              <?php } ?>
              <?php if ($module == 'pricing') { ?>
              <li class="nav-item">
                <a href="#pricing" data-file="pricing.php" class="nav-link link">
                  <i class="nav-icon fas fa-cubes"></i>
                  <p><?=$languageArray['pricing_code'][$language]?></p>
                </a>
              </li>
              <?php } ?>
              <!-- <li class="nav-item">
                <a href="#counting" data-file="countPage.php" class="nav-link link">
                  <i class="nav-icon fas fa-cubes"></i>
                  <p>Weighing Records</p>
                </a>
              </li> -->
              <!-- <li class="nav-item">
                <a href="#batching" data-file="batchPage.php" class="nav-link link">
                  <i class="nav-icon fas fa-file-alt"></i>
                  <p>Batch Weighing</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="#pricing" data-file="pricePage.php" class="nav-link link">
                  <i class="nav-icon fas fa-dollar-sign"></i>
                  <p>Price Weighing</p>
                </a>
              </li> -->
            </ul>
          </li>
          <?php } ?>
          <?php if ($module != 'dashboard' && $module == 'wholesale') { ?>
          <li class="nav-item has-treeview menu-open">
            <a href="#" class="nav-link">
              <i class="nav-icon fas fa-th"></i>
              <p><?=$languageArray['reports_code'][$language]?><i class="fas fa-angle-left right"></i></p>
            </a>
            <ul class="nav nav-treeview" style="display: block;">
              <?php if ($allowDeliveryOrder == 'Y') { ?>
              <li class="nav-item">
                <a href="#doReport" data-file="modules/deliveryOrder/doReport.php" class="nav-link link">
                  <i class="nav-icon fas fa-file-alt"></i>
                  <p><?=$languageArray['do_receiving_report_code'][$language] ?? 'Daily Receiving Report'?></p>
                </a>
              </li>
              <?php } ?>
              <li class="nav-item">
                <a href="#reports" data-file="modules/wholesales/reports.php" class="nav-link link">
                  <i class="nav-icon fas fa-chart-bar"></i>
                  <p><?=$languageArray['weighing_code'][$language]?></p>
                </a>
              </li>
              <?php if (in_array('stocks', $products)) { ?>
              <li class="nav-item">
                <a href="#stockBalanceReport" data-file="modules/wholesales/stockBalanceReport.php" class="nav-link link">
                  <i class="nav-icon fas fa-balance-scale"></i>
                  <p><?=$languageArray['stock_balance_code'][$language]?></p>
                </a>
              </li>
              <?php } ?>
            </ul>
          </li>
          <?php } ?>
          <?php if ($module != 'dashboard' && $module == 'weighing') { ?>
          <li class="nav-item">
            <a href="#reportsWb" data-file="modules/wb/reports.php" class="nav-link link">
              <i class="nav-icon fas fa-th"></i>
              <p><?=$languageArray['reports_code'][$language]?></p>
            </a>
          </li>
          <?php } ?>
          <?php if ($module != 'dashboard' && $module == 'industrial') { ?>
          <li class="nav-item">
            <a href="#reportsIndustry" data-file="modules/industrial/reports.php" class="nav-link link">
              <i class="nav-icon fas fa-th"></i>
              <p><?=$languageArray['reports_code'][$language]?></p>
            </a>
          </li>
          <?php } ?>
          <?php if ($module != 'dashboard' && $module == 'packing') { ?>
          <li class="nav-item">
            <a href="#reportsPacking" data-file="reportsPacking.php" class="nav-link link">
              <i class="nav-icon fas fa-cubes"></i>
              <p><?=$languageArray['reports_code'][$language]?></p>
            </a>
          </li>
          <?php } ?>
          <?php if ($module != 'dashboard' && $module == 'stocks') { ?>
          <li class="nav-item has-treeview menu-open">
            <a href="#" class="nav-link">
              <i class="nav-icon fas fa-chart-bar"></i>
              <p><?=$languageArray['stock_management'][$language]?><i class="fas fa-angle-left right"></i></p>
            </a>
            <ul class="nav nav-treeview" style="display: none;">
              <li class="nav-item">
                <a href="#stockDashboard" data-file="stockDashboard.php" class="nav-link link">
                  <i class="nav-icon fas fa-tachometer-alt"></i>
                  <p><?=$languageArray['dashboard_code'][$language]?></p>
                </a>
              </li>
              <li class="nav-item">
                <a href="#stockAdjustment" data-file="modules/wholesales/stockAdjustment.php" class="nav-link link">
                  <i class="nav-icon fas fa-sliders-h"></i>
                  <p><?=$languageArray['stock_adjustment_code'][$language]?></p>
                </a>
              </li>
              <li class="nav-item">
                <a href="#stockTransfer" data-file="stockTransfer.php" class="nav-link link">
                  <i class="nav-icon fas fa-exchange-alt"></i>
                  <p><?=$languageArray['stock_transfer_code'][$language]?></p>
                </a>
              </li>
              <li class="nav-item">
                <a href="#loadingOrders" data-file="loadingOrders.php" class="nav-link link">
                  <i class="nav-icon fas fa-truck-loading"></i>
                  <p><?=$languageArray['loading_orders_code'][$language]?></p>
                </a>
              </li>
            </ul>
          </li>
          <?php } ?>
          <?php if ($module != 'dashboard' && $module == 'accounting') { ?>
          <li class="nav-item has-treeview menu-open">
            <a href="#" class="nav-link">
              <i class="nav-icon fas fa-calculator"></i>
              <p><?=$languageArray['accounting_code'][$language]?><i class="fas fa-angle-left right"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item">
                <a href="#paymentVoucher" data-file="paymentVoucher.php" class="nav-link link">
                  <i class="nav-icon fas fa-file-invoice-dollar"></i>
                  <p><?=$languageArray['payment_voucher_code'][$language]?></p>
                </a>
              </li>
            </ul>
          </li>
          <?php } ?>
          <?php 
              if($module != 'dashboard' && can('masterdata.manage')){
                echo '<li class="nav-item has-treeview">
                <a href="#" class="nav-link">
                  <i class="nav-icon fas fa-database"></i>
                  <p>'.$languageArray['master_data_code'][$language].'<i class="fas fa-angle-left right"></i></p>
                </a>
                <ul class="nav nav-treeview" style="display: none;">
                  <li class="nav-item">
                    <a href="#translations" data-file="translations.php" class="nav-link link">
                      <i class="nav-icon fas fa-language"></i>
                      <p>'.$languageArray['translations_code'][$language].'</p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="#states" data-file="states.php" class="nav-link link">
                      <i class="nav-icon fas fa-map-marker-alt"></i>
                      <p>'.$languageArray['states_code'][$language].'</p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="#currencies" data-file="currencies.php" class="nav-link link">
                      <i class="nav-icon fas fa-dollar-sign"></i>
                      <p>'.$languageArray['currency_code'][$language].'</p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="#units" data-file="units.php" class="nav-link link">
                      <i class="nav-icon fas fa-balance-scale"></i>
                      <p>'.$languageArray['units_code'][$language].'</p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="#categories" data-file="categories.php" class="nav-link link">
                      <i class="nav-icon fas fa-tags"></i>
                      <p>'.$languageArray['category_code'][$language].'</p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="#packaging" data-file="packaging.php" class="nav-link link">
                      <i class="nav-icon fas fa-box"></i>
                      <p>'.$languageArray['packaging_code'][$language].'</p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="#customer" data-file="customers.php" class="nav-link link">
                      <i class="nav-icon fas fa-users"></i>
                      <p>'.$languageArray['customer_code'][$language].'</p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="#supplier" data-file="suppliers.php" class="nav-link link">
                      <i class="nav-icon fas fa-file-alt"></i>
                      <p>'.$languageArray['supplier_code'][$language].'</p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="#products" data-file="products.php" class="nav-link link">
                      <i class="nav-icon fas fa-shopping-cart"></i>
                      <p>'.$languageArray['products_code'][$language].'</p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="#drivers" data-file="drivers.php" class="nav-link link">
                      <i class="nav-icon fas fa-id-card"></i>
                      <p>'.$languageArray['drivers_code'][$language].'</p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="#vehicles" data-file="vehicles.php" class="nav-link link">
                      <i class="nav-icon fas fa-truck"></i>
                      <p>'.$languageArray['vehicles_code'][$language].'</p>
                    </a>
                  </li>
                  <!--li class="nav-item">
                    <a href="#transporters" data-file="transporters.php" class="nav-link link">
                      <i class="nav-icon fas fa-shipping-fast"></i>
                      <p>'.$languageArray['transporters_code'][$language].'</p>
                    </a>
                  </li-->
                  <li class="nav-item">
                    <a href="#grades" data-file="grades.php" class="nav-link link">
                      <i class="nav-icon fas fa-star"></i>
                      <p>'.$languageArray['grades_code'][$language].'</p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="#locations" data-file="locations.php" class="nav-link link">
                      <i class="nav-icon fas fa-map-marker-alt"></i>
                      <p>'.$languageArray['locations_code'][$language].'</p>
                    </a>
                  </li>
                  ';
                if ($module == 'processing') {
                  echo '
                  <li class="nav-item">
                    <a href="#shipmentTypes" data-file="shipmentTypes.php" class="nav-link link">
                      <i class="nav-icon fas fa-shipping-fast"></i>
                      <p>'.$languageArray['shipment_types_code'][$language].'</p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="#productionLines" data-file="productionLines.php" class="nav-link link">
                      <i class="nav-icon fas fa-industry"></i>
                      <p>'.$languageArray['production_lines_code'][$language].'</p>
                    </a>
                  </li>';
                }

                if ($allowProcessing == 'Y') {
                  echo '
                  <li class="nav-item">
                    <a href="#processingTypes" data-file="modules/processingTypes/processingTypes.php" class="nav-link link">
                      <i class="nav-icon fas fa-cogs"></i>
                      <p>'.$languageArray['processing_types_code'][$language].'</p>
                    </a>
                  </li>';
                }

                if (in_array('basket', $_SESSION['products'])){
                  echo '
                  <li class="nav-item">
                    <a href="#binType" data-file="binType.php" class="nav-link link">
                      <i class="nav-icon fas fa-dumpster"></i>
                      <p>'.$languageArray['bin_types_code'][$language].'</p>
                    </a>
                  </li>';
                }
                echo '
                </ul>
              </li>';
              }
          ?>
          <li class="nav-item has-treeview">
            <a href="#" class="nav-link">
              <i class="nav-icon fas fa-cogs"></i>
              <p><?=$languageArray['settings_code'][$language]?><i class="fas fa-angle-left right"></i></p>
            </a>
        
            <ul class="nav nav-treeview" style="display: none;">
              <?php 
                if(can('settings.company')){
                  echo '<li class="nav-item">
                          <a href="#company" data-file="company.php" class="nav-link link">
                            <i class="nav-icon fas fa-building"></i>
                            <p>'.$languageArray['company_profile_code'][$language].'</p>
                          </a>
                        </li>';
                }

                if(can('settings.users')){
                  echo '<li class="nav-item">
                          <a href="#users" data-file="users.php" class="nav-link link">
                            <i class="nav-icon fas fa-user"></i>
                            <p>'.$languageArray['staffs_code'][$language].'</p>
                          </a>
                        </li>';
                }

                if(can('settings.roles')){
                  echo '<li class="nav-item">
                          <a href="#roles" data-file="roles.php" class="nav-link link">
                            <i class="nav-icon fas fa-user-shield"></i>
                            <p>'.($languageArray['roles_code'][$language] ?? 'Roles').'</p>
                          </a>
                        </li>';
                }

                if (can('integrations.manage') && $allowApiIntegration == 'Y'){
                    echo '
                        <li class="nav-item">
                          <a href="#apiIntegrations" data-file="apiIntegrations.php" class="nav-link link">
                            <i class="nav-icon fas fa-plug"></i>
                            <p>'.($languageArray['api_integrations_code'][$language] ?? 'API Integrations').'</p>
                          </a>
                        </li>';
                  }

                if (can('settings.company') && $enableDailySales == 'Y'){
                    echo '
                        <li class="nav-item">
                          <a href="#dailySalesSetup" data-file="dailySalesSetup.php" class="nav-link link">
                            <i class="nav-icon fas fa-calendar-check"></i>
                            <p>'.$languageArray['daily_sales_setup_code'][$language].'</p>
                          </a>
                        </li>';
                }
              ?>

              <li class="nav-item">
                <a href="#setup" data-file="setup.php" class="nav-link link">
                  <i class="nav-icon fas fa-tachometer-alt"></i>
                  <p><?=$languageArray['indicator_setup_code'][$language]?></p>
                </a>
              </li>

              <li class="nav-item">
                <a href="#myprofile" data-file="myprofile.php" class="nav-link link">
                  <i class="nav-icon fas fa-id-badge"></i>
                  <p><?=$languageArray['profile_code'][$language]?></p>
                </a>
              </li>
          
              <li class="nav-item">
                <a href="#changepassword" data-file="changePassword.php" class="nav-link link">
                  <i class="nav-icon fas fa-key"></i>
                  <p><?=$languageArray['change_password_code'][$language]?></p>
                </a>
              </li>
            </ul>
          </li>
          <li class="nav-item nav-item-logout">
            <a href="php/logout.php" class="nav-link">
              <i class="nav-icon fas fa-sign-out-alt"></i>
              <p><?=$languageArray['logout_code'][$language]?></p>
            </a>
          </li>
        </ul>
      </nav>
      <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
  </aside>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper" id="mainContents">
    
  </div>
  <!-- /.content-wrapper -->

  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>
  <!-- /.control-sidebar -->

  <!-- Main Footer -->
  <footer class="main-footer footer-modern">
    <strong>Copyright &copy; 2024 <a href="#">SyncWeight</a>.</strong> All rights reserved.
    <div class="float-right d-none d-sm-inline-block">
      <span class="version">Version 1.0.0</span>
    </div>
  </footer>
</div>
<!-- ./wrapper -->
<!-- jQuery -->
<script src="plugins/jquery/jquery.min.js"></script>
<script src="plugins/jquery-validation/jquery.validate.min.js"></script>
<!-- Bootstrap -->
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE -->
<script src="dist/js/adminlte.js"></script>
<!-- OPTIONAL SCRIPTS -->
<script src="plugins/select2/js/select2.full.min.js"></script>
<script src="plugins/bootstrap4-duallistbox/jquery.bootstrap-duallistbox.min.js"></script>
<script src="plugins/moment/moment.min.js"></script>
<script src="plugins/inputmask/jquery.inputmask.min.js"></script>
<script src="plugins/datatables/jquery.dataTables.min.js"></script>
<script src="plugins/datatables-bs4/js/dataTables.bootstrap4.min.js"></script>
<script src="plugins/datatables-responsive/js/dataTables.responsive.min.js"></script>
<script src="plugins/datatables-responsive/js/responsive.bootstrap4.min.js"></script>
<script src="plugins/toastr/toastr.min.js"></script>
<script src="plugins/daterangepicker/daterangepicker.js"></script>
<script src="plugins/tempusdominus-bootstrap-4/js/tempusdominus-bootstrap-4.min.js"></script>
<script src="plugins/bootstrap-switch/js/bootstrap-switch.min.js"></script>
<script src="plugins/bootstrap-colorpicker/js/bootstrap-colorpicker.min.js"></script>
<script src="plugins/chart.js/Chart.min.js"></script>
<script src="plugins/daterangepicker/daterangepicker.js"></script>
<script src="plugins/sheets/xlsx.full.min.js"></script>

<script>
// Define the conversion factors
const conversionFactors = {
  kg: { kg: 1, g: 1000, oz: 35.27396, lbs: 2.20462 },
  g: { g: 1, kg: 0.001, oz: 0.03527396, lbs: 0.00220462 },
  oz: { oz: 1, kg: 0.0283495, g: 28.3495, lbs: 0.0625 },
  lbs: { lbs: 1, kg: 0.453592, g: 453.592, oz: 16 },
};

$(function () {
  toastr.options = {
    "closeButton": false,
    "debug": false,
    "newestOnTop": false,
    "progressBar": false,
    "positionClass": "toast-top-right",
    "preventDuplicates": false,
    "onclick": null,
    "showDuration": "300",
    "hideDuration": "1000",
    "timeOut": "5000",
    "extendedTimeOut": "1000",
    "showEasing": "swing",
    "hideEasing": "linear",
    "showMethod": "fadeIn",
    "hideMethod": "fadeOut"
  }
  
  $('#sideMenu').on('click', '.link', function(){
      $('#spinnerLoading').show();
      var files = $(this).attr('data-file');
      $('#sideMenu').find('.active').removeClass('active');
      $(this).addClass('active');
      
      $.get(files, function(data) {
        $('#mainContents').html(data);
        $('#spinnerLoading').hide();
      });
  });

  // Handle dropdown links
  $('.dropdown-menu').on('click', '.link', function(){
      $('#spinnerLoading').show();
      var files = $(this).attr('data-file');
      $('#sideMenu').find('.active').removeClass('active');
      
      $.get(files, function(data) {
        $('#mainContents').html(data);
        $('#spinnerLoading').hide();
      });
  });

  $('#goToProfile').on('click', function(){
      $('#spinnerLoading').show();
      var files = $(this).attr('data-file');
      $('#sideMenu').find('.active').removeClass('active');
      $(this).addClass('active');
      
      $.get(files, function(data) {
          $('#mainContents').html(data);
          $('#spinnerLoading').hide();
      });
  });
  
  if(window.location.hash) {
    $("a[href='" + window.location.hash + "']").click();
  } else {
    <?php if ($module == 'wholesale') { ?>
    $("a[href='#wholesales']").click();
    <?php } else if ($module == 'weighing') { ?>
    $("a[href='#weighbridges']").click();
    <?php } else if ($module == 'industrial') { ?>
    $("a[href='#industrial']").click();
    <?php } else if ($module == 'packing') { ?>
    $("a[href='#packing']").click();
    <?php } else if ($module == 'pricing') { ?>
    $("a[href='#pricingSales']").click();
    <?php } else if ($module == 'processing') { ?>
    $("a[href='#wholesales']").click();
    <?php } else if ($module == 'accounting') { ?>
    $("a[href='#paymentVoucher']").click();
    <?php } else if ($module == 'stocks') { ?>
    $("a[href='#stockDashboard']").click();
    <?php } else if ($module == 'dashboard') { ?>
    $("a[href='#dashboard']").click();
    <?php } else { ?>
    window.location.href = 'home.php';
    <?php } ?>
  }
});

// Function to convert between units
function convertUnits(value, fromUnit, toUnit) {
  var convertedValue = value * (conversionFactors[fromUnit][toUnit] || 1);
  return convertedValue;
}

</script>
</body>
</html>
