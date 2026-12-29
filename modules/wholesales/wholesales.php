<?php
require_once '../../php/db_connect.php';
require_once '../../php/lookup.php';

session_start();

if(!isset($_SESSION['userID'])){
  echo '<script type="text/javascript">';
  echo 'window.location.href = "login.html";</script>';
}
else{
  $user = $_SESSION['userID'];
  $company = $_SESSION['customer'];
  $roundingMethod = searchCompanyRoundingMethod($company, $db);
  $module = $_SESSION['module'];
  $companyProducts = $_SESSION['products'];
  $enableDailySales = $_SESSION['enableDailySales'];
  $dailySalesModules = $_SESSION['dailySalesModules'];
  
  // Get user permissions from session
  $role = $_SESSION['role'] ?? 'NORMAL';
  $userAllowAdd = $_SESSION['userAllowAdd'] ?? 'N';
  $userAllowEdit = $_SESSION['userAllowEdit'] ?? 'N';
  $userAllowDelete = $_SESSION['userAllowDelete'] ?? 'N';
  $userAllowPrice = $_SESSION['userAllowPrice'] ?? 'N';
  $userLocationId = $_SESSION['userLocationId'] ?? null;
  $userModuleAccess = $_SESSION['userModuleAccess'];
  $categoryIds = [];
  if (!empty($userModuleAccess['categories'])) {
    $allowedModules = ['wholesale', 'processing'];
    foreach ($userModuleAccess['categories'] as $module => $moduleCategories) {
      if (in_array($module, $allowedModules)) {
        $categoryIds = array_merge($categoryIds, $moduleCategories);
      }
    }
    $categoryIds = array_unique($categoryIds);
  }

  $allowPhoto = 'N';
  $allowPrice = 'N';
  $allowInvoice = 'N';
  $allowPayment = 'N';
  $allowPcsBasket = 'N';
  $allowBasketTare = 'N';
  $allowProcessing = 'N';
  $secRemarksExists = false;

  $filterStates = [];
  if ($enableDailySales == 'Y' && in_array($module, $dailySalesModules)){
    // Query to get daily setup states
    $stateQuery = "SELECT * FROM daily_sales_setup WHERE module = 'wholesales' AND company = ? AND deleted = 0";
    if ($state_stmt = $db->prepare($stateQuery)) {
        $state_stmt->bind_param('s', $company);
        $state_stmt->execute();
        $state_result = $state_stmt->get_result();
        while ($state_row = $state_result->fetch_assoc()) {
            $decoded = json_decode($state_row['state'], true);
            if (is_array($decoded)) {
                $filterStates = array_merge($filterStates, $decoded);
            }
        }
    }
  }

  if ($role != 'SADMIN'){
    $stateFilter = '';
    if (!empty($filterStates)) {
      $stateJson = json_encode(array_values($filterStates));
      $stateFilter = " AND JSON_OVERLAPS(p.state, '$stateJson')";
    }
    $categoryFilter = !empty($categoryIds) ? " AND c.id IN (" . implode(',', array_map('intval', $categoryIds)) . ")" : "";
    $categories = $db->query("SELECT * FROM categories c WHERE c.deleted = '0' AND c.customer = '$company' AND c.module IN ('wholesale', 'processing')$categoryFilter ORDER BY c.category_name ASC");
    $categories2 = $db->query("SELECT * FROM categories c WHERE c.deleted = '0' AND c.customer = '$company' AND c.module IN ('wholesale', 'processing')$categoryFilter ORDER BY c.category_name ASC");
    $productQuery = "SELECT p.* FROM products p INNER JOIN categories c ON p.category = c.id WHERE p.deleted = '0' AND p.customer = '$company' AND c.module IN ('wholesale', 'processing') AND c.deleted = '0'$stateFilter$categoryFilter ORDER BY p.product_name ASC";    
    $productCheck = $db->query($productQuery);
    if ($productCheck->num_rows == 0) {
      $productQuery = "SELECT * FROM products WHERE deleted = '0' AND customer = '$company' ORDER BY product_name ASC";
    }
    $products = $db->query($productQuery);
    $products2 = $db->query($productQuery);
    $products3 = $db->query($productQuery);
    $products4 = $db->query($productQuery);
    $supplies = $db->query("SELECT * FROM supplies WHERE deleted = '0' AND customer = '$company' ORDER BY supplier_name ASC");
    $supplies2 = $db->query("SELECT * FROM supplies WHERE deleted = '0' AND customer = '$company' ORDER BY supplier_name ASC");
    $supplies3 = $db->query("SELECT * FROM supplies WHERE deleted = '0' AND customer = '$company' ORDER BY supplier_name ASC");
    $customers = $db->query("SELECT * FROM customers WHERE deleted = '0' AND customer = '$company' ORDER BY customer_name ASC");
    $customers2 = $db->query("SELECT * FROM customers WHERE deleted = '0' AND customer = '$company' ORDER BY customer_name ASC");
    $vehicles = $db->query("SELECT * FROM vehicles WHERE deleted = '0' AND customer = '$company' ORDER BY veh_number ASC");
    $vehicles2 = $db->query("SELECT * FROM vehicles WHERE deleted = '0' AND customer = '$company' ORDER BY veh_number ASC");
    $drivers = $db->query("SELECT * FROM drivers WHERE deleted = '0' AND customer = '$company' ORDER BY driver_name ASC");
    $grades = $db->query("SELECT DISTINCT g.*, p.product_name FROM grades g LEFT JOIN product_grades pg ON g.id = pg.grade_id LEFT JOIN products p ON pg.product_id = p.id WHERE g.deleted = '0' AND pg.deleted = '0' AND g.customer = '$company' ORDER BY p.product_name ASC, g.units ASC");
    $grades2 = $db->query("SELECT DISTINCT g.*, p.product_name FROM grades g LEFT JOIN product_grades pg ON g.id = pg.grade_id LEFT JOIN products p ON pg.product_id = p.id WHERE g.deleted = '0' AND pg.deleted = '0' AND g.customer = '$company' ORDER BY p.product_name ASC, g.units ASC");
    $grades3 = $db->query("SELECT DISTINCT g.*, p.product_name FROM grades g LEFT JOIN product_grades pg ON g.id = pg.grade_id LEFT JOIN products p ON pg.product_id = p.id WHERE g.deleted = '0' AND pg.deleted = '0' AND g.customer = '$company' ORDER BY p.product_name ASC, g.units ASC");
    $grades4 = $db->query("SELECT DISTINCT g.*, p.product_name FROM grades g LEFT JOIN product_grades pg ON g.id = pg.grade_id LEFT JOIN products p ON pg.product_id = p.id WHERE g.deleted = '0' AND pg.deleted = '0' AND g.customer = '$company' ORDER BY p.product_name ASC, g.units ASC");
    $users = $db->query("SELECT * FROM users WHERE deleted = '0' AND customer = '$company' ORDER BY name ASC");
    $locations = $db->query("SELECT * FROM locations WHERE deleted = '0' AND customer = '$company' ORDER BY locations ASC");
    $locations2 = $db->query("SELECT * FROM locations WHERE deleted = '0' AND customer = '$company' ORDER BY locations ASC");
    $currency = $db->query("SELECT * FROM currency WHERE deleted = '0' AND customer = '$company' ORDER BY currency ASC");
    $currency2 = $db->query("SELECT * FROM currency WHERE deleted = '0' AND customer = '$company' ORDER BY currency ASC");
    $currency3 = $db->query("SELECT * FROM currency WHERE deleted = '0' AND customer = '$company' ORDER BY currency ASC");
    $currency4 = $db->query("SELECT * FROM currency WHERE deleted = '0' AND customer = '$company' ORDER BY currency ASC");
    $currency5 = $db->query("SELECT * FROM currency WHERE deleted = '0' AND customer = '$company' ORDER BY currency ASC");
    $indicators = $db->query("SELECT * FROM indicators WHERE customer = '$company' ORDER BY nickname ASC");
    $processingTypes = $db->query("SELECT * FROM processing_types WHERE deleted = '0' AND customer = '$company' ORDER BY name ASC");
    $paymentMethods = $db->query("SELECT * FROM payment_methods WHERE deleted = '0' AND customer = '$company' ORDER BY name ASC");

    // Feature Flagging
    $allowPhoto = $_SESSION['featureFlags']['include_photo'] ?? 'N';
    $allowPrice = $_SESSION['featureFlags']['include_price'] ?? 'N';
    $allowInvoice = $_SESSION['featureFlags']['include_invoice'] ?? 'N';
    $allowPayment = $_SESSION['featureFlags']['include_payment'] ?? 'N';
    $allowPcsBasket = $_SESSION['featureFlags']['include_pcs_basket'] ?? 'N';
    $allowBasketTare = $_SESSION['featureFlags']['allow_basket_tare'] ?? 'N';
    $allowProcessing = $_SESSION['featureFlags']['include_processing'] ?? 'N';
    $secRemarksExists = ($_SESSION['featureFlags']['include_sec_remark'] ?? '') == 'Y' ? true : false;

    $companyDetail = searchCompanyById($company, $db);
    $columnSetup = [];
    if (!empty($companyDetail['column_setup'])) {
      $columnSetupAll = json_decode($companyDetail['column_setup'], true);
      $columnSetup = $columnSetupAll['wholesale']['columns'] ?? [];
    }
  } else {
    $categories = $db->query("SELECT * FROM categories WHERE deleted = '0' AND module IN ('wholesale', 'processing') ORDER BY category_name ASC");
    $categories2 = $db->query("SELECT * FROM categories WHERE deleted = '0' AND module IN ('wholesale', 'processing') ORDER BY category_name ASC");
    $products = $db->query("SELECT * FROM products WHERE deleted = '0' ORDER BY product_name ASC");
    $products2 = $db->query("SELECT * FROM products WHERE deleted = '0' ORDER BY product_name ASC");
    $products3 = $db->query("SELECT * FROM products WHERE deleted = '0' ORDER BY product_name ASC");
    $products4 = $db->query("SELECT * FROM products WHERE deleted = '0' ORDER BY product_name ASC");
    $supplies = $db->query("SELECT * FROM supplies WHERE deleted = '0' ORDER BY supplier_name ASC");
    $supplies2 = $db->query("SELECT * FROM supplies WHERE deleted = '0' ORDER BY supplier_name ASC");
    $supplies3 = $db->query("SELECT * FROM supplies WHERE deleted = '0' ORDER BY supplier_name ASC");
    $customers = $db->query("SELECT * FROM customers WHERE deleted = '0' ORDER BY customer_name ASC");
    $customers2 = $db->query("SELECT * FROM customers WHERE deleted = '0' ORDER BY customer_name ASC");
    $vehicles = $db->query("SELECT * FROM vehicles WHERE deleted = '0' ORDER BY veh_number ASC");
    $vehicles2 = $db->query("SELECT * FROM vehicles WHERE deleted = '0' ORDER BY veh_number ASC");
    $drivers = $db->query("SELECT * FROM drivers WHERE deleted = '0' ORDER BY driver_name ASC");
    $grades = $db->query("SELECT DISTINCT g.*, p.product_name FROM grades g LEFT JOIN product_grades pg ON g.id = pg.grade_id LEFT JOIN products p ON pg.product_id = p.id WHERE g.deleted = '0' AND pg.deleted = '0' ORDER BY p.product_name ASC, g.units ASC");
    $grades2 = $db->query("SELECT DISTINCT g.*, p.product_name FROM grades g LEFT JOIN product_grades pg ON g.id = pg.grade_id LEFT JOIN products p ON pg.product_id = p.id WHERE g.deleted = '0' AND pg.deleted = '0' ORDER BY p.product_name ASC, g.units ASC");
    $grades3 = $db->query("SELECT DISTINCT g.*, p.product_name FROM grades g LEFT JOIN product_grades pg ON g.id = pg.grade_id LEFT JOIN products p ON pg.product_id = p.id WHERE g.deleted = '0' AND pg.deleted = '0' ORDER BY p.product_name ASC, g.units ASC");
    $grades4 = $db->query("SELECT DISTINCT g.*, p.product_name FROM grades g LEFT JOIN product_grades pg ON g.id = pg.grade_id LEFT JOIN products p ON pg.product_id = p.id WHERE g.deleted = '0' AND pg.deleted = '0' ORDER BY p.product_name ASC, g.units ASC");
    $users = $db->query("SELECT * FROM users WHERE deleted = '0' ORDER BY name ASC");
    $locations = $db->query("SELECT * FROM locations WHERE deleted = '0' ORDER BY locations ASC");
    $locations2 = $db->query("SELECT * FROM locations WHERE deleted = '0' ORDER BY locations ASC");
    $currency = $db->query("SELECT * FROM currency WHERE deleted = '0' ORDER BY currency ASC");
    $currency2 = $db->query("SELECT * FROM currency WHERE deleted = '0' ORDER BY currency ASC");
    $currency3 = $db->query("SELECT * FROM currency WHERE deleted = '0' ORDER BY currency ASC");
    $currency4 = $db->query("SELECT * FROM currency WHERE deleted = '0' ORDER BY currency ASC");
    $currency5 = $db->query("SELECT * FROM currency WHERE deleted = '0' ORDER BY currency ASC");
    $indicators = $db->query("SELECT * FROM indicators ORDER BY nickname ASC");
    $processingTypes = $db->query("SELECT * FROM processing_types WHERE deleted = '0' ORDER BY name ASC");
    $paymentMethods = $db->query("SELECT * FROM payment_methods WHERE deleted = '0' ORDER BY name ASC");

    $allowPhoto = 'Y';
    $allowPrice = 'Y';
    $allowInvoice = 'Y';
    $allowPayment = 'Y';
    $allowPcsBasket = 'Y';
    $allowProcessing = 'Y';
    $secRemarksExists = true;
    $columnSetup = [];
  }

  $showRoundedTotal = ($_SESSION['featureFlags']['include_rounding'] ?? 'N') === 'Y'
      && $allowPrice == 'Y' && $userAllowPrice == 'Y';

  $units = $db->query("SELECT * FROM units WHERE deleted = '0'");
  $units1 = $db->query("SELECT * FROM units WHERE deleted = '0'");

  // Default Currency
  $defaultCurrencyId = null;
  if ($curreny_stmt = $db->prepare("SELECT * FROM currency WHERE deleted = 0 AND customer = ? AND is_default = 1")) {
    $curreny_stmt->bind_param('s', $company);
    $curreny_stmt->execute();
    $curreny_result = $curreny_stmt->get_result();
    while ($curreny_row = $curreny_result->fetch_assoc()) {
      $defaultCurrencyId = $curreny_row['id'];
    }
  }

  // Language
  $language = $_SESSION['language'];
  $languageArray = $_SESSION['languageArray'];
}
?>

<link rel="stylesheet" href="modules/wholesales/wholesales.css?ver=<?=$_SESSION['ver'] ?? '1.0.0'?>">

<!-- Main content -->
<div class="content page-modern" id="wholesalesPage">
  <div class="container-fluid">
    <!-- Page Header -->
    <div class="page-header">
      <h1 class="page-title"><?=$languageArray['wholesales_code'][$language]?></h1>
    </div>

    <!-- Filter Card -->
    <div class="card filter-card">
      <div class="card-body">
        <div class="filter-row">
          <div class="filter-group">
            <label class="filter-label"><?=$languageArray['from_date_code'][$language]?></label>
            <div class="input-group date" id="fromDatePicker" data-target-input="nearest">
              <input type="text" class="form-control datetimepicker-input" data-target="#fromDatePicker" id="fromDate"/>
              <div class="input-group-append" data-target="#fromDatePicker" data-toggle="datetimepicker">
                <div class="input-group-text"><i class="fa fa-calendar"></i></div>
              </div>
            </div>
          </div>

          <div class="filter-group">
            <label class="filter-label"><?=$languageArray['to_date_code'][$language]?></label>
            <div class="input-group date" id="toDatePicker" data-target-input="nearest">
              <input type="text" class="form-control datetimepicker-input" data-target="#toDatePicker" id="toDate"/>
              <div class="input-group-append" data-target="#toDatePicker" data-toggle="datetimepicker">
                <div class="input-group-text"><i class="fa fa-calendar"></i></div>
              </div>
            </div>
          </div>

          <div class="filter-group">
            <label class="filter-label"><?=$languageArray['transaction_status_code'][$language]?></label>
            <select class="form-control" id="transactionStatusFilter" name="transactionStatusFilter">
              <option value="DISPATCH" selected><?=$languageArray['dispatch_code'][$language]?></option>
              <option value="RECEIVING"><?=$languageArray['receiving_code'][$language]?></option>
              <?php if ($allowProcessing == 'Y') { ?>
              <option value="PROCESSING"><?=$languageArray['processing_code'][$language]?></option>
              <?php } ?>
              <?php if (in_array('stocks', $companyProducts)) { ?>
              <option value="STOCK-BAL"><?=$languageArray['stock_balance_code'][$language]?></option>
              <?php } ?>
            </select>
          </div>

          <div class="filter-group" id="customerStatusDiv">
            <label class="filter-label"><?=$languageArray['customer_code'][$language]?></label>
            <select class="form-control select2" id="customerNoFilter" name="customerNoFilter">
              <option value=""><?=$languageArray['please_select_code'][$language]?></option>
              <?php while($rowCustomer2=mysqli_fetch_assoc($customers)){ ?>
                <option value="<?=$rowCustomer2['id'] ?>"><?=$rowCustomer2['customer_name'] ?></option>
              <?php } ?>
            </select>
          </div>

          <div class="filter-group" id="supplierStatusDiv" style="display: none;">
            <label class="filter-label"><?=$languageArray['supplier_code'][$language]?></label>
            <select class="form-control select2" id="supplierNoFilter" name="supplierNoFilter">
              <option value=""><?=$languageArray['please_select_code'][$language]?></option>
              <?php while($rowCustomer2=mysqli_fetch_assoc($supplies)){ ?>
                <option value="<?=$rowCustomer2['id'] ?>"><?=$rowCustomer2['supplier_name'] ?></option>
              <?php } ?>
            </select>
          </div>

          <div class="filter-group">
            <label class="filter-label"><?=$languageArray['vehicle_no_code'][$language]?></label>
            <select class="form-control select2" id="vehicleNoFilter" name="vehicleNoFilter">
              <option value=""><?=$languageArray['please_select_code'][$language]?></option>
              <option value="OTHERS"><?=$languageArray['others_code'][$language]?></option>
              <?php while($rowVehicle=mysqli_fetch_assoc($vehicles2)){ ?>
                <option value="<?=$rowVehicle['veh_number'] ?>"><?=$rowVehicle['veh_number'] ?></option>
              <?php } ?>
            </select>
          </div>

          <div class="filter-group" id="otherVehicleFilterDiv" style="display: none;">
            <label class="filter-label"><?=$languageArray['other_vehicle_no_code'][$language]?></label>
            <input type="text" class="form-control" id="otherVehicleNoFilter" name="otherVehicleNoFilter" placeholder="<?=$languageArray['please_enter_vehicle_no_code'][$language]?>">
          </div>

          <div class="filter-group">
            <label class="filter-label"><?=$languageArray['category_code'][$language]?></label>
            <select class="form-control select2" id="categoryFilter" name="categoryFilter">
              <option value=""><?=$languageArray['please_select_code'][$language]?></option>
              <?php while($rowCategory=mysqli_fetch_assoc($categories)){ ?>
                <option value="<?=$rowCategory['id'] ?>"><?=$rowCategory['category_name'] ?></option>
              <?php } ?>
            </select>
          </div>

          <div class="filter-group">
            <label class="filter-label"><?=$languageArray['locations_code'][$language]?></label>
            <select class="form-control select2" id="locationFilter" name="locationFilter">
              <option value="">-</option>
              <?php while($rowLocation=mysqli_fetch_assoc($locations2)){ ?>
                <option value="<?=$rowLocation['id'] ?>"><?=$rowLocation['locations'] ?></option>
              <?php } ?>
            </select>
          </div>


          <div class="filter-group">
            <label class="filter-label"><?=$languageArray['indicator_code'][$language]?></label>
            <select class="form-control select2" id="indicatorFilter">
              <option value=""><?=$languageArray['please_select_code'][$language]?></option>
              <option value="web"><?=$languageArray['web_code'][$language] ?? 'Web'?></option>
              <?php while($rowIndicator=mysqli_fetch_assoc($indicators)){ ?>
                <option value="<?=$rowIndicator['nickname'] ?>"><?=$rowIndicator['nickname'] ?></option>
              <?php } ?>
            </select>
          </div>

          <div class="filter-group">
            <label class="filter-label"><?=$languageArray['checked_by_code'][$language]?></label>
            <input type="text" class="form-control" id="checkedByFilter" name="checkedByFilter" placeholder="<?=$languageArray['please_enter_name_code'][$language]?>">
          </div>
          
          <div class="filter-group">
            <label class="filter-label"><?=$languageArray['weighed_by_code'][$language]?></label>
            <select class="form-control select2" id="weightByFilter" name="weightByFilter">
              <option value=""><?=$languageArray['please_select_code'][$language]?></option>
              <?php while($rowUser=mysqli_fetch_assoc($users)){ ?>
                <option value="<?=$rowUser['id'] ?>"><?=$rowUser['name'] ?></option>
              <?php } ?>
            </select>
          </div>

          <div class="filter-group filter-group-action">
            <button type="button" class="btn btn-filter btn-filter-primary" id="filterSearch">
              <i class="fas fa-search"></i> <?=$languageArray['search_code'][$language]?>
            </button>
          </div>
        </div>

        <!-- Hidden status filter -->
        <input type="hidden" id="statusFilter" name="statusFilter" value="active">
      </div>
    </div>

    <!-- Results Card -->
    <div class="card results-card show-dt-controls">
      <div class="card-header">
        <div class="results-header-left">
          <h3 class="results-title" id="resultsTitle"><?=$languageArray['dispatch_code'][$language]?></h3>
        </div>
        <div class="results-header-right d-flex" style="gap: 0.5rem;">
          <div class="dropdown">
            <button class="btn btn-action btn-action-secondary dropdown-toggle" type="button" id="columnToggleBtn" data-toggle="dropdown">
              <i class="fas fa-columns"></i> <?=$languageArray['columns_code'][$language] ?? 'Columns'?>
            </button>
            <div class="dropdown-menu dropdown-menu-right p-2" id="columnToggleMenu" style="min-width:200px;max-height:300px;overflow-y:auto;"></div>
          </div>
          <button type="button" class="btn btn-action btn-action-success" onclick="printSelected()">
            <i class="fas fa-print"></i> <?=$languageArray['print_selected_code'][$language] ?? 'Print Selected'?>
          </button>
          <?php if($allowInvoice == 'Y' && $userAllowPrice == 'Y'){ ?>
          <button type="button" class="btn btn-action btn-action-warning" onclick="exportInvoices()">
            <i class="fas fa-file-invoice"></i> <?=$languageArray['export_invoice_code'][$language] ?? 'Export Invoice'?>
          </button>
          <?php } ?>
          <?php if($userAllowAdd == 'Y'){ ?>
          <button type="button" class="btn btn-action btn-action-primary" onclick="newEntry()">
            <i class="fas fa-plus"></i> <?=$languageArray['add_new_code'][$language]?>
          </button>
          <?php } ?>
        </div>
      </div>

      <div class="card-body">
        <table id="weightTable" class="table data-table">
          <thead>
            <tr>
              <th style="width:40px;"><input type="checkbox" id="selectAllRows"></th>
              <?php
              $defaultColHeaders = [
                'serial_no_code'         => $languageArray['serial_no_code'][$language],
                'do_po_no_code'          => $languageArray['do_po_no_code'][$language],
                'location_code'          => $languageArray['locations_code'][$language],
                'sec_bill_no_code'       => $languageArray['sec_bill_no_code'][$language],
                'start_time_code'        => $languageArray['start_time_code'][$language],
                'end_time_code'          => $languageArray['end_time_code'][$language],
                'parent_code'            => $languageArray['parent_code'][$language],
                'customer_supplier_code' => $languageArray['customer_supplier_code'][$language],
                'vehicle_no_code'        => $languageArray['vehicle_no_code'][$language],
                'driver_code'            => $languageArray['driver_code'][$language],
                'total_item_code'        => $languageArray['total_item_code'][$language],
                'total_weight_code'      => $languageArray['total_weight_code'][$language],
                'total_price_reject_code'=> ($allowPrice == 'Y' && $userAllowPrice == 'Y') ? ($languageArray['total_price_code'][$language] ?? 'Total Price') : $languageArray['total_reject_code'][$language],
                'weighed_by_code'        => $languageArray['weighed_by_code'][$language],
                'checked_by_code'        => $languageArray['checked_by_code'][$language],
                'modified_by_code'       => $languageArray['modified_by_code'][$language] ?? 'Modified By',
              ];
              if ($secRemarksExists) {
                $defaultColHeaders['second_remarks_code'] = $languageArray['second_remarks_code'][$language];
              }
              $orderedHeaders = !empty($columnSetup)
                ? array_filter(array_map(fn($col) => isset($defaultColHeaders[$col['key']]) ? [$col['key'], $defaultColHeaders[$col['key']]] : null, $columnSetup))
                : array_map(fn($k, $v) => [$k, $v], array_keys($defaultColHeaders), $defaultColHeaders);
              foreach ($orderedHeaders as $col) {
                echo '<th>' . htmlspecialchars($col[1]) . '</th>';
              }
              ?>
              <th style="width:120px;"><?=$languageArray['actions_code'][$language]?></th>
            </tr>
          </thead>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="modal fade modal-modern" id="extendModal">
  <div class="modal-dialog modal-xl" style="width: 98vw; margin: 1vh auto;">
    <div class="modal-content">
      <form role="form" id="extendForm">
        <div class="modal-header">
          <h5 class="modal-title"><i class="fas fa-weight mr-2 text-muted"></i><span id="extendModalTitle"><?=$languageArray['add_new_entry_code'][$language]?></span></h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>

        <div class="modal-body">
          <input type="hidden" class="form-control" id="id" name="id">
          <input type="hidden" class="form-control" id="recordType" name="recordType" value="wholesales">

          <!-- Order Information Section -->
          <div class="modal-section">
            <h6 class="section-title"><i class="fas fa-info-circle mr-2"></i><?=$languageArray['order_information_code'][$language] ?? 'Order Information'?></h6>
            <div class="row">
              <div class="col-md-3">
                <div class="form-group-modern">
                  <label class="form-label-modern"><?=$languageArray['serial_no_code'][$language]?> <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" id="serialNo" name="serialNo" readonly>
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group-modern">
                  <label class="form-label-modern"><?=$languageArray['status_code'][$language]?> <span class="text-danger">*</span></label>
                  <select class="form-control" id="status" name="status" required>
                    <option value="DISPATCH"><?=$languageArray['dispatch_code'][$language]?></option>
                    <option value="RECEIVING"><?=$languageArray['receiving_code'][$language]?></option>
                    <?php if ($allowProcessing == 'Y') { ?>
                    <option value="PROCESSING"><?=$languageArray['processing_code'][$language]?></option>
                    <?php } ?>
                    <?php if (in_array('stocks', $companyProducts)) { ?>
                    <option value="STOCK-BAL"><?=$languageArray['stock_balance_code'][$language]?></option>
                    <?php } ?>
                  </select>
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group-modern">
                  <label class="form-label-modern"><?=$languageArray['start_time_code'][$language]?> <span class="text-danger">*</span></label>
                  <div class="input-group date" id="startTimePicker" data-target-input="nearest">
                    <input type="text" class="form-control datetimepicker-input" data-target="#startTimePicker" id="startTime" name="startTime" required/>
                    <div class="input-group-append" data-target="#startTimePicker" data-toggle="datetimepicker">
                      <div class="input-group-text"><i class="fa fa-calendar"></i></div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group-modern">
                  <label class="form-label-modern"><?=$languageArray['end_time_code'][$language]?></label>
                  <div class="input-group date" id="endTimePicker" data-target-input="nearest">
                    <input type="text" class="form-control datetimepicker-input" data-target="#endTimePicker" id="endTime" name="endTime"/>
                    <div class="input-group-append" data-target="#endTimePicker" data-toggle="datetimepicker">
                      <div class="input-group-text"><i class="fa fa-calendar"></i></div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-md-3">
                <div class="form-group-modern">
                  <label class="form-label-modern"><?=$languageArray['do_po_no_code'][$language]?></label>
                  <input type="text" class="form-control" id="doPoNo" name="doPoNo">
                </div>
              </div>
              <div class="col-md-3" id="securityBillDiv">
                <div class="form-group-modern">
                  <label class="form-label-modern"><?=$languageArray['sec_bill_no_code'][$language]?></label>
                  <input type="text" class="form-control" id="securityBillNo" name="securityBillNo">
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group-modern">
                  <label class="form-label-modern"><?=$languageArray['category_code'][$language]?></label>
                  <select class="form-control select2" id="category" name="category">
                    <option value=""><?=$languageArray['please_select_code'][$language]?></option>
                    <?php while($rowCategory=mysqli_fetch_assoc($categories2)){ ?>
                      <option value="<?=$rowCategory['id'] ?>"><?=$rowCategory['category_name'] ?></option>
                    <?php } ?>
                  </select>
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group-modern">
                  <label class="form-label-modern"><?=$languageArray['locations_code'][$language]?></label>
                  <select class="form-control select2" id="location" name="location">
                    <option value=""><?=$languageArray['please_select_code'][$language]?></option>
                    <?php while($rowLocation=mysqli_fetch_assoc($locations)){ ?>
                      <option value="<?=$rowLocation['id'] ?>"><?=$rowLocation['locations'] ?></option>
                    <?php } ?>
                  </select>
                </div>
              </div>
              <?php if ($allowProcessing == 'Y') { ?>
              <div class="col-md-3" id="processingTypeDiv" style="display: none;">
                <div class="form-group-modern">
                  <label class="form-label-modern"><?=$languageArray['processing_type_code'][$language]?> <span class="text-danger">*</span></label>
                  <select class="form-control select2" id="processingType" name="processingType">
                    <option value=""><?=$languageArray['please_select_code'][$language]?></option>
                    <?php while($rowProcessingType=mysqli_fetch_assoc($processingTypes)){ ?>
                      <option value="<?=$rowProcessingType['id'] ?>"><?=$rowProcessingType['name'] ?></option>
                    <?php } ?>
                  </select>
                </div>
              </div>
              <?php } ?>
            </div>
          </div>

          <!-- Customer/Supplier & Transport Section -->
          <div class="modal-section">
            <h6 class="section-title"><i class="fas fa-truck mr-2"></i><?=$languageArray['transport_details_code'][$language] ?? 'Transport Details'?></h6>
            <div class="row">
              <div class="col-md-3" id="customerDiv">
                <div class="form-group-modern">
                  <label class="form-label-modern"><?=$languageArray['customer_code'][$language]?></label>
                  <select class="form-control select2" id="customer" name="customer">
                    <option value=""><?=$languageArray['please_select_code'][$language]?></option>
                    <option value="OTHERS"><?=$languageArray['others_code'][$language]?></option>
                    <?php while($rowCustomer3=mysqli_fetch_assoc($customers2)){ ?>
                      <option value="<?=$rowCustomer3['id'] ?>" data-currency="<?=$rowCustomer3['currency'] ?>"><?=$rowCustomer3['customer_name'] ?></option>
                    <?php } ?>
                  </select>
                </div>
              </div>
              <div class="col-md-3" id="customerOtherDiv" style="display:none;">
                <div class="form-group-modern">
                  <label class="form-label-modern"><?=$languageArray['customer_other_code'][$language]?></label>
                  <input type="text" class="form-control" id="customerOther" name="customerOther">
                </div>
              </div>
              <div class="col-md-3" id="supplierDiv" style="display:none;">
                <div class="form-group-modern">
                  <label class="form-label-modern"><?=$languageArray['supplier_code'][$language]?></label>
                  <select class="form-control select2" id="supplier" name="supplier">
                    <option value=""><?=$languageArray['please_select_code'][$language]?></option>
                    <option value="OTHERS"><?=$languageArray['others_code'][$language]?></option>
                    <?php while($rowSupplier3=mysqli_fetch_assoc($supplies2)){ ?>
                      <option value="<?=$rowSupplier3['id'] ?>" data-currency="<?=$rowSupplier3['currency'] ?>"><?=$rowSupplier3['supplier_name'] ?></option>
                    <?php } ?>
                  </select>
                </div>
              </div>
              <div class="col-md-3" id="supplierOtherDiv" style="display:none;">
                <div class="form-group-modern">
                  <label class="form-label-modern"><?=$languageArray['supplier_other_code'][$language]?></label>
                  <input type="text" class="form-control" id="supplierOther" name="supplierOther">
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group-modern">
                  <label class="form-label-modern"><?=$languageArray['vehicle_no_code'][$language]?> <span class="text-danger">*</span></label>
                  <select class="form-control select2" id="vehicle" name="vehicle" required>
                    <option value=""><?=$languageArray['please_select_code'][$language]?></option>
                    <option value="OTHERS"><?=$languageArray['others_code'][$language]?></option>
                    <?php while($rowVehicle3=mysqli_fetch_assoc($vehicles)){ ?>
                      <option value="<?=$rowVehicle3['veh_number'] ?>"><?=$rowVehicle3['veh_number'] ?></option>
                    <?php } ?>
                  </select>
                </div>
              </div>
              <div class="col-md-3" id="vehicleNoOtherDiv" style="display:none;">
                <div class="form-group-modern">
                  <label class="form-label-modern"><?=$languageArray['other_vehicle_no_code'][$language]?> <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" id="otherVehicleNo" name="otherVehicleNo">
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group-modern">
                  <label class="form-label-modern"><?=$languageArray['driver_code'][$language]?> <span class="text-danger">*</span></label>
                  <select class="form-control select2" id="driver" name="driver" required>
                    <option value=""><?=$languageArray['please_select_code'][$language]?></option>
                    <option value="OTHERS"><?=$languageArray['others_code'][$language]?></option>
                    <?php while($rowDriver3=mysqli_fetch_assoc($drivers)){ ?>
                      <option value="<?=$rowDriver3['driver_name'] ?>"><?=$rowDriver3['driver_name'] ?></option>
                    <?php } ?>
                  </select>
                </div>
              </div>
              <div class="col-md-3" id="driverOtherDiv" style="display:none;">
                <div class="form-group-modern">
                  <label class="form-label-modern"><?=$languageArray['other_driver_code'][$language]?> <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" id="otherDriver" name="otherDriver">
                </div>
              </div>
              <div class="col-md-3" <?=$allowPayment == 'Y' ? '' : 'style="display:none;"'?>>
                <div class="form-group-modern">
                  <label class="form-label-modern"><?=$languageArray['payment_method_code'][$language]?></label>
                  <select class="form-control select2" id="paymentMethod" name="paymentMethod">
                    <option value=""><?=$languageArray['please_select_code'][$language]?></option>
                    <?php while($rowPaymentMethod=mysqli_fetch_assoc($paymentMethods)){ ?>
                      <option value="<?=$rowPaymentMethod['id'] ?>"><?=htmlspecialchars($rowPaymentMethod['name']) ?></option>
                    <?php } ?>
                  </select>
                </div>
              </div>
            </div>
          </div>

          <!-- Remarks Section -->
          <div class="modal-section">
            <h6 class="section-title"><i class="fas fa-comment-alt mr-2"></i><?=$languageArray['remark_code'][$language]?></h6>
            <div class="row">
              <div class="col-md-<?=$secRemarksExists ? '6' : '12'?>">
                <div class="form-group-modern">
                  <textarea class="form-control" id="remarks" name="remarks" rows="2" placeholder="<?=$languageArray['enter_remark_code'][$language]?>"></textarea>
                </div>
              </div>
              <?php if ($secRemarksExists) { ?>
              <div class="col-md-6">
                <div class="form-group-modern">
                  <textarea class="form-control" id="remarks2" name="remarks2" rows="2" placeholder="<?=$languageArray['second_remarks_code'][$language]?>"></textarea>
                </div>
              </div>
              <?php } ?>
            </div>
          </div>
          
          <!-- Basket Tare Calculation Section -->
          <div class="modal-section" <?php if ($allowBasketTare != 'Y') { echo 'style="display:none;"'; } ?>>
            <h6 class="section-title"><i class="fas fa-shopping-basket mr-2"></i><?=$languageArray['basket_tare_calculation_code'][$language] ?? 'Basket Tare Calculation'?></h6>
            <div id="basketDetailsTable"></div>
            <button type="button" class="btn btn-modern btn-modern-secondary btn-sm mt-2" id="addBasketBtn">
              <i class="fas fa-plus mr-1"></i><?=$languageArray['add_basket_code'][$language] ?? 'Add Basket'?>
            </button>
            <div class="basket-summary d-flex flex-wrap align-items-end mt-3 px-3 py-2 bg-light border rounded">
              <div class="d-flex flex-column mr-5">
                <label class="form-label-modern mb-0 text-nowrap" for="emptyBasketWeight"><?=$languageArray['total_weight_code'][$language] ?? 'Total Weight'?> (kg)</label>
                <input type="number" class="form-control-plaintext font-weight-bold p-0" id="emptyBasketWeight" name="emptyBasketWeight" step="0.01" value="0.00" readonly>
              </div>
              <div class="d-flex flex-column mr-5">
                <label class="form-label-modern mb-0 text-nowrap" for="basketCount"><?=$languageArray['basket_count_code'][$language] ?? 'Basket Count'?></label>
                <input type="number" class="form-control-plaintext font-weight-bold p-0" id="basketCount" name="basketCount" step="1" value="0" readonly>
              </div>
              <div class="basket-summary-avg d-flex flex-column mr-5">
                <label class="form-label-modern mb-0 text-nowrap" for="avgBasketWeight"><?=$languageArray['average_weight_code'][$language] ?? 'Average Weight'?> (kg)</label>
                <input type="number" class="form-control-plaintext font-weight-bold text-primary p-0" id="avgBasketWeight" name="avgBasketWeight" step="0.01" value="0.00" readonly>
              </div>
              <button type="button" class="btn btn-modern btn-modern-secondary btn-sm ml-auto" id="applyTareBtn">
                <i class="fas fa-sync-alt mr-1"></i><?=$languageArray['apply_to_tare_code'][$language] ?? 'Apply to Tare'?>
              </button>
            </div>
          </div>

          <!-- Weight Details Section -->
          <div class="modal-section">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <div class="d-flex align-items-center" style="gap:1rem;">
                <h6 class="section-title mb-0"><i class="fas fa-balance-scale mr-2"></i><span id="weightDetailsTitle"><?=$languageArray['weight_details_code'][$language]?></span></h6>
              </div>
              <div class="d-flex align-items-center" style="gap:0.5rem;">
                <div class="d-flex align-items-center">
                  <label class="form-label-modern mb-0 mr-2" for="bulkUnitPrice"><?=$languageArray['unit_price_code'][$language]?></label>
                  <input type="number" class="form-control form-control-sm" id="bulkUnitPrice" step="0.01" placeholder="0.00" style="width:100px;">
                </div>
                <button type="button" class="btn btn-modern btn-modern-secondary btn-sm" id="addWeightBtn">
                  <i class="fas fa-plus mr-1"></i><?=$languageArray['add_weight_code'][$language]?>
                </button>
              </div>
            </div>
            <div class="wd-list border rounded mb-3 bg-white<?=($allowPrice == 'Y' && $userAllowPrice == 'Y') ? '' : ' wd-noprice'?>">
              <div class="wd-list-head d-flex align-items-center px-3 py-2 border-bottom text-muted">
                <span class="ws-sel"><input type="checkbox" id="selectAllWeightCheckbox"></span>
                <span class="ws-name"><?=$languageArray['product_code'][$language]?> · <?=$languageArray['grade_code'][$language]?></span>
                <span class="ws-gross"><?=$languageArray['gross_code'][$language]?></span>
                <span class="ws-tare"><?=$languageArray['tare_code'][$language]?></span>
                <span class="ws-net"><?=$languageArray['net_code'][$language]?></span>
                <?php if($allowPcsBasket == 'Y') { ?>
                <span class="ws-pcs"><?=$languageArray['pcs_basket_code'][$language] ?? 'Pcs/Basket'?></span>
                <?php } ?>
                <?php if($allowPrice == 'Y' && $userAllowPrice == 'Y') { ?>
                <span class="ws-cur"><?=$languageArray['currency_code'][$language]?></span>
                <span class="ws-price"><?=$languageArray['price_code'][$language]?></span>
                <span class="ws-before"><?=$languageArray['before_disc_code'][$language] ?? "Before Disc"?></span>
                <span class="ws-disc"><?=$languageArray['discount_code'][$language] ?? "Discount"?></span>
                <span class="ws-total"><?=$languageArray['total_code'][$language]?></span>
                <?php } ?>
                <span class="ws-time"><?=$languageArray['time_code'][$language]?></span>
                <span class="ws-icons"></span>
              </div>
              <table class="table mb-0 wd-cards">
                <thead>
                  <tr>
                    <th style="width:3%;"></th>
                    <th class="processing-col" style="width:11%; display:none;"><?=$languageArray['supplier_code'][$language]?></th>
                    <th style="width:11%;"><?=$languageArray['product_code'][$language]?></th>
                    <th style="width:8%;"><?=$languageArray['grade_code'][$language]?></th>
                    <th style="width:7%;"><?=$languageArray['gross_code'][$language]?></th>
                    <th style="width:7%;"><?=$languageArray['tare_code'][$language]?></th>
                    <th style="width:7%;"><?=$languageArray['net_code'][$language]?></th>
                    <?php if($allowPcsBasket == 'Y') { ?>
                    <th style="width:6%;"><?=$languageArray['pcs_basket_code'][$language] ?? 'Pcs/Basket'?></th>
                    <?php } ?>
                    <?php if($allowPrice == 'Y' && $userAllowPrice == 'Y') { ?>
                    <th style="width:6%;"><?=$languageArray['currency_code'][$language]?></th>
                    <th style="width:7%;"><?=$languageArray['price_code'][$language]?></th>
                    <th style="width:7%;"><?=$languageArray['before_disc_code'][$language] ?? "Before Disc"?></th>
                    <th style="width:11%;"><?=$languageArray['discount_code'][$language] ?? "Discount"?></th>
                    <th style="width:7%;"><?=$languageArray['total_code'][$language]?></th>
                    <?php } ?>
                    <th style="width:5%;"><?=$languageArray['time_code'][$language]?></th>
                    <?php if($allowPhoto == 'Y') { ?>
                    <th style="width:3%;"><?=$languageArray['photo_code'][$language]?></th>
                    <?php } ?>
                    <th style="width:5%;"><?=$languageArray['actions_code'][$language]?></th>
                  </tr>
                </thead>
                <tbody id="weightDetailsTable"></tbody>
              </table>
            </div>
            <div class="wd-totals d-flex flex-wrap align-items-center py-1 text-muted" id="weightDetailsFooter">
              <span class="wd-totals-title d-none"><?=$languageArray['total_code'][$language]?></span>
              <span class="mr-4"><?=$languageArray['gross_code'][$language]?> <b class="text-dark ml-1" id="totalWeightGross">0.00</b></span>
              <span class="mr-4"><?=$languageArray['tare_code'][$language]?> <b class="text-dark ml-1" id="totalWeightTare">0.00</b></span>
              <span class="mr-4"><?=$languageArray['net_code'][$language]?> <b class="text-primary ml-1" id="totalWeightNet">0.00</b></span>
              <?php if($allowPcsBasket == 'Y') { ?>
              <span class="mr-4"><?=$languageArray['pcs_basket_code'][$language] ?? 'Pcs/Basket'?> <b class="text-dark ml-1" id="totalWeightBasket">0</b></span>
              <?php } ?>
              <?php if($allowPrice == 'Y' && $userAllowPrice == 'Y') { ?>
              <span class="ml-md-auto mr-4"><?=$showRoundedTotal ? ($languageArray['average_price_before_rounding_code'][$language] ?? 'Average Price Before Rounding') : ($languageArray['average_price_code'][$language] ?? 'Average Price')?> <b class="text-dark ml-1" id="totalWeightUnroundedAveragePrice">0.00</b></span>
              <span class="mr-4"><?=$languageArray['before_disc_code'][$language] ?? "Before Disc"?> <b class="text-dark ml-1" id="totalWeightBeforeDiscount">0.00</b></span>
              <span class="mr-4"><?=$languageArray['discount_code'][$language] ?? "Discount"?> <b class="text-dark ml-1" id="totalWeightDiscount">0.00</b></span>
              <span class="mr-4"><?=$languageArray['total_code'][$language]?> <b class="text-dark ml-1" id="totalWeightPrice">0.00</b></span>
              <?php } ?>
            </div>
            <?php if($showRoundedTotal) { ?>
            <div class="wd-totals d-flex flex-wrap align-items-center py-1 text-muted">
              <span class="ml-md-auto mr-4"><?=$languageArray['average_price_code'][$language] ?? 'Average Price'?> <b class="text-dark ml-1" id="totalWeightAveragePrice">0.00</b></span>
              <span class="mr-4"><?=$languageArray['rounded_total_code'][$language] ?? 'Rounded Total'?> <b class="text-dark ml-1" id="totalWeightRoundedTotal">0.00</b></span>
            </div>
            <?php } ?>
          </div>

          <?php if ($allowProcessing == 'Y') { ?>
          <!-- Weigh Out Details Section (PROCESSING only) -->
          <div class="modal-section" id="weightOutSection" style="display:none;">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <div class="d-flex align-items-center" style="gap:1rem;">
                <h6 class="section-title mb-0"><i class="fas fa-sign-out-alt mr-2"></i><?=$languageArray['weigh_out_code'][$language] ?? 'Weigh Out'?></h6>
              </div>
              <button type="button" class="btn btn-modern btn-modern-secondary btn-sm" id="addWeightOutBtn">
                <i class="fas fa-plus mr-1"></i><?=$languageArray['add_weigh_out_code'][$language] ?? 'Add Weigh Out'?>
              </button>
            </div>
            <div class="table-responsive">
              <table class="table mb-0 wd-cards">
                <thead>
                  <tr>
                    <th style="width:3%;"></th>
                    <th style="width:11%;"><?=$languageArray['product_code'][$language]?></th>
                    <th style="width:8%;"><?=$languageArray['grade_code'][$language]?></th>
                    <th style="width:7%;"><?=$languageArray['gross_code'][$language]?></th>
                    <th style="width:7%;"><?=$languageArray['tare_code'][$language]?></th>
                    <th style="width:7%;"><?=$languageArray['net_code'][$language]?></th>
                    <?php if($allowPcsBasket == 'Y') { ?>
                    <th style="width:6%;"><?=$languageArray['pcs_basket_code'][$language] ?? 'Pcs/Basket'?></th>
                    <?php } ?>
                    <?php if($allowPrice == 'Y' && $userAllowPrice == 'Y') { ?>
                    <th style="width:6%;"><?=$languageArray['currency_code'][$language]?></th>
                    <th style="width:7%;"><?=$languageArray['price_code'][$language]?></th>
                    <th style="width:7%;"><?=$languageArray['before_disc_code'][$language] ?? "Before Disc"?></th>
                    <th style="width:11%;"><?=$languageArray['discount_code'][$language] ?? "Discount"?></th>
                    <th style="width:7%;"><?=$languageArray['total_code'][$language]?></th>
                    <?php } ?>
                    <th style="width:5%;"><?=$languageArray['time_code'][$language]?></th>
                    <?php if($allowPhoto == 'Y') { ?>
                    <th style="width:3%;"><?=$languageArray['photo_code'][$language]?></th>
                    <?php } ?>
                    <th style="width:5%;"><?=$languageArray['actions_code'][$language]?></th>
                  </tr>
                </thead>
                <tbody id="weightOutDetailsTable"></tbody>
              </table>
            </div>
            <div class="wd-totals d-flex flex-wrap align-items-center px-3 py-2 bg-light border rounded text-muted" id="weightOutDetailsFooter">
              <span class="wd-totals-title font-weight-bold text-dark mr-4"><?=$languageArray['total_code'][$language]?></span>
              <span class="mr-4"><?=$languageArray['gross_code'][$language]?> <b class="text-dark ml-1" id="totalOutGross">0.00</b></span>
              <span class="mr-4"><?=$languageArray['tare_code'][$language]?> <b class="text-dark ml-1" id="totalOutTare">0.00</b></span>
              <span class="mr-4"><?=$languageArray['net_code'][$language]?> <b class="text-primary ml-1" id="totalOutNet">0.00</b></span>
              <?php if($allowPcsBasket == 'Y') { ?>
              <span class="mr-4"><?=$languageArray['pcs_basket_code'][$language] ?? 'Pcs/Basket'?> <b class="text-dark ml-1" id="totalOutBasket">0</b></span>
              <?php } ?>
              <?php if($allowPrice == 'Y' && $userAllowPrice == 'Y') { ?>
              <span class="ml-md-auto mr-4"><?=$languageArray['before_disc_code'][$language] ?? "Before Disc"?> <b class="text-dark ml-1" id="totalOutBeforeDiscount">0.00</b></span>
              <span class="mr-4"><?=$languageArray['discount_code'][$language] ?? "Discount"?> <b class="text-dark ml-1" id="totalOutDiscount">0.00</b></span>
              <span class="mr-4"><?=$languageArray['total_code'][$language]?> <b class="text-dark ml-1" id="totalOutPrice">0.00</b></span>
              <?php } ?>
            </div>
          </div>
          <?php } ?>

          <!-- Reject Details Section -->
          <div class="modal-section">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h6 class="section-title mb-0"><i class="fas fa-times-circle mr-2"></i><?=$languageArray['reject_details_code'][$language]?></h6>
              <button type="button" class="btn btn-modern btn-modern-secondary btn-sm" id="addRejectWeightBtn">
                <i class="fas fa-plus mr-1"></i><?=$languageArray['add_reject_weight_code'][$language]?>
              </button>
            </div>
            <div class="wd-list border rounded mb-3 bg-white<?=($allowPrice == 'Y' && $userAllowPrice == 'Y') ? '' : ' wd-noprice'?>">
              <div class="wd-list-head d-flex align-items-center px-3 py-2 border-bottom text-muted">
                <span class="ws-name"><?=$languageArray['product_code'][$language]?> · <?=$languageArray['grade_code'][$language]?></span>
                <span class="ws-gross"><?=$languageArray['gross_code'][$language]?></span>
                <span class="ws-tare"><?=$languageArray['tare_code'][$language]?></span>
                <span class="ws-net"><?=$languageArray['net_code'][$language]?></span>
                <?php if($allowPrice == 'Y' && $userAllowPrice == 'Y') { ?>
                <span class="ws-cur"><?=$languageArray['currency_code'][$language]?></span>
                <span class="ws-price"><?=$languageArray['price_code'][$language]?></span>
                <span class="ws-before"><?=$languageArray['before_disc_code'][$language] ?? "Before Disc"?></span>
                <span class="ws-disc"><?=$languageArray['discount_code'][$language] ?? "Discount"?></span>
                <span class="ws-total"><?=$languageArray['total_code'][$language]?></span>
                <?php } ?>
                <span class="ws-time"><?=$languageArray['time_code'][$language]?></span>
                <span class="ws-icons"></span>
              </div>
              <table class="table mb-0 wd-cards wd-cards-reject">
                <thead>
                  <tr>
                    <th style="width:3%;"></th>
                    <th style="width:11%;"><?=$languageArray['product_code'][$language]?></th>
                    <th style="width:8%;"><?=$languageArray['grade_code'][$language]?></th>
                    <th style="width:7%;"><?=$languageArray['gross_code'][$language]?></th>
                    <th style="width:7%;"><?=$languageArray['tare_code'][$language]?></th>
                    <th style="width:7%;"><?=$languageArray['net_code'][$language]?></th>
                    <?php if($allowPrice == 'Y' && $userAllowPrice == 'Y') { ?>
                    <th style="width:6%;"><?=$languageArray['currency_code'][$language]?></th>
                    <th style="width:7%;"><?=$languageArray['price_code'][$language]?></th>
                    <th style="width:7%;"><?=$languageArray['before_disc_code'][$language] ?? "Before Disc"?></th>
                    <th style="width:11%;"><?=$languageArray['discount_code'][$language] ?? "Discount"?></th>
                    <th style="width:7%;"><?=$languageArray['total_code'][$language]?></th>
                    <?php } ?>
                    <th style="width:5%;"><?=$languageArray['time_code'][$language]?></th>
                    <?php if($allowPhoto == 'Y') { ?>
                    <th style="width:3%;"><?=$languageArray['photo_code'][$language]?></th>
                    <?php } ?>
                    <th style="width:5%;"><?=$languageArray['actions_code'][$language]?></th>
                  </tr>
                </thead>
                <tbody id="rejectDetailsTable"></tbody>
              </table>
            </div>
            <div class="wd-totals d-flex flex-wrap align-items-center py-1 text-muted" id="rejectDetailsFooter">
              <span class="wd-totals-title d-none"><?=$languageArray['total_code'][$language]?></span>
              <span class="mr-4"><?=$languageArray['gross_code'][$language]?> <b class="text-dark ml-1" id="totalRejectGross">0.00</b></span>
              <span class="mr-4"><?=$languageArray['tare_code'][$language]?> <b class="text-dark ml-1" id="totalRejectTare">0.00</b></span>
              <span class="mr-4"><?=$languageArray['net_code'][$language]?> <b class="text-danger ml-1" id="totalRejectNet">0.00</b></span>
              <?php if($allowPrice == 'Y' && $userAllowPrice == 'Y') { ?>
              <span class="ml-md-auto mr-4"><?=$languageArray['before_disc_code'][$language] ?? "Before Disc"?> <b class="text-dark ml-1" id="totalRejectBeforeDiscount">0.00</b></span>
              <span class="mr-4"><?=$languageArray['discount_code'][$language] ?? "Discount"?> <b class="text-dark ml-1" id="totalRejectDiscount">0.00</b></span>
              <span class="mr-4"><?=$languageArray['total_code'][$language]?> <b class="text-dark ml-1" id="totalRejectPrice">0.00</b></span>
              <?php } ?>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-modern btn-modern-secondary" data-dismiss="modal"><?=$languageArray['close_code'][$language]?></button>
          <button type="submit" class="btn btn-modern btn-modern-primary" id="saveButton"><i class="fas fa-save mr-1"></i><?=$languageArray['save_code'][$language]?></button>
        </div>
      </form>
    </div>
  </div>
</div>   

<div class="modal fade modal-modern" id="cancelModal">
  <div class="modal-dialog" style="max-width:500px;">
    <div class="modal-content">
      <form role="form" id="cancelForm">
        <div class="modal-header">
          <h5 class="modal-title"><i class="fas fa-trash-alt mr-2 text-danger"></i><?=$languageArray['delete_reason_code'][$language]?></h5>
          <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <div class="modal-body">
          <div class="form-group-modern">
            <label class="form-label-modern"><?=$languageArray['delete_reason_code'][$language]?> <span class="text-danger">*</span></label>
            <textarea class="form-control" id="cancelReason" name="cancelReason" rows="3" required placeholder="<?=$languageArray['enter_reason_code'][$language] ?? 'Enter reason for deletion...'?>"></textarea>
          </div>
          <input type="hidden" id="id" name="id">
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-modern btn-modern-secondary" data-dismiss="modal"><?=$languageArray['close_code'][$language]?></button>
          <button type="submit" class="btn btn-modern btn-modern-danger" id="submitCancel"><i class="fas fa-trash mr-1"></i><?=$languageArray['delete_code'][$language] ?? 'Delete'?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade modal-modern" id="printOptionsModal" tabindex="-1">
  <div class="modal-dialog" style="max-width:400px;">
    <div class="modal-content">
      <form id="printOptionsForm">
        <div class="modal-header">
          <h5 class="modal-title"><i class="fas fa-print mr-2 text-muted"></i><?=$languageArray['print_options_code'][$language]?></h5>
          <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <div class="modal-body">
          <input type="hidden" id="printID" name="userID">
          <div class="form-group-modern">
            <label class="form-label-modern"><?=$languageArray['paper_size_code'][$language]?></label>
            <select class="form-control" id="paperSize" name="paperSize">
              <option value="A4">A4</option>
              <option value="A5">A5</option>
            </select>
          </div>
          <div class="form-group-modern" id="a4TemplateDiv">
            <label class="form-label-modern">A4 <?=$languageArray['template_code'][$language]?></label>
            <select class="form-control" id="a4Template" name="a4Template">
              <option value="A4"><?=$languageArray['default_code'][$language]?></option>
              <option value="A4Classic"><?=$languageArray['classic_code'][$language]?></option>
              <option value="A4Price"><?=$languageArray['price_code'][$language]?></option>
              <option value="A4PriceDetail"><?=$languageArray['price_detail_code'][$language]?></option>
            </select>
          </div>
          <div class="form-group-modern">
            <label class="form-label-modern"><?=$languageArray['print_with_photo_code'][$language]?></label>
            <select class="form-control" id="printWithPhoto" name="withPhoto">
              <option value="Y"><?=$languageArray['yes_code'][$language]?></option>
              <option value="N"><?=$languageArray['no_code'][$language]?></option>
            </select>
          </div>
          <div class="form-group-modern" id="withDetailsDiv" style="display:none;">
            <label class="form-label-modern"><?=$languageArray['with_details_code'][$language]?></label>
            <select class="form-control" id="printWithDetails" name="withDetails">
              <option value="N"><?=$languageArray['no_code'][$language]?></option>
              <option value="Y"><?=$languageArray['yes_code'][$language]?></option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-modern btn-modern-secondary" data-dismiss="modal"><?=$languageArray['cancel_code'][$language]?></button>
          <button type="submit" class="btn btn-modern btn-modern-primary"><i class="fas fa-print mr-1"></i><?=$languageArray['print_code'][$language]?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// Values
var netFromCalc = false; // variable to see where trigger nett weight from calculation or user input
var currency = "1";
var weightCount = 0;
var rejectCount = 0;
var weightOutCount = 0;
var basketRowCount = 0;
var weightDetailsLabel = '<?=$languageArray['weight_details_code'][$language]?>';
var weighInLabel = '<?=$languageArray['weigh_in_code'][$language] ?? 'Weigh In'?>';
var weighOutLabel = '<?=$languageArray['weigh_out_code'][$language] ?? 'Weigh Out'?>';
var defaultCurrencyId = '<?= $defaultCurrencyId ?>';
var currencyOptions = <?php
  $currencyOptionsHtml = '<option value="" selected disabled>' . htmlspecialchars($languageArray['select_currency_code'][$language] ?? 'Select Currency', ENT_QUOTES) . '</option>';
  while ($rowCurrency = mysqli_fetch_assoc($currency5)) {
    $currencyOptionsHtml .= '<option value="' . htmlspecialchars($rowCurrency['id']) . '" data-currency="' . htmlspecialchars($rowCurrency['currency']) . '">' . htmlspecialchars($rowCurrency['currency']) . '</option>';
  }
  echo json_encode($currencyOptionsHtml);
?>;
var supplierOptions = <?php
  $supplierOptionsHtml = '<option value="">Select Supplier</option>';
  while ($rowSupplier = mysqli_fetch_assoc($supplies3)) {
    $supplierOptionsHtml .= '<option value="' . htmlspecialchars($rowSupplier['id']) . '" data-currency="' . htmlspecialchars($rowSupplier['currency']) . '">' . htmlspecialchars($rowSupplier['supplier_name']) . '</option>';
  }
  echo json_encode($supplierOptionsHtml);
?>;
var allowPhoto = '<?=$allowPhoto?>';
var allowPrice = '<?=$allowPrice?>';
var userAllowPrice = '<?=$userAllowPrice?>';
var roundingMethod = <?=json_encode($roundingMethod)?>;
var showRoundedTotal = <?=json_encode($showRoundedTotal)?>;
var allowInvoice = '<?=$allowInvoice?>';
var allowPcsBasket = '<?=$allowPcsBasket?>';
var allowBasketTare = '<?=$allowBasketTare?>';
var userLocation = '<?=$userLocationId?>';
var columnSetup = <?=json_encode($columnSetup)?>;
var productsDataByType = [];

// Default column definitions in order: [key, data field, label, extra options]
var defaultColumns = [
  ['serial_no_code',          'serial_no',        '<?=$languageArray['serial_no_code'][$language]?>'],
  ['do_po_no_code',           'po_no',            '<?=$languageArray['do_po_no_code'][$language]?>'],
  ['location_code',           'location',         '<?=$languageArray['locations_code'][$language]?>'],
  ['sec_bill_no_code',        'security_bills',   '<?=$languageArray['sec_bill_no_code'][$language]?>'],
  ['start_time_code',         'start_time',       '<?=$languageArray['start_time_code'][$language]?>'],
  ['end_time_code',           'end_time',         '<?=$languageArray['end_time_code'][$language]?>'],
  ['parent_code',             'parent',           '<?=$languageArray['parent_code'][$language]?>'],
  ['customer_supplier_code',  'customer_supplier','<?=$languageArray['customer_supplier_code'][$language]?>'],
  ['vehicle_no_code',         'vehicle_no',       '<?=$languageArray['vehicle_no_code'][$language]?>'],
  ['driver_code',             'driver',           '<?=$languageArray['driver_code'][$language]?>'],
  ['total_item_code',         'total_item',       '<?=$languageArray['total_item_code'][$language]?>'],
  ['total_weight_code',       'total_weight',     '<?=$languageArray['total_weight_code'][$language]?>'],
  ['total_price_reject_code', (allowPrice == 'Y' && userAllowPrice == 'Y') ? 'total_price' : 'total_reject', (allowPrice == 'Y' && userAllowPrice == 'Y') ? '<?=$languageArray['total_price_code'][$language] ?? 'Total Price'?>' : '<?=$languageArray['total_reject_code'][$language]?>'],
  ['weighed_by_code',         'weighted_by',      '<?=$languageArray['weighed_by_code'][$language]?>'],
  ['checked_by_code',         'checked_by',       '<?=$languageArray['checked_by_code'][$language]?>'],
  ['modified_by_code',        'modified_by',      '<?=$languageArray['modified_by_code'][$language] ?? 'Modified By'?>']
  <?php if ($secRemarksExists) { ?>,['second_remarks_code', 'remarks2', '<?=$languageArray['second_remarks_code'][$language]?>']<?php } ?>
];

$(function () {
  $('#uomhidden').hide();
  var userRole = '<?=$role ?>';
  const today = new Date();
  const tomorrow = new Date(today);
  const yesterday = new Date(today);
  tomorrow.setDate(tomorrow.getDate() + 1);
  yesterday.setDate(yesterday.getDate() - 7);

  $('#fromDatePicker').datetimepicker({
    icons: { time: 'far fa-clock' },
    format: 'DD/MM/YYYY',
    defaultDate: today
  });

  $('#toDatePicker').datetimepicker({
    icons: { time: 'far fa-clock' },
    format: 'DD/MM/YYYY',
    defaultDate: today
  });

  $('#startTimePicker').datetimepicker({
    icons: { time: 'far fa-clock' },
    format: 'DD/MM/YYYY HH:mm'
  });

  $('#endTimePicker').datetimepicker({
    icons: { time: 'far fa-clock' },
    format: 'DD/MM/YYYY HH:mm'
  });

  $('.select2').each(function() {
    $(this).select2({
        allowClear: true,
        placeholder: <?=json_encode($languageArray['please_select_code'][$language] ?? 'Please Select')?>,
        // Conditionally set dropdownParent based on the element’s location
        dropdownParent: $(this).closest('.modal').length > 0 ? $('#extendModal .modal-content') : $(this).parent()
    });
  });

  // Build column toggle menu
  buildColumnToggleMenu();

  // Render Table
  renderTable();

  $('#filterSearch').on('click', function(){
    renderTable();
  });

  $('#selectAllRows').on('change', function() {
    $('#weightTable tbody .rowCheckbox').prop('checked', $(this).prop('checked'));
  });

  // Add event listener for opening and closing details on row click
  $('#weightTable tbody').on('click', 'tr', function (e) {
      var tr = $(this); // The row that was clicked
      var row = table.row(tr);

      // Exclude clicks on buttons, checkboxes, and form elements
      if ($(e.target).closest('td').hasClass('select-checkbox') || 
          $(e.target).closest('td').hasClass('action-button') ||
          $(e.target).is('select') || 
          $(e.target).is('input') ||
          $(e.target).is('button')) {
        return;
      }

      if (row.child.isShown()) {
          // This row is already open - close it
          row.child.hide();
          tr.removeClass('shown');
      } else {
          $.post('php/modules/wholesales/getWholesale.php', { userID: row.data().id}, function (data) {
            var obj = JSON.parse(data);
            if (obj.status === 'success') {
              obj.message.total_price = row.data().total_price; // formatted per currency, same as the list
              row.child(format(obj.message)).show();
              tr.addClass("shown");
              if(obj.message.weightDetails && obj.message.weightDetails.length > 0) {
                populateFilters(obj.message.id, obj.message.weightDetails);
              }
            }
          });
      }
  });

  $.validator.setDefaults({
    submitHandler: function () {
      if($('#extendModal').hasClass('show')){
        var vehicle = $('#extendModal').find('#vehicle').val();
        var otherVehicleNo = $('#extendModal').find('#otherVehicleNo').val();
        if((vehicle == 'OTHERS' || vehicle == 'UNKNOWN' || vehicle == 'UNKOWN NO') && !otherVehicleNo) {
          alert(<?=json_encode($languageArray['enter_vehicle_no_code'][$language] ?? 'Please enter the vehicle number')?>);
          return false;
        }
        // Validate weight detail rows
        var weightRowError = false;
        var nettWeightError = false;
        $('#weightDetailsTable tr').each(function() {
          var product = $(this).find('select[name*="[product]"]').val();
          var grade = $(this).find('select[name*="[grade_id]"]').val();
          var gross = parseFloat($(this).find('input[name*="[gross]"]').val());
          var nettWeight = parseFloat($(this).find('input[name*="[net]"]').val());
          if (!product || !grade || isNaN(gross) || gross <= 0) {
            weightRowError = true;
            openWeightRow($(this));
            return false;
          }
          if (nettWeight < 0) {
            nettWeightError = true;
            openWeightRow($(this));
            return false;
          }
        });

        if ($('#rejectDetailsTable tr').length > 0) {
          $('#rejectDetailsTable tr').each(function() {
            var nettWeight = parseFloat($(this).find('input[name*="[net]"]').val());
            if (nettWeight < 0) {
              nettWeightError = true;
              openWeightRow($(this));
              return false;
            }
          });
        }
        
        // PROCESSING: every Weigh In row needs a supplier, and Weigh Out needs rows
        var processingError = '';
        if ($('#extendModal').find('#status').val() == 'PROCESSING') {
          $('#weightDetailsTable tr').each(function() {
            if (!$(this).find('select[name$="[supplier]"]').val()) {
              processingError = 'Please select a supplier for every Weigh In row.';
              return false;
            }
          });
          if (!processingError && $('#weightOutDetailsTable tr').length == 0) {
            processingError = 'Please add at least one Weigh Out row.';
          }
          if (!processingError) {
            $('#weightOutDetailsTable tr').each(function() {
              var product = $(this).find('select[name*="[product]"]').val();
              var grade = $(this).find('select[name*="[grade_id]"]').val();
              var gross = parseFloat($(this).find('input[name*="[gross]"]').val());
              var nettWeight = parseFloat($(this).find('input[name*="[net]"]').val());
              if (!product || !grade || isNaN(gross) || gross <= 0) {
                processingError = 'Please fill in Product, Grade and Gross for all Weigh Out rows.';
                return false;
              }
              if (nettWeight < 0) {
                processingError = 'Weigh Out nett weight cannot be negative.';
                return false;
              }
            });
          }
        }

        if (weightRowError) {
          toastr["error"]("Please fill in Product, Grade and Gross for all weight detail rows.", "Validation Error:");
          return false;
        }
        if (processingError) {
          toastr["error"](processingError, "Validation Error:");
          return false;
        }
        if (nettWeightError) {
          toastr["error"]("Nett weight cannot be negative. Please check your gross and tare values.", "Validation Error:");
          return false;
        }
        if (allowBasketTare == 'Y' && !checkBasketRows()) {
          return false;
        }
        $('#spinnerLoading').show();
        var formData = new FormData($('#extendForm')[0]);
        $.ajax({
          url: 'php/modules/wholesales/wholesales.php',
          type: 'POST',
          data: formData,
          processData: false,
          contentType: false,
          success: function(data){
            var obj = JSON.parse(data); 
            if(obj.status === 'success'){
              $('#extendModal').modal('hide');
              toastr["success"](obj.message, "Success:");
              $('#weightTable').DataTable().ajax.reload();
            }
            else if(obj.status === 'failed'){
              toastr["error"](obj.message, "Failed:");
            }
            else{
              toastr["error"]("Something wrong when edit", "Failed:");
            }
            $('#spinnerLoading').hide();
          },
          error: function(){
            toastr["error"]("Something wrong when saving", "Failed:");
            $('#spinnerLoading').hide();
          }
        });
      }else if($('#cancelModal').hasClass('show')){
        $('#spinnerLoading').show();
        $.post('php/modules/wholesales/deleteWholesale.php', $('#cancelForm').serialize(), function(data){
          var obj = JSON.parse(data);

          if(obj.status === 'success'){
            $('#cancelModal').modal('hide');
            toastr["success"](obj.message, "Success:");
            $('#weightTable').DataTable().ajax.reload();
            
          }
          else if(obj.status === 'failed'){
            toastr["error"](obj.message, "Failed:");
          }
          else{
            toastr["error"]("Something wrong when delete", "Failed:");
          }
          $('#spinnerLoading').hide();
        });
      }else if ($('#printOptionsModal').hasClass('show')){
        var formData = $('#printOptionsForm').serialize();
        var selectedPaperSize = $('#paperSize').val();
        var multiPrintIds = $('#printOptionsForm').data('multiPrintIds');
        var singleId = $('#printID').val();
        
        // Validate we have something to print
        if ((!multiPrintIds || multiPrintIds.length === 0) && !singleId) {
          toastr["error"]("No record selected for printing", "Error:");
          return false;
        }
        
        $('#printOptionsModal').modal('hide');
        
        if (multiPrintIds && multiPrintIds.length > 1) {
          // Multi-print: process sequentially via iframes
          openMultiPrintPreview(multiPrintIds, formData, selectedPaperSize);
          $('#printOptionsForm').data('multiPrintIds', null); // Clear after use
        } else {
          // Single print
          var printId = multiPrintIds && multiPrintIds.length === 1 ? multiPrintIds[0] : singleId;
          formData += '&userID=' + printId;
          
          $.post('php/modules/wholesales/print.php', formData, function(data){
            var obj = JSON.parse(data);
            if(obj.status === 'success') {
              openPrintPreview(obj.message, selectedPaperSize);
            }
            else if(obj.status === 'failed'){
              toastr["error"](obj.message, "Failed:");
            }
            else{
              toastr["error"]("Something wrong when printing", "Failed:");
            }
          }).fail(function() {
            toastr["error"]("Failed to generate print document", "Failed:");
          });
          $('#printOptionsForm').data('multiPrintIds', null); // Clear after use
        }
      }
    }
  });

  $('#transactionStatusFilter').on('change', function () {
    var status = $(this).val();
    if(status == "DISPATCH" || status == 'STOCK-BAL'){
      $('#customerStatusDiv').show();
      $('#supplierStatusDiv').hide();
    }
    else{
      $('#customerStatusDiv').hide();
      $('#supplierStatusDiv').show();
    }
  });

  $('#category').on('change', function() {
    var selectedCategory = $(this).val();
    $('#weightDetailsTable select[name*="[product]"], #rejectDetailsTable select[name*="[product]"]').each(function() {
        var select = $(this);
        var currentVal = select.val();
        select.select2('destroy');
        
        if (!select.data('original-options')) {
            select.data('original-options', select.html());
        }
        select.html(select.data('original-options'));
        
        if (selectedCategory) {
            select.find('option').each(function() {
                if ($(this).val() && $(this).data('category') != selectedCategory) {
                    $(this).remove();
                }
            });
        }

        // Re-apply previously selected value if it still exists in the filtered options
        if (currentVal && select.find('option[value="' + currentVal + '"]').length) {
            select.val(currentVal);
        }
        
        select.select2({
            allowClear: true,
            placeholder: <?=json_encode($languageArray['please_select_code'][$language] ?? 'Please Select')?>,
            dropdownParent: $('#extendModal .modal-content'),
            width: '100%'
        });
    });
  });

  $('#extendModal').find('#status').on('change', function () {
    var status = $(this).val();
    if(status == 'PROCESSING'){
      toggleProcessingLayout(true);
      $('#extendModal').find('#customerDiv').hide();
      $('#extendModal').find('#customerOtherDiv').hide();
      $('#extendModal').find('#supplierDiv').hide();
      $('#extendModal').find('#supplierOtherDiv').hide();
      $('#extendModal').find('#securityBillDiv').show();
    }
    else if(status == "DISPATCH" || status == 'STOCK-BAL'){
      toggleProcessingLayout(false);
      $('#extendModal').find('#customerDiv').show();
      $('#extendModal').find('#supplierDiv').hide();
      $('#extendModal').find('#securityBillDiv').hide();
    }
    else{
      toggleProcessingLayout(false);
      $('#extendModal').find('#customerDiv').hide();
      $('#extendModal').find('#supplierDiv').show();
      $('#extendModal').find('#securityBillDiv').show();
    }

    $('#extendModal').find('#processingTypeDiv').toggle(status == 'PROCESSING');
    $('#extendModal').find('#processingType').prop('required', status == 'PROCESSING');
    
    $('#weightDetailsTable').find('select[id^="grade_id"]').trigger('change');
  });

  $('#extendModal').find('#customer').on('change', function () {
    var customer = $(this).val();
    if(customer == "OTHERS"){
      $('#extendModal').find('#customerOtherDiv').show();
    }
    else{
      $('#extendModal').find('#customerOtherDiv').hide();
    }

    var customerId = customer;
    var status = $('#extendModal').find('#status').val();

    // PROCESSING has no customer, so it must not reprice or recurrency any rows
    if (status == 'PROCESSING') {
      return;
    }

    if (allowPrice == 'Y' && userAllowPrice == 'Y' && customerId && status) {
      $('#weightDetailsTable tr.details').each(function() {
        $(this).find('select[id^="grade_id"]').trigger('change');
      });
      // Recalculate prices for all reject detail rows
      $('#rejectDetailsTable tr.details').each(function() {
        $(this).find('select[id^="grade"]').trigger('change');
      });
    }
    applyCustomerCurrency($(this).find('option:selected').data('currency'));
  });

  $('#extendModal').find('#supplier').on('change', function () {
    var supplier = $(this).val();
    if(supplier == "OTHERS"){
      $('#extendModal').find('#supplierOtherDiv').show();
    }
    else{
      $('#extendModal').find('#supplierOtherDiv').hide();
    }
    
    var status = $('#extendModal').find('#status').val();
    if (allowPrice == 'Y' && userAllowPrice == 'Y' && supplier && status) {
      // Recalculate prices for all weight detail rows
      $('#weightDetailsTable tr.details').each(function() {
        $(this).find('select[id^="grade_id"]').trigger('change');
      });
      // Recalculate prices for all reject detail rows
      $('#rejectDetailsTable tr.details').each(function() {
        $(this).find('select[id^="grade"]').trigger('change');
      });
    }
    applyCustomerCurrency($(this).find('option:selected').data('currency'));
  });

  $('#extendModal').find('#vehicle').on('change', function () {
    var vehicleNo = $(this).val();
    if(vehicleNo == "UNKOWN NO" || vehicleNo == "OTHERS" || vehicleNo == "UNKNOWN"){
      $('#extendModal').find('#vehicleNoOtherDiv').show();
    }
    else{
      $('#extendModal').find('#vehicleNoOtherDiv').hide();
    }
  });

  $('#extendModal').find('#driver').on('change', function () {
    var driver = $(this).val();
    if(driver == "UNKOWN NO" || driver == "OTHERS" || driver == "UNKNOWN"){
      $('#extendModal').find('#driverOtherDiv').show();
    }
    else{
      $('#extendModal').find('#driverOtherDiv').hide();
    }
  });

  $('#paperSize').on('change', function() {
    var val = $(this).val();
    $('#withDetailsDiv').toggle(val === 'A5');
    $('#a4TemplateDiv').toggle(val === 'A4');
  });

  $('#vehicleNoFilter').on('change', function () {
    var vehicleNo = $(this).val();
    if(vehicleNo == "UNKOWN NO" || vehicleNo == "OTHERS" || vehicleNo == "UNKNOWN"){
      $('#otherVehicleFilterDiv').show();
    }
    else{
      $('#otherVehicleFilterDiv').hide();
    }
  });

  $('#addRejectWeightBtn').on('click', function() {
    var idx = rejectCount++;
    var now = new Date();
    var currentTime = now.getHours().toString().padStart(2, '0') + ':' + 
                      now.getMinutes().toString().padStart(2, '0') + ':' + 
                      now.getSeconds().toString().padStart(2, '0');
    var row = `
      <tr class="details">
        <td class="wd-sel" style="text-align: center"></td>
        <td style="display:none">
          <input type="hidden" id="product${idx}" name="rejectDetails[${idx}][product]" value="35">
          <input type="hidden" id="product_desc${idx}" name="rejectDetails[${idx}][product_desc]" value="1REJ">
          <input type="hidden" id="pretare${idx}" name="rejectDetails[${idx}][pretare]" value="0.00">
          <input type="hidden" id="unit${idx}" name="rejectDetails[${idx}][unit]" value="Kg">
          <input type="hidden" id="package${idx}" name="rejectDetails[${idx}][package]" value="">
          <input type="hidden" id="fixedfloat${idx}" name="rejectDetails[${idx}][fixedfloat]" value="">
          <input type="hidden" id="isedit${idx}" name="rejectDetails[${idx}][isedit]" value="N">
          <input type="hidden" id="reject${idx}" name="rejectDetails[${idx}][reject]" value="0.00">
          <input type="hidden" id="isRejected${idx}" name="rejectDetails[${idx}][isRejected]" value="YES">
          <input type="hidden" id="product_name${idx}" name="rejectDetails[${idx}][product_name]" value="REJECT (拒收)">
          <input type="hidden" id="grade${idx}" name="rejectDetails[${idx}][grade]" value="REJ">
        </td>
        <td class="wd-product" data-label="<?=$languageArray['product_code'][$language]?>"><input type="text" class="form-control" value="REJECT (拒收)" readonly></td>
        <td class="wd-grade" data-label="<?=$languageArray['grade_code'][$language]?>"><input type="text" class="form-control" value="REJ" readonly></td>
        <td class="wd-gross" data-label="<?=$languageArray['gross_code'][$language]?>"><input type="number" class="form-control" id="gross${idx}" name="rejectDetails[${idx}][gross]" step="0.01" value="0.00"></td>
        <td class="wd-tare" data-label="<?=$languageArray['tare_code'][$language]?>"><input type="number" class="form-control" id="tare${idx}" name="rejectDetails[${idx}][tare]" step="0.01" value="0.00"></td>
        <td class="wd-net" data-label="<?=$languageArray['net_code'][$language]?>"><input type="number" class="form-control" id="net${idx}" name="rejectDetails[${idx}][net]" step="0.01" value="0.00" readonly></td>
        <td class="wd-currency" data-label="<?=$languageArray['currency_code'][$language]?>" ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '' : 'style="display:none"'}>
          <select class="form-control select2" id="currency${idx}" name="rejectDetails[${idx}][currency]" ${allowPrice == 'Y' && userAllowPrice == 'Y' ? 'required' : ''}>
            <option value="" selected disabled><?=htmlspecialchars($languageArray['select_currency_code'][$language] ?? 'Select Currency', ENT_QUOTES)?></option>
            <?php while($rowCurrency=mysqli_fetch_assoc($currency2)){ ?>
              <option value="<?=$rowCurrency['id'] ?>" data-currency="<?=$rowCurrency['currency'] ?>"><?=$rowCurrency['currency'] ?></option>
            <?php } ?>
          </select>
        </td>
        <td class="wd-price" data-label="<?=$languageArray['price_code'][$language]?>" ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '' : 'style="display:none"'}>
          <input type="number" class="form-control" id="price${idx}" name="rejectDetails[${idx}][price]" step="0.01" value="0.00" readonly>
        </td>
        <td class="wd-before" data-label="<?=$languageArray['before_disc_code'][$language] ?? 'Before Disc'?>" ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '' : 'style="display:none"'}>
          <input type="number" class="form-control" id="before_discount${idx}" name="rejectDetails[${idx}][before_discount]" step="0.01" value="0.00" readonly>
        </td>
        <td class="wd-discount" data-label="<?=$languageArray['discount_code'][$language] ?? 'Discount'?>" ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '' : 'style="display:none"'}>
          <div class="input-group">
            <select class="form-control" id="discount_type${idx}" name="rejectDetails[${idx}][discount_type]" style="max-width:60px;">
              <option value="fixed">Fix</option>
              <option value="percent">%</option>
            </select>
            <input type="number" class="form-control" id="discount${idx}" name="rejectDetails[${idx}][discount]" step="0.01" value="0.00">
          </div>
        </td>
        <td class="wd-total" data-label="<?=$languageArray['total_code'][$language]?>" ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '' : 'style="display:none"'}>
          <input type="number" class="form-control" id="total${idx}" name="rejectDetails[${idx}][total]" step="0.01" value="0.00" readonly>
        </td>
        <td class="wd-time" data-label="<?=$languageArray['time_code'][$language]?>">
          <input type="time" class="form-control" id="time${idx}" name="rejectDetails[${idx}][time]" value="${currentTime}"/>
        </td>
        <td class="wd-photo" ${allowPhoto == 'Y' ? '' : 'style="display:none"'}>
          <input type="hidden" id="photo${idx}" name="rejectDetails[${idx}][photoPath]" value="">
          <input type="file" name="rejectPhotoFiles[${idx}]" id="rejectPhotoFile${idx}" accept=".png,.jpg,.jpeg" style="display:none">
          <button type="button" class="btn btn-modern btn-modern-secondary btn-sm" title="<?=htmlspecialchars($languageArray['capture_photo_code'][$language] ?? 'Capture photo', ENT_QUOTES)?>" aria-label="<?=htmlspecialchars($languageArray['capture_photo_code'][$language] ?? 'Capture photo', ENT_QUOTES)?>" onclick="$('#rejectPhotoFile${idx}').click()"><i class="fas fa-camera"></i></button>
          <span id="rejectPhotoStatus${idx}"></span>
        </td>
        <td class="wd-actions">
          <button type="button" class="btn btn-modern btn-modern-success btn-sm" onclick="acceptRow(this)"><i class="fas fa-check"></i></button>
          <button type="button" class="btn btn-modern btn-modern-danger btn-sm" onclick="removeRejectDetail(this)"><i class="fas fa-trash"></i></button>
        </td>
      </tr>
    `;
    $('#rejectDetailsTable').append(row);

    var newRow = $('#rejectDetailsTable tr:last');
    addWeightRowChrome(newRow);
    openWeightRow(newRow);
    newRow.find('.select2').each(function() {
      $(this).select2({
        allowClear: true,
        placeholder: <?=json_encode($languageArray['please_select_code'][$language] ?? 'Please Select')?>,
        dropdownParent: $('#extendModal .modal-content'),
        width: '100%'
      });
    });

    var status = $('#extendModal').find('#status').val();
    var currencyId = status === 'RECEIVING' || status === 'INCOMING'
      ? $('#extendModal').find('#supplier option:selected').data('currency')
      : $('#extendModal').find('#customer option:selected').data('currency');
    if (!currencyId) currencyId = '<?= $defaultCurrencyId ?>';
    if (currencyId) {
      $(`#rejectDetailsTable`).find(`select[name="rejectDetails[${idx}][currency]"]`).val(currencyId).trigger('change');
    }
    refreshWeightSummary(newRow);
  });

  $('#addWeightBtn').on('click', function() {
    var idx = weightCount++;
    var rowNum = $('#weightDetailsTable tr').length + 1;
    var now = new Date();
    var currentTime = now.getHours().toString().padStart(2, '0') + ':' + 
                      now.getMinutes().toString().padStart(2, '0') + ':' + 
                      now.getSeconds().toString().padStart(2, '0');
    var row = `
      <tr class="details">
        <td class="wd-sel" style="text-align: center"><input type="checkbox" id="weightCheckbox${idx}"></td>
        <td style="display:none">
          <input type="hidden" id="product_name${idx}" name="weightDetails[${idx}][product_name]" value="">
          <input type="hidden" id="product_desc${idx}" name="weightDetails[${idx}][product_desc]" value="">
          <input type="hidden" id="pretare${idx}" name="weightDetails[${idx}][pretare]" value="0.00">
          <input type="hidden" id="unit${idx}" name="weightDetails[${idx}][unit]" value="Kg">
          <input type="hidden" id="package${idx}" name="weightDetails[${idx}][package]" value="">
          <input type="hidden" id="fixedfloat${idx}" name="weightDetails[${idx}][fixedfloat]" value="">
          <input type="hidden" id="isedit${idx}" name="weightDetails[${idx}][isedit]" value="N">
          <input type="hidden" id="reject${idx}" name="weightDetails[${idx}][reject]" value="0.00">
          <input type="hidden" id="isRejected${idx}" name="weightDetails[${idx}][isRejected]" value="NO">
          <input type="hidden" id="grade${idx}" name="weightDetails[${idx}][grade]" value="">
        </td>
        <td class="wd-product" data-label="<?=$languageArray['product_code'][$language]?>">
          <select class="form-control select2" id="product${idx}" name="weightDetails[${idx}][product]" required>
            ${buildProductOptions()}
          </select>
        </td>
        <td class="wd-grade" data-label="<?=$languageArray['grade_code'][$language]?>">
          <select class="form-control select2" id="grade_id${idx}" name="weightDetails[${idx}][grade_id]" required>
            <option value="" selected disabled><?=htmlspecialchars($languageArray['select_grade_code'][$language] ?? 'Select Grade', ENT_QUOTES)?></option>
          </select>
        </td>
        <td class="wd-gross" data-label="<?=$languageArray['gross_code'][$language]?>"><input type="number" class="form-control" id="gross${idx}" name="weightDetails[${idx}][gross]" step="0.01" value="0.00" required min="0.01"></td>
        <td class="wd-tare" data-label="<?=$languageArray['tare_code'][$language]?>"><input type="number" class="form-control" id="tare${idx}" name="weightDetails[${idx}][tare]" step="0.01" value="0.00"></td>
        <td class="wd-net" data-label="<?=$languageArray['net_code'][$language]?>"><input type="number" class="form-control" id="net${idx}" name="weightDetails[${idx}][net]" step="0.01" value="0.00"></td>
        <td class="wd-pcs" data-label="<?=$languageArray['pcs_basket_code'][$language] ?? 'Pcs/Basket'?>" ${allowPcsBasket == 'Y' ? '' : 'style="display:none"'}>
          <input type="number" class="form-control" id="no_basket${idx}" name="weightDetails[${idx}][no_basket]" step="1" min="0" value="0">
        </td>
        <td class="wd-currency" data-label="<?=$languageArray['currency_code'][$language]?>" ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '' : 'style="display:none"'}>
          <select class="form-control select2" id="currency${idx}" name="weightDetails[${idx}][currency]" ${allowPrice == 'Y' ? 'required' : ''}>
            <option value="" selected disabled><?=htmlspecialchars($languageArray['select_currency_code'][$language] ?? 'Select Currency', ENT_QUOTES)?></option>
            <?php while($rowCurrency=mysqli_fetch_assoc($currency)){ ?>
              <option value="<?=$rowCurrency['id'] ?>" data-currency="<?=$rowCurrency['currency'] ?>"><?=$rowCurrency['currency'] ?></option>
            <?php } ?>
          </select>
        </td>
        <td class="wd-price" data-label="<?=$languageArray['price_code'][$language]?>" ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '' : 'style="display:none"'}>
          <input type="number" class="form-control" id="price${idx}" name="weightDetails[${idx}][price]" step="0.01" value="0.00">
        </td>
        <td class="wd-before" data-label="<?=$languageArray['before_disc_code'][$language] ?? 'Before Disc'?>" ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '' : 'style="display:none"'}>
          <input type="number" class="form-control" id="before_discount${idx}" name="weightDetails[${idx}][before_discount]" step="0.01" value="0.00" readonly>
        </td>
        <td class="wd-discount" data-label="<?=$languageArray['discount_code'][$language] ?? 'Discount'?>" ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '' : 'style="display:none"'}>
          <div class="input-group">
            <select class="form-control" id="discount_type${idx}" name="weightDetails[${idx}][discount_type]" style="max-width:60px;">
              <option value="fixed">Fix</option>
              <option value="percent">%</option>
            </select>
            <input type="number" class="form-control" id="discount${idx}" name="weightDetails[${idx}][discount]" step="0.01" value="0.00">
          </div>
        </td>
        <td class="wd-total" data-label="<?=$languageArray['total_code'][$language]?>" ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '' : 'style="display:none"'}>
          <input type="number" class="form-control" id="total${idx}" name="weightDetails[${idx}][total]" step="0.01" value="0.00" readonly>
        </td>
        <td class="wd-time" data-label="<?=$languageArray['time_code'][$language]?>">
          <input type="time" class="form-control" id="time${idx}" name="weightDetails[${idx}][time]" value="${currentTime}"/>
        </td>
        <td class="wd-photo" ${allowPhoto == 'Y' ? '' : 'style="display:none"'}>
          <input type="hidden" id="photo${idx}" name="weightDetails[${idx}][photoPath]" value="">
          <input type="file" name="photoFiles[${idx}]" id="photoFile${idx}" accept=".png,.jpg,.jpeg" style="display:none">
          <button type="button" class="btn btn-modern btn-modern-secondary btn-sm" title="<?=htmlspecialchars($languageArray['capture_photo_code'][$language] ?? 'Capture photo', ENT_QUOTES)?>" aria-label="<?=htmlspecialchars($languageArray['capture_photo_code'][$language] ?? 'Capture photo', ENT_QUOTES)?>" onclick="$('#photoFile${idx}').click()"><i class="fas fa-camera"></i></button>
          <span id="photoStatus${idx}"></span>
        </td>
        <td class="wd-actions">
          <button type="button" class="btn btn-modern btn-modern-warning btn-sm" onclick="rejectRow(this)"><i class="fas fa-times"></i></button>
          <button type="button" class="btn btn-modern btn-modern-danger btn-sm" onclick="removeWeightDetail(this)"><i class="fas fa-trash"></i></button>
        </td>
      </tr>
    `;
    $('#weightDetailsTable').append(row);

    // Initialize Select2 for the newly added row's select elements
    var newRow = $('#weightDetailsTable tr:last');
    addRowSupplierCell(newRow, '', false);
    addWeightRowChrome(newRow);
    openWeightRow(newRow);
    newRow.find('.select2').each(function() {
      $(this).select2({
        allowClear: true,
        placeholder: <?=json_encode($languageArray['please_select_code'][$language] ?? 'Please Select')?>,
        dropdownParent: $('#extendModal .modal-content'),
        width: '100%'
      });
    });

    var status = $('#extendModal').find('#status').val();
    var currencyId = status === 'RECEIVING' || status === 'INCOMING' || status === 'PROCESSING'
      ? $('#extendModal').find('#supplier option:selected').data('currency')
      : $('#extendModal').find('#customer option:selected').data('currency');
    if (!currencyId) currencyId = '<?= $defaultCurrencyId ?>';
    if (currencyId) {
      $(`#weightDetailsTable`).find(`select[name="weightDetails[${idx}][currency]"]`).val(currencyId).trigger('change');
    }
    refreshWeightSummary(newRow);
  });

  $('#weightDetailsTable, #rejectDetailsTable').on('input change', 'input, select', function() {
    refreshWeightSummary($(this).closest('tr'));
  });

  $('#weightDetailsTable, #rejectDetailsTable').on('click', '.wd-disc-toggle .btn', function() {
    $(this).closest('td').find('select[name$="[discount_type]"]').val($(this).attr('data-value')).trigger('change');
  });

  $('#weightDetailsTable, #rejectDetailsTable').on('click', 'td.wd-summary', function() {
    openWeightRow($(this).closest('tr'));
  });

  // PROCESSING: a Weigh In row's supplier sets its currency and price
  $('#weightDetailsTable').on('change', 'select[name$="[supplier]"]', function() {
    var row = $(this).closest('tr');
    var currencyId = $(this).find('option:selected').data('currency');
    if (currencyId) {
      row.find('select[name*="[currency]"]').val(currencyId).trigger('change');
    } else {
      row.find('select[id^="grade_id"]').trigger('change');
    }
  });

  $('#addWeightOutBtn').on('click', function() {
    addWeightOutRow(null);
  });

  $('#weightDetailsTable, #weightOutDetailsTable').on('change', 'select[name*="[product]"]', function() {
    var row = $(this).closest('tr');
    var productId = $(this).val();
    var productName = $(this).find('option:selected').data('name');
    row.find('input[name*="[product_name]"]').val(productName);
    row.find('input[name*="[product_desc]"]').val(productName);
    
    // Build grade options from productsDataByType
    var gradeSelect = row.find('select[name*="[grade_id]"]');
    gradeSelect.select2('destroy');
    gradeSelect.html(buildGradeOptions(productId));
    gradeSelect.select2({
      allowClear: true,
      placeholder: <?=json_encode($languageArray['please_select_code'][$language] ?? 'Please Select')?>,
      dropdownParent: $('#extendModal .modal-content'),
      width: '100%'
    });
  });

  $('#weightDetailsTable, #weightOutDetailsTable').on('change', 'select[id^="grade_id"]', function() {
    var gradeId = $(this).val();
    var gradeName = $(this).find('option:selected').data('name');
    var productId = $(this).closest('tr').find('select[id^="product"]').val();
    var pricing = getPricingContext($(this).closest('tr'));
    $(this).closest('tr').find('input[name*="[grade]"]').val(gradeName);

    if (allowPrice == 'Y' && userAllowPrice == 'Y' && productId && pricing.status){
      calculatePrice(productId, pricing.status, pricing.partyId, gradeId, $(this), undefined, true);
    }
  });

  $('#weightDetailsTable, #weightOutDetailsTable').on('change', 'select[name*="[currency]"]', function() {
    var row = $(this).closest('tr');
    var productId = row.find('select[id^="product"]').val();
    var gradeId = row.find('select[id^="grade_id"]').val();
    var pricing = getPricingContext(row);

    if (allowPrice == 'Y' && userAllowPrice == 'Y' && productId && pricing.status){
      calculatePrice(productId, pricing.status, pricing.partyId, gradeId, $(this), undefined, true);
    }
  });

  $('#weightDetailsTable, #weightOutDetailsTable').on('change', 'input[id^="gross"]', function(){
    // Retrieve the input's attributes
    var gross = parseFloat($(this).val());
    var tare = parseFloat($(this).closest('tr').find('input[id^="tare"]').val());
    var nettWeight = gross - tare;

    if (nettWeight < 0){
      // $(this).val(0);
      alert("Nett Weight cannot be negative value");
      // return;
    }

    netFromCalc = true;
    $(this).closest('tr').find('input[id^="net"]').val(nettWeight.toFixed(2)).trigger("change");
    netFromCalc = false;
  });

  $('#weightDetailsTable, #weightOutDetailsTable').on('change', 'input[id^="tare"]', function(){
    // Retrieve the input's attributes
    var gross = parseFloat($(this).closest('tr').find('input[id^="gross"]').val());
    var tare = parseFloat($(this).val());
    var nettWeight = gross - tare;

    if (nettWeight < 0){
      // $(this).val(0);
      alert("Nett Weight cannot be negative value");
      // return;
    }
    
    netFromCalc = true;
    $(this).closest('tr').find('input[id^="net"]').val(nettWeight.toFixed(2)).trigger("change");
    netFromCalc = false;
  });

  $('#weightDetailsTable, #weightOutDetailsTable').on('change', 'input[id^="net"]', function(){
    if (!netFromCalc) {
      var nett = parseFloat($(this).val()) || 0;
      var tare = parseFloat($(this).closest('tr').find('input[id^="tare"]').val()) || 0;
      var gross = nett + tare;

      if (isNaN(gross) || gross < 0) {
        alert("Gross Weight cannot be negative or invalid value");
        gross = 0;
      }

      $(this).closest('tr').find('input[id^="gross"]').val(gross.toFixed(2));
    }

    var totalGross = 0;
    var totalTare = 0;
    var totalNet = 0;
    var totalPrice = 0;
    var totalBasket = 0;

    $('#weightDetailsTable tr').each(function() {
      totalGross += parseFloat($(this).find('input[name*="[gross]"]').val() || 0);
      totalTare += parseFloat($(this).find('input[name*="[tare]"]').val() || 0);
      totalNet += parseFloat($(this).find('input[name*="[net]"]').val() || 0);
    });

    $('#totalWeightGross').text(totalGross.toFixed(2));
    $('#totalWeightTare').text(totalTare.toFixed(2));
    $('#totalWeightNet').text(totalNet.toFixed(2));

    $('#weightDetailsTable tr').each(function() {
      totalBasket += parseInt($(this).find('input[name*="[no_basket]"]').val() || 0);
    });
    $('#totalWeightBasket').text(totalBasket);
    updateTotals();

    $(this).closest('tr').find('input[id^="price"]').trigger("blur");
  });

  $('#weightDetailsTable, #weightOutDetailsTable').on('blur', 'input[id^="price"]', function(){
    var row = $(this).closest('tr');
    var price = parseFloat($(this).val());
    var productId = row.find('select[id^="product"]').val();
    var gradeId = row.find('select[id^="grade"]').val();
    var pricing = getPricingContext(row);

    if (productId && pricing.status) {
      calculatePrice(productId, pricing.status, pricing.partyId, gradeId, $(this), price);
    }
  });

  $('#weightDetailsTable, #weightOutDetailsTable').on('change', 'input[name*="[total]"]', function() {
    updateTotals();
  });

  $('#weightDetailsTable, #weightOutDetailsTable').on('change input', 'input[name*="[no_basket]"]', function() {
    var totalBasket = 0;
    $('#weightDetailsTable tr').each(function() {
      totalBasket += parseInt($(this).find('input[name*="[no_basket]"]').val() || 0);
    });
    $('#totalWeightBasket').text(totalBasket);
    updateTotals();
  });

  $('#rejectDetailsTable').on('change', 'select[name*="[product_name]"]', function() {
    var row = $(this).closest('tr');
    var productName = $(this).val();
    var productId = $(this).find('option:selected').data('id');
    row.find('input[name*="[product]"]').val(productId);
    row.find('input[name*="[product_desc]"]').val(productName);
    
    // Filter grades by selected product
    var gradeSelect = row.find('select[name*="[grade]"]');
    var currentGrade = gradeSelect.val();
    var currentGradeId = gradeSelect.find(':selected').data('id');

    // Destroy Select2 before modifying options
    gradeSelect.select2('destroy');
    
    // Store all original options if not already stored
    if (!gradeSelect.data('original-options')) {
      gradeSelect.data('original-options', gradeSelect.html());
    }
    
    // Reset to original options
    gradeSelect.html(gradeSelect.data('original-options'));
    
    if(productName) {
      // Remove options that don't match the selected product
      gradeSelect.find('option').each(function() {
        var gradeProduct = $(this).attr('data-product');
        if(gradeProduct && gradeProduct !== productName) {
          $(this).remove();
        }
      });
    }
    
    // Recreate Select2
    gradeSelect.select2({
      allowClear: true,
      placeholder: <?=json_encode($languageArray['please_select_code'][$language] ?? 'Please Select')?>,
      dropdownParent: $('#extendModal .modal-content'),
      width: '100%'
    });
    
    gradeSelect.val(currentGrade).trigger('change');
  });

  $('#rejectDetailsTable').on('change', 'select[id^="grade"]', function() {
    var grade = $(this).find(':selected').data('id');
    var productId = $(this).closest('tr').find('select[id^="product"]').find(':selected').data('id');
    var customerId = $('#extendModal').find('#customer').val();
    var supplierId = $('#extendModal').find('#supplier').val();
    var status = $('#extendModal').find('#status').val();

    if (allowPrice == 'Y' && userAllowPrice == 'Y' && productId && status){
      if (status == 'RECEIVING' || status == 'INCOMING'){
        calculatePrice(productId, status, supplierId, grade, $(this), undefined, true);
      }else{
        calculatePrice(productId, status, customerId, grade, $(this), undefined, true);
      }
    }
  });

  $('#rejectDetailsTable').on('change', 'select[name*="[currency]"]', function() {
    var row = $(this).closest('tr');
    var productId = row.find('select[id^="product"]').find(':selected').data('id');
    var gradeId = row.find('select[id^="grade"]').find(':selected').data('id');
    var customerId = $('#extendModal').find('#customer').val();
    var supplierId = $('#extendModal').find('#supplier').val();
    var status = $('#extendModal').find('#status').val();

    if (allowPrice == 'Y' && userAllowPrice == 'Y' && productId && status){
      if (status == 'RECEIVING' || status == 'INCOMING'){
        calculatePrice(productId, status, supplierId, gradeId, $(this), undefined, true);
      }else{
        calculatePrice(productId, status, customerId, gradeId, $(this), undefined, true);
      }
    }
  });

  $("#rejectDetailsTable").on('change', 'input[id^="gross"]', function(){
    var gross = parseFloat($(this).val());
    var tare = parseFloat($(this).closest('tr').find('input[id^="tare"]').val());
    var nettWeight = gross - tare;

    if (nettWeight < 0){
      // $(this).val(0);
      alert("Nett Weight cannot be negative value");
      // return;
    }

    $(this).closest('tr').find('input[id^="net"]').val(nettWeight.toFixed(2)).trigger("change");
  });

  $("#rejectDetailsTable").on('change', 'input[id^="tare"]', function(){
    var gross = parseFloat($(this).closest('tr').find('input[id^="gross"]').val());
    var tare = parseFloat($(this).val());
    var nettWeight = gross - tare;

    if (nettWeight < 0){
      // $(this).val(0);
      alert("Nett Weight cannot be negative value");
      // return;
    }
    
    $(this).closest('tr').find('input[id^="net"]').val(nettWeight.toFixed(2)).trigger("change");
  });

  $("#rejectDetailsTable").on('change', 'input[id^="net"]', function(){
    var totalGross = 0, totalTare = 0, totalNet = 0;
    $('#rejectDetailsTable tr').each(function() {
      totalGross += parseFloat($(this).find('input[name*="[gross]"]').val() || 0);
      totalTare += parseFloat($(this).find('input[name*="[tare]"]').val() || 0);
      totalNet += parseFloat($(this).find('input[name*="[net]"]').val() || 0);
    });
    $('#totalRejectGross').text(totalGross.toFixed(2));
    $('#totalRejectTare').text(totalTare.toFixed(2));
    $('#totalRejectNet').text(totalNet.toFixed(2));

    $(this).closest('tr').find('input[id^="price"]').trigger("change");
  });

  $("#rejectDetailsTable").on('change', 'input[id^="price"]', function(){
    var row = $(this).closest('tr');
    var price = parseFloat($(this).val());
    var pricingType = row.find('input[id^="fixedfloat"]').val();
    var net = parseFloat(row.find('input[id^="net"]').val());
    var beforeDiscount = 0;

    if (pricingType == 'Float'){
      beforeDiscount = price * net;
    }else{
      beforeDiscount = price;
    }

    row.find('input[id^="before_discount"]').val(beforeDiscount.toFixed(2));
    var discountType = row.find('select[id^="discount_type"]').val();
    var discount = parseFloat(row.find('input[id^="discount"]').val()) || 0;
    var total = discountType === 'percent' ? beforeDiscount - (beforeDiscount * discount / 100) : beforeDiscount - discount;
    if (total < 0) total = 0;
    row.find('input[name*="[total]"]').val(total.toFixed(2)).trigger("change");
  });

  $('#rejectDetailsTable').on('change', 'input[name*="[total]"]', function() {
    updateTotals();
  });

  $('#weightDetailsTable, #rejectDetailsTable, #weightOutDetailsTable').on('change', 'input[id^="discount"], select[id^="discount_type"]', function() {
    var row = $(this).closest('tr');
    var beforeDiscount = parseFloat(row.find('input[id^="before_discount"]').val()) || 0;
    var discountType = row.find('select[id^="discount_type"]').val();
    var discount = parseFloat(row.find('input[id^="discount"]').val()) || 0;
    var total = discountType === 'percent' ? beforeDiscount - (beforeDiscount * discount / 100) : beforeDiscount - discount;
    if (total < 0) total = 0;
    row.find('input[name*="[total]"]').val(total.toFixed(2)).trigger('change');
  });

  // Show tick when file is selected
  $('#extendForm').on('change', 'input[type="file"]', function() {
    var statusSpan = $(this).siblings('span[id$="Status"], span[id*="photoStatus"], span[id*="PhotoStatus"]');
    if (this.files && this.files[0]) {
      statusSpan.html('<i class="fas fa-check-circle text-success"></i>');
    } else {
      statusSpan.html('');
    }
  });

  $('#bulkUnitPrice').on('input', function() {
    var price = parseFloat($(this).val());
    if (isNaN(price)) return;
    $('#weightDetailsTable input[type="checkbox"]:checked').each(function() {
      $(this).closest('tr').find('input[id^="price"]').val(price.toFixed(2)).trigger('change');
    });
  });

  $('#selectAllWeightCheckbox').on('change', function() {
    var checkboxes = $('#weightDetailsTable input[type="checkbox"]');
    checkboxes.prop('checked', $(this).prop('checked')).trigger('change');
  });

  $('#addBasketBtn').on('click', function() {
    addBasketRow();
    updateBasketTotals();
  });

  $('#basketDetailsTable').on('input change', 'input', updateBasketTotals);

  // Apply average weight to all tare fields
  $('#applyTareBtn').on('click', function() {
    if (!checkBasketRows()) {
      return;
    }
    var avgWeight = parseFloat($('#avgBasketWeight').val()) || 0;
    if (avgWeight <= 0) {
      toastr["warning"]("<?=$languageArray['please_calculate_average_first_code'][$language] ?? 'Please calculate average weight first'?>", "Warning:");
      return;
    }
    if (!confirm("<?=$languageArray['apply_tare_confirm_code'][$language] ?? 'This will replace all tare values in the weight details table. Are you sure?'?>")) {
      return;
    }
    $('#weightDetailsTable tr.details').each(function() {
      $(this).find('input[id^="tare"]').val(avgWeight.toFixed(2)).trigger('change');
    });
    toastr["success"]("<?=$languageArray['tare_applied_success_code'][$language] ?? 'Average weight applied to all tare fields'?>", "Success:");
  });
});

// ============================================================================
// DATATABLE CONFIGURATION
// ============================================================================

function buildColumnToggleMenu() {
  var menu = $('#columnToggleMenu');
  menu.empty();
  var ordered = buildColumnDefs();
  ordered.forEach(function(item) {
    var label = item.col[2];
    var dataField = item.col[1];
    menu.append(
      '<div class="form-check">' +
        '<input class="form-check-input column-toggle" type="checkbox" data-field="' + dataField + '"' + (item.visible ? ' checked' : '') + '>' +
        '<label class="form-check-label">' + label + '</label>' +
      '</div>'
    );
  });
  menu.on('click', function(e) { e.stopPropagation(); });
  menu.on('change', '.column-toggle', function() {
    var field = $(this).data('field');
    var visible = $(this).is(':checked');
    var dt = $('#weightTable').DataTable();
    dt.columns().every(function() {
      if (this.dataSrc() === field) { this.visible(visible); }
    });
  });
}

function renderTable() {
  var fromDateI = $('#fromDate').val();
  var toDateI = $('#toDate').val();
  var transactionStatusI = $('#transactionStatusFilter').val();
  var statusI = $('#statusFilter').val();
  var productI = $('#productFilter').val() || '';
  var categoryI = $('#categoryFilter').val() || '';
  var customerNoI = $('#customerNoFilter').val() || '';
  var supplierNoI = $('#supplierNoFilter').val() || '';
  var vehicleNoI = $('#vehicleNoFilter').val() || '';
  var otherVehicleNoI = $('#otherVehicleNoFilter').val() || '';
  var checkedByI = $('#checkedByFilter').val() || '';
  var weightedByI = $('#weightByFilter').val() || '';
  var locationI = $('#locationFilter').val() || '';
  var indicatorI = $('#indicatorFilter').val() || '';

  // Destroy the old Datatable if exists
  if ($.fn.DataTable.isDataTable('#weightTable')) {
    $('#weightTable').DataTable().clear().destroy();
  }

  $('#resultsTitle').text($('#transactionStatusFilter option:selected').text());

  // Create new Datatable
  table = $('#weightTable').DataTable({
    "responsive": true,
    "autoWidth": false,
    'processing': true,
    'serverSide': true,
    'serverMethod': 'post',
    'searching': true,
    'order': [[0, 'asc']],
    'language': {
      'emptyTable': '<div class="datatable-empty-state"><div class="empty-icon"><i class="fas fa-inbox"></i></div><div class="empty-title"><?=$languageArray['no_records_found_code'][$language] ?? 'No Records Found'?></div><div class="empty-message"><?=$languageArray['no_records_message_code'][$language] ?? 'Try adjusting your search or filter criteria'?></div></div>',
      'zeroRecords': '<div class="datatable-empty-state"><div class="empty-icon"><i class="fas fa-search"></i></div><div class="empty-title"><?=$languageArray['no_matching_records_code'][$language] ?? 'No Matching Records'?></div><div class="empty-message"><?=$languageArray['no_matching_message_code'][$language] ?? 'No results match your current filters. Try different criteria.'?></div></div>'
    },
    'drawCallback': function(settings) {
    },
    'ajax': {
      'url': 'php/modules/wholesales/filterWholesale.php',
      'data': {
        fromDate: fromDateI,
        toDate: toDateI,
        transactionStatus: transactionStatusI,
        status: statusI,
        product: productI,
        category: categoryI,
        customer: customerNoI,
        supplier: supplierNoI,
        vehicle: vehicleNoI,
        otherVehicle: otherVehicleNoI,
        checkedBy: checkedByI,
        weightedBy: weightedByI,
        location: locationI,
        indicator: indicatorI
      }
    },
    'columns': getTableColumns()
  });
}

function buildColumnDefs() {
  var colMap = {};
  defaultColumns.forEach(function(col) { colMap[col[0]] = col; });

  var ordered = (columnSetup && columnSetup.length > 0)
    ? columnSetup.filter(function(s) { return colMap[s.key]; }).map(function(s) {
        return { col: colMap[s.key], visible: s.visible !== false };
      })
    : defaultColumns.map(function(col) { return { col: col, visible: true }; });

  return ordered;
}

function getTableColumns() {
  var ordered = buildColumnDefs();
  var cols = [
    {
      data: 'id', orderable: false, class: 'select-checkbox', responsivePriority: 1,
      render: function(data, type, row) {
        return '<input type="checkbox" class="rowCheckbox" value="'+data+'">';
      }
    }
  ];
  ordered.forEach(function(item) {
    var field = item.col[1];
    var className = '';
    if (field.indexOf('total_') === 0) className = 'text-right text-nowrap';
    else if (['serial_no', 'start_time', 'end_time'].indexOf(field) !== -1) className = 'text-nowrap';
    if (field === 'total_weight') className += ' net-figure';
    cols.push({ data: field, visible: item.visible, className: className, responsivePriority: field === 'total_weight' ? 2 : 10000 }); // 10000 = plugin default
  });
  cols.push({
    data: 'id', class: 'action-button', orderable: false, responsivePriority: 1, // keep Actions when the table is too wide
    render: function(data, type, row) {
      var buttons = '<div class="d-flex" style="gap:4px;">';
      if(<?=$userAllowEdit == 'Y' ? 'true' : 'false'?>) {
        buttons += '<button type="button" onclick="edit('+data+')" class="btn btn-sm btn-outline-secondary" title="<?=$languageArray['edit_code'][$language] ?? 'Edit'?>"><i class="fas fa-pen"></i></button>';
      }
      buttons += '<button type="button" onclick="print('+data+')" class="btn btn-sm btn-outline-secondary" title="<?=$languageArray['print_code'][$language] ?? 'Print'?>"><i class="fas fa-print"></i></button>';
      buttons += '<button type="button" onclick="exportExcel('+data+')" class="btn btn-sm btn-outline-success" title="<?=$languageArray['export_excel_code'][$language] ?? 'Export Excel'?>"><i class="fas fa-file-excel"></i></button>';
      if(allowInvoice == 'Y' && userAllowPrice == 'Y' && (row.status == 'DISPATCH' || row.status == 'RECEIVING')){
        buttons += '<button type="button" onclick="printInvoice('+data+')" class="btn btn-sm btn-outline-secondary" title="<?=$languageArray['invoice_code'][$language] ?? 'Invoice'?>"><i class="fas fa-file-invoice"></i></button>';
      }
      if(<?=$userAllowDelete == 'Y' ? 'true' : 'false'?>) {
        buttons += '<button type="button" onclick="deactivate('+data+')" class="btn btn-sm btn-outline-danger" title="<?=$languageArray['delete_code'][$language] ?? 'Delete'?>"><i class="fas fa-trash"></i></button>';
      }
      buttons += '</div>';
      return buttons;
    }
  });
  return cols;
}

// ============================================================================
// FORM HELPERS
// ============================================================================

function applyCustomerCurrency(currencyId, rowSelector) {
  if (!currencyId) currencyId = '<?= $defaultCurrencyId ?>';
  if (!currencyId) return;
  if (!rowSelector) {
    rowSelector = '#weightDetailsTable tr.details, #rejectDetailsTable tr.details';
  }
  $(rowSelector).each(function() {
    $(this).find('select[name*="[currency]"]').val(currencyId).trigger('change');
  });
}

// ============================================================================
// PRODUCT TYPE FUNCTIONS
// ============================================================================

function loadProductsByType(type, callback) {
  $.post('php/modules/products/api.php', { action: 'getProductsByType', type: 'Local' })
    .done(function(data) {
      var obj = typeof data === 'string' ? JSON.parse(data) : data;
      if (obj.status === 'success') {
        productsDataByType = obj.data;
        if (callback) callback();
      } else {
        toastr['error'](obj.message || 'Failed to load products', 'Error:');
      }
    })
    .fail(function() {
      toastr['error']('Failed to load products', 'Error:');
    });
}

function buildProductOptions() {
  var options = '<option value="" selected disabled><?=htmlspecialchars($languageArray['select_product_code'][$language] ?? 'Select Product', ENT_QUOTES)?></option>';
  var selectedCategory = $('#category').val();
  
  productsDataByType.forEach(function(p) {
    if (!selectedCategory || p.category == selectedCategory) {
      options += '<option value="' + p.id + '" data-category="' + p.category + '" data-name="' + p.product_name + '">' + p.product_name + '</option>';
    }
  });
  
  return options;
}

function buildGradeOptions(productId) {
  var options = '<option value="" selected disabled><?=htmlspecialchars($languageArray['select_grade_code'][$language] ?? 'Select Grade', ENT_QUOTES)?></option>';
  
  if (productId) {
    var product = productsDataByType.find(function(p) { return p.id == productId; });
    if (product && product.grades) {
      product.grades.forEach(function(g) {
        options += '<option value="' + g.grade_id + '" data-name="' + g.grade_name + '">' + g.grade_name + '</option>';
      });
    }
  }
  
  return options;
}

// ============================================================================
// DATATABLE ROW EXPANSION
// ============================================================================

function escapeHtml(text) {
  return $('<div>').text(text == null ? '' : String(text)).html();
}

// Child row block for PROCESSING weigh out (customer) lines
function buildWeighOutDetailsHtml(row) {
  var showPrice = allowPrice == 'Y' && userAllowPrice == 'Y';
  var details = row.weightOutDetails || [];
  var html = `
    <div class="details-section">
      <div class="details-header">
        <span class="details-title">${escapeHtml(weighOutLabel)}</span>
      </div>
      <div class="table-responsive">
        <table class="table details-table mb-0">
          <thead>
            <tr>
              <th><?=$languageArray['product_code'][$language]?></th>
              <th><?=$languageArray['grade_code'][$language]?></th>
              <th class="text-right"><?=$languageArray['gross_code'][$language]?></th>
              <th class="text-right"><?=$languageArray['tare_code'][$language]?></th>
              <th class="text-right"><?=$languageArray['net_code'][$language]?></th>
              ${allowPcsBasket == 'Y' ? '<th class="text-right"><?=$languageArray['pcs_basket_code'][$language] ?? 'Pcs/Basket'?></th>' : ''}
              ${showPrice ? '<th><?=$languageArray['currency_code'][$language]?></th><th class="text-right"><?=$languageArray['price_code'][$language]?></th><th class="text-right"><?=$languageArray['before_disc_code'][$language] ?? 'Before Disc'?></th><th class="text-right"><?=$languageArray['discount_code'][$language] ?? 'Discount'?></th><th class="text-right"><?=$languageArray['total_code'][$language]?></th>' : ''}
              <th class="text-center"><?=$languageArray['time_code'][$language]?></th>
              ${allowPhoto == 'Y' ? '<th class="text-center"><?=$languageArray['photo_code'][$language]?></th>' : ''}
            </tr>
          </thead>
          <tbody>`;

  var totalGross = 0, totalTare = 0, totalNet = 0, totalPrice = 0, totalBeforeDiscount = 0, totalBasket = 0;
  for (var i = 0; i < details.length; i++) {
    var detail = details[i];
    var discVal = parseFloat(detail.discount) || 0;
    var discountDisplay = discVal.toFixed(2);
    if (detail.discount_type === 'percent') {
      discountDisplay = discVal.toFixed(2) + '%';
    }

    html += `
            <tr>
              <td>${escapeHtml(detail.product_name)}</td>
              <td><span class="grade-badge">${escapeHtml(detail.grade)}</span></td>
              <td class="text-right text-mono">${(parseFloat(detail.gross)||0).toFixed(2)}</td>
              <td class="text-right text-mono">${(parseFloat(detail.tare)||0).toFixed(2)}</td>
              <td class="text-right text-mono text-primary font-weight-bold">${(parseFloat(detail.net)||0).toFixed(2)}</td>
              ${allowPcsBasket == 'Y' ? '<td class="text-right text-mono">' + (parseInt(detail.no_per_basket)||0) + '</td>' : ''}
              ${showPrice ? '<td>' + escapeHtml(detail.currency_name) + '</td><td class="text-right text-mono">' + (parseFloat(detail.price)||0).toFixed(2) + '</td><td class="text-right text-mono">' + (parseFloat(detail.before_discount)||0).toFixed(2) + '</td><td class="text-right text-mono">' + discountDisplay + '</td><td class="text-right text-mono font-weight-bold">' + (parseFloat(detail.total)||0).toFixed(2) + '</td>' : ''}
              <td class="text-center text-muted">${escapeHtml(detail.time)}</td>
              ${allowPhoto == 'Y' ? '<td class="text-center">' + (detail.photoPath ? '<a href="php/viewPhoto.php?file=' + encodeURIComponent(detail.photoPath) + '" target="_blank" class="btn btn-outline-secondary btn-sm btn-photo"><i class="fas fa-image"></i></a>' : '-') + '</td>' : ''}
            </tr>`;

    totalGross += parseFloat(detail.gross) || 0;
    totalTare += parseFloat(detail.tare) || 0;
    totalNet += parseFloat(detail.net) || 0;
    totalPrice += parseFloat(detail.total) || 0;
    totalBeforeDiscount += parseFloat(detail.before_discount) || 0;
    totalBasket += parseInt(detail.no_per_basket) || 0;
  }

  html += `
          </tbody>
          <tfoot>
            <tr>
              <td colspan="2"><?=$languageArray['total_code'][$language]?></td>
              <td class="text-right text-mono">${totalGross.toFixed(2)}</td>
              <td class="text-right text-mono">${totalTare.toFixed(2)}</td>
              <td class="text-right text-mono text-primary">${totalNet.toFixed(2)}</td>
              ${allowPcsBasket == 'Y' ? '<td class="text-right text-mono">' + totalBasket + '</td>' : ''}
              ${showPrice ? '<td></td><td></td><td class="text-right text-mono">' + totalBeforeDiscount.toFixed(2) + '</td><td></td><td class="text-right text-mono">' + totalPrice.toFixed(2) + '</td>' : ''}
              <td></td>
              ${allowPhoto == 'Y' ? '<td></td>' : ''}
            </tr>
          </tfoot>
        </table>
      </div>
    </div>`;

  return html;
}

function formatAmount(value) {
  return (parseFloat(value) || 0).toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function format(row) {
  var returnString = `
  <div class="expanded-row-content">
    <!-- Header -->
    <div class="expanded-header">
      <div>
        <div class="expanded-header-title">${row.serial_no}</div>
        <div class="expanded-header-subtitle">${row.customer_supplier || '-'}</div>
      </div>
      <div class="expanded-actions">
        ${<?=$userAllowEdit == 'Y' ? 'true' : 'false'?> ? '<button type="button" onclick="edit('+row.id+')" class="btn btn-sm btn-outline-secondary" title="<?=$languageArray['edit_code'][$language] ?? 'Edit'?>" aria-label="<?=$languageArray['edit_code'][$language] ?? 'Edit'?>"><i class="fas fa-pen"></i></button>' : ''}
        <button type="button" onclick="print(${row.id})" class="btn btn-sm btn-outline-secondary" title="<?=$languageArray['print_code'][$language] ?? 'Print'?>" aria-label="<?=$languageArray['print_code'][$language] ?? 'Print'?>"><i class="fas fa-print"></i></button>
        <button type="button" onclick="exportExcel(${row.id})" class="btn btn-sm btn-outline-success" title="<?=$languageArray['export_excel_code'][$language] ?? 'Export Excel'?>" aria-label="<?=$languageArray['export_excel_code'][$language] ?? 'Export Excel'?>"><i class="fas fa-file-excel"></i></button>
        ${allowInvoice == 'Y' && userAllowPrice == 'Y' && (row.status == 'DISPATCH' || row.status == 'RECEIVING') ? '<button type="button" onclick="printInvoice('+row.id+')" class="btn btn-sm btn-outline-secondary" title="<?=$languageArray['invoice_code'][$language] ?? 'Invoice'?>" aria-label="<?=$languageArray['invoice_code'][$language] ?? 'Invoice'?>"><i class="fas fa-file-invoice"></i></button>' : ''}
        ${<?=$userAllowDelete == 'Y' ? 'true' : 'false'?> ? '<button type="button" onclick="deactivate('+row.id+')" class="btn btn-sm btn-outline-danger" title="<?=$languageArray['delete_code'][$language] ?? 'Delete'?>" aria-label="<?=$languageArray['delete_code'][$language] ?? 'Delete'?>"><i class="fas fa-trash"></i></button>' : ''}
      </div>
    </div>

    <!-- KPI Summary -->
    <div class="kpi-row">
      <div class="kpi-card kpi-card-net">
        <div class="kpi-label"><?=$languageArray['total_weight_code'][$language]?></div>
        <div class="kpi-value kpi-value-primary">${formatAmount(row.totalWeight)} <span class="kpi-unit">kg</span></div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label"><?=$languageArray['total_item_code'][$language]?></div>
        <div class="kpi-value">${row.totalItems || 0}</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label"><?=$languageArray['total_reject_code'][$language]?></div>
        <div class="kpi-value ${row.totalReject > 0 ? 'kpi-value-danger' : ''}">${formatAmount(row.totalReject)} <span class="kpi-unit">kg</span></div>
      </div>
      ${allowPrice == 'Y' && userAllowPrice == 'Y' ? `
      <div class="kpi-card">
        <div class="kpi-label"><?=$languageArray['total_price_code'][$language]?></div>
        <div class="kpi-value">${row.total_price || formatAmount(row.totalPrice)}</div>
      </div>` : ''}
    </div>

    <!-- Order Info -->
    <div class="info-section">
      <div class="info-section-title"><?=$languageArray['wholesale_order_information_code'][$language]?></div>
      <div class="info-grid">
        <div><span class="info-item-label"><?=$languageArray['serial_no_code'][$language]?></span><span class="info-item-value">${row.serial_no || '-'}</span></div>
        <div><span class="info-item-label"><?=$languageArray['do_po_no_code'][$language]?></span><span class="info-item-value">${row.po_no || '-'}</span></div>
        <div><span class="info-item-label"><?=$languageArray['vehicle_no_code'][$language]?></span><span class="info-item-value">${row.vehicle_no || '-'}</span></div>
        <div><span class="info-item-label"><?=$languageArray['driver_code'][$language]?></span><span class="info-item-value">${row.driver || '-'}</span></div>
        <div><span class="info-item-label"><?=$languageArray['weighed_by_code'][$language]?></span><span class="info-item-value">${row.weighted_by || '-'}</span></div>
        <div><span class="info-item-label"><?=$languageArray['locations_code'][$language]?></span><span class="info-item-value">${row.location_name || '-'}</span></div>
      </div>
      ${row.remark ? '<div class="info-remark"><span class="info-item-label"><?=$languageArray['remark_code'][$language]?></span><span class="info-item-value">' + row.remark + '</span></div>' : ''}
    </div>

    <!-- Basket Tare Calculation -->
    <div class="info-section ${(row.basketDetails || []).length || parseFloat(row.empty_baskets_weight) > 0 ? '' : 'd-none'}" <?php if ($allowBasketTare != 'Y') { echo 'style="display:none;"'; } ?>>
      <div class="info-section-title"><?=$languageArray['basket_tare_calculation_code'][$language] ?? 'Basket Tare Calculation'?></div>
      <div class="table-responsive">
        <table class="table details-table mb-0">
          <thead>
            <tr>
              <th><?=$languageArray['no_code'][$language] ?? 'No'?></th>
              <th class="text-right"><?=$languageArray['empty_baskets_weight_code'][$language] ?? 'Empty Baskets Weight'?> (kg)</th>
              <th class="text-right"><?=$languageArray['basket_count_code'][$language] ?? 'Basket Count'?></th>
            </tr>
          </thead>
          <tbody>
            ${(row.basketDetails || []).map(function(b, i) {
              return '<tr><td>' + (i + 1) + '</td><td class="text-right text-mono">' + (parseFloat(b.weight) || 0).toFixed(2) + '</td><td class="text-right text-mono">' + (parseInt(b.count) || 0) + '</td></tr>';
            }).join('') || '<tr><td colspan="3" class="text-center">-</td></tr>'}
          </tbody>
          <tfoot>
            <tr>
              <td><?=$languageArray['total_code'][$language]?></td>
              <td class="text-right text-mono">${(parseFloat(row.empty_baskets_weight) || 0).toFixed(2)}</td>
              <td class="text-right text-mono">${parseInt(row.basket_count) || 0}</td>
            </tr>
            <tr>
              <td><?=$languageArray['average_weight_code'][$language] ?? 'Average Weight'?> (kg)</td>
              <td class="text-right text-mono">${(parseFloat(row.avg_basket_weight) || 0).toFixed(2)}</td>
              <td></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>

    <!-- Weighing Details -->
    <div class="details-section">
      <div class="details-header">
        <span class="details-title">${row.status == 'PROCESSING' ? escapeHtml(weighInLabel) : '<?=$languageArray['weighing_details_code'][$language]?>'}</span>
        <div class="details-filters">
          <button type="button" class="btn btn-sm btn-outline-success" onclick="exportExcel(${row.id})" title="<?=$languageArray['export_excel_code'][$language] ?? 'Export Excel'?>"><i class="fas fa-file-excel"></i></button>
          <select class="form-control form-control-sm details-filter-select" id="productFilter_${row.id}" onchange="filterWeightTable('${row.id}')">
            <option value=""><?=$languageArray['all_products_code'][$language]?></option>
          </select>
          <select class="form-control form-control-sm details-filter-select" id="gradeFilter_${row.id}" onchange="filterWeightTable('${row.id}')">
            <option value=""><?=$languageArray['all_grades_code'][$language]?></option>
          </select>
        </div>
      </div>
      <div class="table-responsive">
        <table class="table details-table mb-0" id="weightTable_${row.id}">
          <thead>
            <tr>
              ${row.status == 'PROCESSING' ? '<th><?=$languageArray['supplier_code'][$language]?></th>' : ''}
              <th><?=$languageArray['product_code'][$language]?></th>
              <th><?=$languageArray['grade_code'][$language]?></th>
              <th class="text-right"><?=$languageArray['gross_code'][$language]?></th>
              <th class="text-right"><?=$languageArray['tare_code'][$language]?></th>
              <th class="text-right"><?=$languageArray['net_code'][$language]?></th>
              ${allowPcsBasket == 'Y' ? '<th class="text-right"><?=$languageArray['pcs_basket_code'][$language] ?? 'Pcs/Basket'?></th>' : ''}
              ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '<th><?=$languageArray['currency_code'][$language]?></th><th class="text-right"><?=$languageArray['price_code'][$language]?></th><th class="text-right"><?=$languageArray['before_disc_code'][$language] ?? 'Before Disc'?></th><th class="text-right"><?=$languageArray['discount_code'][$language] ?? 'Discount'?></th><th class="text-right"><?=$languageArray['total_code'][$language]?></th>' : ''}
              <th class="text-center"><?=$languageArray['time_code'][$language]?></th>
              ${allowPhoto == 'Y' ? '<th class="text-center"><?=$languageArray['photo_code'][$language]?></th>' : ''}
            </tr>
          </thead>
          <tbody>`;

      var totalWeightGross = 0;
      var totalWeightTare = 0;
      var totalWeightNet = 0;
      var totalWeightPrice = 0;
      var totalWeightBeforeDiscount = 0;
      var totalWeightDiscount = 0;
      var totalWeightBasket = 0;
      for (var i = 0; i < row.weightDetails.length; i++) {
        var detail = row.weightDetails[i];
        var discountDisplay = '';
        var discountAmount = 0;
        if (allowPrice == 'Y' && userAllowPrice == 'Y') {
          var discVal = parseFloat(detail.discount) || 0;
          var beforeDisc = parseFloat(detail.before_discount) || 0;
          if (detail.discount_type === 'percent') {
            discountDisplay = discVal.toFixed(2) + '%';
            discountAmount = beforeDisc * discVal / 100;
          } else {
            discountDisplay = discVal.toFixed(2);
            discountAmount = discVal;
          }
        }
        
        returnString += `
              <tr>
                ${row.status == 'PROCESSING' ? '<td class="supplier-col">' + escapeHtml(detail.supplier_name || '-') + '</td>' : ''}
                <td>${detail.product_name}</td>
                <td><span class="grade-badge">${detail.grade}</span></td>
                <td class="text-right text-mono">${parseFloat(detail.gross).toFixed(2)}</td>
                <td class="text-right text-mono">${parseFloat(detail.tare).toFixed(2)}</td>
                <td class="text-right text-mono text-primary font-weight-bold">${parseFloat(detail.net).toFixed(2)}</td>
                ${allowPcsBasket == 'Y' ? `<td class="text-right text-mono">${parseInt(detail.no_per_basket)||0}</td>` : ''}
                ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '<td>'+detail.currency_name+'</td><td class="text-right text-mono">' + parseFloat(detail.price).toFixed(2) + '</td><td class="text-right text-mono">' + (parseFloat(detail.before_discount)||0).toFixed(2) + '</td><td class="text-right text-mono">' + discountDisplay + '</td><td class="text-right text-mono font-weight-bold">' + parseFloat(detail.total).toFixed(2) + '</td>' : ''}
                <td class="text-center text-muted">${detail.time}</td>
                ${allowPhoto == 'Y' ? '<td class="text-center">' + (detail.photoPath ? '<a href="php/viewPhoto.php?file=' + detail.photoPath + '" target="_blank" class="btn btn-outline-secondary btn-sm btn-photo"><i class="fas fa-image"></i></a>' : '-') + '</td>' : ''}
              </tr>`;

        totalWeightGross += parseFloat(detail.gross);
        totalWeightTare += parseFloat(detail.tare);
        totalWeightNet += parseFloat(detail.net);
        totalWeightPrice += parseFloat(detail.total);
        totalWeightBeforeDiscount += parseFloat(detail.before_discount) || 0;
        totalWeightDiscount += discountAmount;
        totalWeightBasket += parseInt(detail.no_per_basket) || 0;
      }

      returnString += `
          </tbody>
          <tfoot>
            <tr>
              <td colspan="${row.status == 'PROCESSING' ? 3 : 2}"><?=$languageArray['total_code'][$language]?></td>
              <td class="text-right text-mono" id="footGross_${row.id}">${totalWeightGross.toFixed(2)}</td>
              <td class="text-right text-mono" id="footTare_${row.id}">${totalWeightTare.toFixed(2)}</td>
              <td class="text-right text-mono text-primary" id="footNet_${row.id}">${totalWeightNet.toFixed(2)}</td>
              ${allowPcsBasket == 'Y' ? `<td class="text-right text-mono">${totalWeightBasket}</td>` : ''}
              ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '<td></td><td class="text-right text-mono" id="footUnroundedAveragePrice_' + row.id + '" title="<?=$languageArray['average_price_before_rounding_code'][$language] ?? 'Average Price Before Rounding'?>">' + formatAveragePrice(totalWeightPrice, totalWeightNet, false) + '</td><td class="text-right text-mono" id="footBeforeDiscount_' + row.id + '">' + totalWeightBeforeDiscount.toFixed(2) + '</td><td class="text-right text-mono" id="footDiscount_' + row.id + '">' + totalWeightDiscount.toFixed(2) + '</td><td class="text-right text-mono" id="footPrice_' + row.id + '">' + totalWeightPrice.toFixed(2) + '</td>' : ''}
              <td></td>
              ${allowPhoto == 'Y' ? '<td></td>' : ''}
            </tr>
            ${showRoundedTotal ? `
            <tr>
              <td colspan="${6 + (row.status == 'PROCESSING' ? 1 : 0) + (allowPcsBasket == 'Y' ? 1 : 0)}"><?=$languageArray['rounded_total_code'][$language] ?? 'Rounded Total'?></td>
              <td class="text-right text-mono" id="footAveragePrice_${row.id}" title="<?=$languageArray['average_price_code'][$language] ?? 'Average Price'?>">${formatAveragePrice(totalWeightPrice, totalWeightNet)}</td>
              <td colspan="2"></td>
              <td class="text-right text-mono" id="footRoundedTotal_${row.id}">${formatRoundedTotal(totalWeightPrice, totalWeightNet)}</td>
              <td colspan="${allowPhoto == 'Y' ? 2 : 1}"></td>
            </tr>` : ''}
          </tfoot>
        </table>
      </div>
    </div>

    ${row.status == 'PROCESSING' ? buildWeighOutDetailsHtml(row) : ''}

    <!-- Reject Details -->
    <div class="details-section">
      <div class="details-header">
        <span class="details-title"><?=$languageArray['reject_details_code'][$language]?></span>
      </div>
      <div class="table-responsive">
        <table class="table details-table mb-0">
          <thead>
            <tr>
              <th><?=$languageArray['product_code'][$language]?></th>
              <th><?=$languageArray['grade_code'][$language]?></th>
              <th class="text-right"><?=$languageArray['gross_code'][$language]?></th>
              <th class="text-right"><?=$languageArray['tare_code'][$language]?></th>
              <th class="text-right"><?=$languageArray['net_code'][$language]?></th>
              ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '<th><?=$languageArray['currency_code'][$language]?></th><th class="text-right"><?=$languageArray['price_code'][$language]?></th><th class="text-right"><?=$languageArray['before_disc_code'][$language] ?? 'Before Disc'?></th><th class="text-right"><?=$languageArray['discount_code'][$language] ?? 'Discount'?></th><th class="text-right"><?=$languageArray['total_code'][$language]?></th>' : ''}
              <th class="text-center"><?=$languageArray['time_code'][$language]?></th>
              ${allowPhoto == 'Y' ? '<th class="text-center"><?=$languageArray['photo_code'][$language]?></th>' : ''}
            </tr>
          </thead>
          <tbody>`;

      var totalRejectGross = 0;
      var totalRejectTare = 0;
      var totalRejectNet = 0;
      var totalRejectPrice = 0;
      var totalRejectBeforeDiscount = 0;
      
      if (row.rejectDetails.length === 0) {
        returnString += `
              <tr>
                <td colspan="${allowPrice == 'Y' && userAllowPrice == 'Y' ? (allowPhoto == 'Y' ? '12' : '11') : (allowPhoto == 'Y' ? '7' : '6')}" class="details-empty">
                  <?=$languageArray['no_reject_items_code'][$language] ?? 'No rejected items'?>
                </td>
              </tr>`;
      } else {
        for (var i = 0; i < row.rejectDetails.length; i++) {
          var detail = row.rejectDetails[i];
          var discountDisplay = '';
          if (allowPrice == 'Y' && userAllowPrice == 'Y') {
            var discVal = parseFloat(detail.discount) || 0;
            discountDisplay = detail.discount_type === 'percent' ? discVal.toFixed(2) + '%' : discVal.toFixed(2);
          }
          
          returnString += `
              <tr>
                <td>${detail.product_name}</td>
                <td><span class="grade-badge">${detail.grade}</span></td>
                <td class="text-right text-mono">${parseFloat(detail.gross).toFixed(2)}</td>
                <td class="text-right text-mono">${parseFloat(detail.tare).toFixed(2)}</td>
                <td class="text-right text-mono text-danger font-weight-bold">${parseFloat(detail.net).toFixed(2)}</td>
                ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '<td>'+detail.currency_name+'</td><td class="text-right text-mono">' + parseFloat(detail.price).toFixed(2) + '</td><td class="text-right text-mono">' + (parseFloat(detail.before_discount)||0).toFixed(2) + '</td><td class="text-right text-mono">' + discountDisplay + '</td><td class="text-right text-mono font-weight-bold">' + parseFloat(detail.total).toFixed(2) + '</td>' : ''}
                <td class="text-center text-muted">${detail.time}</td>
                ${allowPhoto == 'Y' ? '<td class="text-center">' + (detail.photoPath ? '<a href="php/viewPhoto.php?file=' + detail.photoPath + '" target="_blank" class="btn btn-outline-secondary btn-sm btn-photo"><i class="fas fa-image"></i></a>' : '-') + '</td>' : ''}
              </tr>`;

          totalRejectGross += parseFloat(detail.gross);
          totalRejectTare += parseFloat(detail.tare);
          totalRejectNet += parseFloat(detail.net);
          totalRejectPrice += parseFloat(detail.total);
          totalRejectBeforeDiscount += parseFloat(detail.before_discount) || 0;
        }
      }

      returnString += `
          </tbody>
          ${row.rejectDetails.length > 0 ? `
          <tfoot>
            <tr>
              <td colspan="2"><?=$languageArray['total_code'][$language]?></td>
              <td class="text-right text-mono">${totalRejectGross.toFixed(2)}</td>
              <td class="text-right text-mono">${totalRejectTare.toFixed(2)}</td>
              <td class="text-right text-mono text-danger">${totalRejectNet.toFixed(2)}</td>
              ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '<td></td><td></td><td class="text-right text-mono">' + totalRejectBeforeDiscount.toFixed(2) + '</td><td></td><td class="text-right text-mono">' + totalRejectPrice.toFixed(2) + '</td>' : ''}
              <td></td>
              ${allowPhoto == 'Y' ? '<td></td>' : ''}
            </tr>
          </tfoot>` : ''}
        </table>
      </div>
    </div>
  </div>
  `;
  
  return returnString;
}

function exportExcel(id) {
  var form = document.createElement('form');
  form.method = 'POST';
  form.action = 'php/modules/wholesales/exportExcel.php';
  form.target = '_blank';

  var input = document.createElement('input');
  input.type = 'hidden';
  input.name = 'id';
  input.value = id;
  form.appendChild(input);
  document.body.appendChild(form);
  form.submit();
  form.remove();
}

function filterWeightTable(rowId) {
  var productFilter = $('#productFilter_' + rowId).val();
  var gradeFilter = $('#gradeFilter_' + rowId).val();

  var totalGross = 0, totalTare = 0, totalNet = 0, totalPrice = 0, totalBeforeDiscount = 0, totalDiscount = 0;

  $('#weightTable_' + rowId + ' tbody tr').each(function() {
    // PROCESSING rows start with a supplier cell, so shift indexes by one
    var o = $(this).children('td.supplier-col').length;
    var product = $(this).find('td:eq(' + o + ')').text().trim();
    var grade = $(this).find('td:eq(' + (1 + o) + ')').text().trim();
    var showProduct = !productFilter || product === productFilter;
    var showGrade = !gradeFilter || grade === gradeFilter;
    var show = showProduct && showGrade;
    $(this).toggle(show);

    if (show) {
      totalGross += parseFloat($(this).find('td:eq(' + (2 + o) + ')').text()) || 0;
      totalTare  += parseFloat($(this).find('td:eq(' + (3 + o) + ')').text()) || 0;
      totalNet   += parseFloat($(this).find('td:eq(' + (4 + o) + ')').text()) || 0;
      if (allowPrice == 'Y' && userAllowPrice == 'Y') {
        var beforeDiscountIndex = 7 + o + (allowPcsBasket == 'Y' ? 1 : 0);
        totalBeforeDiscount += parseFloat($(this).find('td:eq(' + beforeDiscountIndex + ')').text()) || 0;
        totalDiscount += parseFloat($(this).find('td:eq(' + (beforeDiscountIndex + 1) + ')').text()) || 0;
        totalPrice += parseFloat($(this).find('td:eq(' + (beforeDiscountIndex + 2) + ')').text()) || 0;
      }
    }
  });

  $('#footGross_' + rowId).text(totalGross.toFixed(2));
  $('#footTare_'  + rowId).text(totalTare.toFixed(2));
  $('#footNet_'   + rowId).text(totalNet.toFixed(2));
  $('#footUnroundedAveragePrice_' + rowId).text(formatAveragePrice(totalPrice, totalNet, false));
  $('#footBeforeDiscount_' + rowId).text(totalBeforeDiscount.toFixed(2));
  $('#footDiscount_' + rowId).text(totalDiscount.toFixed(2));
  $('#footPrice_' + rowId).text(totalPrice.toFixed(2));
  if (showRoundedTotal) {
    $('#footAveragePrice_' + rowId).text(formatAveragePrice(totalPrice, totalNet));
    $('#footRoundedTotal_' + rowId).text(formatRoundedTotal(totalPrice, totalNet));
  }

  var gradeSelect = $('#gradeFilter_' + rowId);
  var currentGrade = gradeSelect.val();
  gradeSelect.find('option:not(:first)').remove();

  var grades = [];
  $('#weightTable_' + rowId + ' tbody tr').each(function() {
    var o = $(this).children('td.supplier-col').length;
    if (!productFilter || $(this).find('td:eq(' + o + ')').text().trim() === productFilter) {
      var grade = $(this).find('td:eq(' + (1 + o) + ')').text().trim();
      if (grades.indexOf(grade) === -1) grades.push(grade);
    }
  });

  grades.sort();
  $.each(grades, function(i, grade) {
    gradeSelect.append('<option value="' + grade + '">' + grade + '</option>');
  });
  gradeSelect.val(currentGrade);
}

function populateFilters(rowId, weightDetails) {
  var products = {};
  var grades = [];
  
  weightDetails.forEach(function(detail) {
    products[detail.product_name] = true;
    if(grades.indexOf(detail.grade) === -1) {
      grades.push(detail.grade);
    }
  });
  
  var productSelect = $('#productFilter_' + rowId);
  for(var product in products) {
    productSelect.append('<option value="' + product + '">' + product + '</option>');
  }
  
  grades.sort();
  var gradeSelect = $('#gradeFilter_' + rowId);
  grades.forEach(function(grade) {
    gradeSelect.append('<option value="' + grade + '">' + grade + '</option>');
  });
}

// ============================================================================
// CRUD OPERATIONS
// ============================================================================

function newEntry() {
  $('#extendModalTitle').text(<?=json_encode($languageArray['add_new_entry_code'][$language])?>);
  $('#extendModal').find('#id').val("");
  $('#extendModal').find('#serialNo').val("");
  $('#extendModal').find('#category').val("").trigger('change');
  $('#extendModal').find('#paymentMethod').val("").trigger('change');
  $('#extendModal').find('#status').val("DISPATCH").trigger('change');
  $('#extendModal').find('#processingType').val("").trigger('change');
  $('#extendModal').find('#doPoNo').val("");
  $('#extendModal').find('#securityBillNo').val("");
  $('#extendModal').find('#customer').val("").trigger('change');
  $('#extendModal').find('#supplier').val("").trigger('change');
  $('#extendModal').find('#vehicle').val("").trigger('change');
  $('#extendModal').find('#driver').val("").trigger('change');
  $('#extendModal').find('#location').val(userLocation).trigger('change');
  $('#extendModal').find('#startTime').val("");
  $('#startTimePicker').datetimepicker('date', moment());
  $('#endTimePicker').datetimepicker('clear');
  $('#extendModal').find('#remarks').val("");
  $('#extendModal').find('#remarks2').val("");
  $('#extendModal').find('#totalWeightGross').text(0.00);
  $('#extendModal').find('#totalWeightTare').text(0.00);
  $('#extendModal').find('#totalWeightNet').text(0.00);
  $('#extendModal').find('#totalWeightPrice').text(0.00);
  $('#extendModal').find('#totalWeightBeforeDiscount').text(0.00);
  $('#extendModal').find('#totalWeightDiscount').text(0.00);
  $('#extendModal').find('#totalRejectGross').text(0.00);
  $('#extendModal').find('#totalRejectTare').text(0.00);
  $('#extendModal').find('#totalRejectNet').text(0.00);
  $('#extendModal').find('#totalRejectPrice').text(0.00);
  $('#extendModal').find('#totalRejectBeforeDiscount').text(0.00);
  $('#extendModal').find('#totalRejectDiscount').text(0.00);
  $('#extendModal').find('#bulkUnitPrice').val('');
  loadBasketRows([]);
  $('#weightDetailsTable').empty();
  $('#rejectDetailsTable').empty();
  $('#weightOutDetailsTable').empty();
  weightCount = 0;
  rejectCount = 0;
  weightOutCount = 0;
  updateTotals();

  // Load products by type then show modal
  loadProductsByType('Local', function() {
    $('#extendModal').modal('show');
  });
  
  $('#extendForm').validate({
    errorElement: 'span',
    ignore: [],
    errorPlacement: function (error, element) {
      error.addClass('invalid-feedback').css('display', 'block');
      if (element.hasClass('select2') || element.next('.select2-container').length) {
        error.insertAfter(element.next('.select2-container'));
      } else {
        element.closest('td').append(error);
      }
    },
    highlight: function (element, errorClass, validClass) {
      $(element).addClass('is-invalid');
      openWeightRow($(element).closest('tr.details')); // a collapsed row would hide the error
      if ($(element).hasClass('select2') || $(element).next('.select2-container').length) {
        $(element).next('.select2-container').find('.select2-selection').addClass('is-invalid').css('border-color', '#dc3545');
      }
    },
    unhighlight: function (element, errorClass, validClass) {
      $(element).removeClass('is-invalid');
      $(element).next('.select2-container').find('.select2-selection').removeClass('is-invalid').css('border-color', '');
    }
  });
}

function edit(id) {
  var defaultCurrencyId = '<?= $defaultCurrencyId ?>';
  $('#spinnerLoading').show();
  $.post('php/modules/wholesales/getWholesale.php', {userID: id}, function(data){
    var obj = JSON.parse(data);
    
    if(obj.status === 'success'){
      // Header changes reprice existing rows, so discard the previous record first.
      $('#weightDetailsTable, #rejectDetailsTable, #weightOutDetailsTable').empty();
      $('#extendModalTitle').text(<?=json_encode($languageArray['edit_code'][$language] ?? 'Edit')?> + ' ' + obj.message.serial_no);
      $('#extendModal').find('#id').val(obj.message.id);
      $('#extendModal').find('#serialNo').val(obj.message.serial_no);
      $('#extendModal').find('#category').val(obj.message.category).trigger('change');
      $('#extendModal').find('#paymentMethod').val(obj.message.payment_method).trigger('change');
      $('#extendModal').find('#status').val(obj.message.status).trigger('change');
      $('#extendModal').find('#processingType').val(obj.message.processing_type || '').trigger('change');
      $('#extendModal').find('#doPoNo').val(obj.message.po_no).trigger('change');
      $('#extendModal').find('#securityBillNo').val(obj.message.security_bills).trigger('change');
      $('#extendModal').find('#customer').val(obj.message.customer).trigger('change');
      $('#extendModal').find('#supplier').val(obj.message.supplier).trigger('change');
      $('#extendModal').find('#location').val(obj.message.location).trigger('change');
      $('#extendModal').find('#remarks').val(obj.message.remark);
      $('#extendModal').find('#remarks2').val(obj.message.remarks2).trigger('change');
      $('#extendModal').find('#bulkUnitPrice').val('');
      loadBasketRows(obj.message.basketDetails || []);

      if (obj.message.other_vehicle){
        $('#extendModal').find('#vehicle').val('OTHERS').trigger('change');
        $('#extendModal').find('#otherVehicleNo').val(obj.message.vehicle_no);
      } else {
        $('#extendModal').find('#vehicle').val(obj.message.vehicle_no).trigger('change');
        $('#extendModal').find('#otherVehicleNo').val('');
      }
      $('#extendModal').find('#driver').val(obj.message.driver).trigger('change');
      if (obj.message.start_time) {
        $('#startTimePicker').datetimepicker('date', moment(obj.message.start_time, 'YYYY-MM-DD HH:mm:ss'));
      } else {
        $('#startTimePicker').datetimepicker('clear');
      }
      if (obj.message.end_time) {
        $('#endTimePicker').datetimepicker('date', moment(obj.message.end_time, 'YYYY-MM-DD HH:mm:ss'));
      } else {
        $('#endTimePicker').datetimepicker('clear');
      }
      $('#extendModal').find('#remark').val(obj.message.remark);
      
      // Populate weight details table
      var tbody = $('#weightDetailsTable');
      
      if(obj.message.weightDetails && obj.message.weightDetails.length > 0) {
        var totalGross = 0;
        var totalTare = 0;
        var totalNet = 0;
        var totalPrice = 0;
        var totalBeforeDiscount = 0;
        var totalDiscount = 0;

        for(var i = 0; i < obj.message.weightDetails.length; i++) {
          var detail = obj.message.weightDetails[i];
          var idx = weightCount++;
          var row = `
            <tr class="details">
              <td class="wd-sel" style="text-align: center"><input type="checkbox" id="weightCheckbox${idx}"></td>
              <td style="display:none">
                <input type="hidden" id="product_name${idx}" name="weightDetails[${idx}][product_name]" value="${detail.product_name}">
                <input type="hidden" id="product_desc${idx}" name="weightDetails[${idx}][product_desc]" value="${detail.product_desc}">
                <input type="hidden" id="pretare${idx}" name="weightDetails[${idx}][pretare]" value="${detail.pretare}">
                <input type="hidden" id="unit${idx}" name="weightDetails[${idx}][unit]" value="${detail.unit}">
                <input type="hidden" id="package${idx}" name="weightDetails[${idx}][package]" value="${detail.package}">
                <input type="hidden" id="fixedfloat${idx}" name="weightDetails[${idx}][fixedfloat]" value="${detail.fixedfloat}">
                <input type="hidden" id="isedit${idx}" name="weightDetails[${idx}][isedit]" value="${detail.isedit}">
                <input type="hidden" id="reject${idx}" name="weightDetails[${idx}][reject]" value="${detail.reject}">
                <input type="hidden" id="isRejected${idx}" name="weightDetails[${idx}][isRejected]" value="${detail.isRejected}">
                <input type="hidden" id="grade${idx}" name="weightDetails[${idx}][grade]" value="${detail.grade}">
              </td>
              <td class="wd-product" data-label="<?=$languageArray['product_code'][$language]?>">
                <select class="form-control select2" id="product${idx}" name="weightDetails[${idx}][product]" required>
                  <option value="" selected disabled><?=htmlspecialchars($languageArray['select_product_code'][$language] ?? 'Select Product', ENT_QUOTES)?></option>
                  <?php while($rowProduct=mysqli_fetch_assoc($products4)){ ?>
                    <option value="<?=$rowProduct['id'] ?>" data-category="<?=$rowProduct['category'] ?>" data-name="<?=$rowProduct['product_name'] ?>"><?=$rowProduct['product_name'] ?></option>
                  <?php } ?>
                </select>
              </td>
              <td class="wd-grade" data-label="<?=$languageArray['grade_code'][$language]?>">
                <select class="form-control select2" id="grade_id${idx}" name="weightDetails[${idx}][grade_id]" required>
                  <option value="" selected disabled><?=htmlspecialchars($languageArray['select_grade_code'][$language] ?? 'Select Grade', ENT_QUOTES)?></option>
                  <?php while($rowGrade=mysqli_fetch_assoc($grades)){ ?>
                    <option value="<?=$rowGrade['id'] ?>" data-product="<?=$rowGrade['product_name'] ?>" data-name="<?=$rowGrade['units'] ?>"><?=$rowGrade['units'] ?></option>
                  <?php } ?>
                </select>
              </td>
              <td class="wd-gross" data-label="<?=$languageArray['gross_code'][$language]?>"><input type="number" class="form-control" id="gross${idx}" name="weightDetails[${idx}][gross]" value="${(parseFloat(detail.gross)||0).toFixed(2)}" step="0.01" required min="0.01"></td>
              <td class="wd-tare" data-label="<?=$languageArray['tare_code'][$language]?>"><input type="number" class="form-control" id="tare${idx}" name="weightDetails[${idx}][tare]" value="${(parseFloat(detail.tare)||0).toFixed(2)}" step="0.01"></td>
              <td class="wd-net" data-label="<?=$languageArray['net_code'][$language]?>"><input type="number" class="form-control" id="net${idx}" name="weightDetails[${idx}][net]" value="${(parseFloat(detail.net)||0).toFixed(2)}" step="0.01"></td>
              <td class="wd-pcs" data-label="<?=$languageArray['pcs_basket_code'][$language] ?? 'Pcs/Basket'?>" ${allowPcsBasket == 'Y' ? '' : 'style="display:none"'}>
                <input type="number" class="form-control" id="no_basket${idx}" name="weightDetails[${idx}][no_basket]" step="1" min="0" value="${parseInt(detail.no_per_basket)||0}">
              </td>
              <td class="wd-currency" data-label="<?=$languageArray['currency_code'][$language]?>" ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '' : 'style="display:none"'}>
                <select class="form-control select2" id="currency${idx}" name="weightDetails[${idx}][currency]" ${allowPrice == 'Y' && userAllowPrice == 'Y' ? 'required' : ''}>
                  <option value="" selected disabled><?=htmlspecialchars($languageArray['select_currency_code'][$language] ?? 'Select Currency', ENT_QUOTES)?></option>
                  <?php while($rowCurrency=mysqli_fetch_assoc($currency3)){ ?>
                    <option value="<?=$rowCurrency['id'] ?>" data-currency="<?=$rowCurrency['currency'] ?>"><?=$rowCurrency['currency'] ?></option>
                  <?php } ?>
                </select>
              </td>
              <td class="wd-price" data-label="<?=$languageArray['price_code'][$language]?>" ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '' : 'style="display:none"'}><input type="number" class="form-control" id="price${idx}" name="weightDetails[${idx}][price]" value="${(parseFloat(detail.price)||0).toFixed(2)}"></td>
              <td class="wd-before" data-label="<?=$languageArray['before_disc_code'][$language] ?? 'Before Disc'?>" ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '' : 'style="display:none"'}><input type="number" class="form-control" id="before_discount${idx}" name="weightDetails[${idx}][before_discount]" value="${(parseFloat(detail.before_discount)||0).toFixed(2)}" readonly></td>
              <td class="wd-discount" data-label="<?=$languageArray['discount_code'][$language] ?? 'Discount'?>" ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '' : 'style="display:none"'}>
                <div class="input-group">
                  <select class="form-control" id="discount_type${idx}" name="weightDetails[${idx}][discount_type]" style="max-width:60px;">
                    <option value="fixed" ${(detail.discount_type||'fixed')==='fixed'?'selected':''}>Fix</option>
                    <option value="percent" ${detail.discount_type==='percent'?'selected':''}>%</option>
                  </select>
                  <input type="number" class="form-control" id="discount${idx}" name="weightDetails[${idx}][discount]" value="${(parseFloat(detail.discount)||0).toFixed(2)}" step="0.01">
                </div>
              </td>
              <td class="wd-total" data-label="<?=$languageArray['total_code'][$language]?>" ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '' : 'style="display:none"'}><input type="number" class="form-control" id="total${idx}" name="weightDetails[${idx}][total]" value="${(parseFloat(detail.total)||0).toFixed(2)}" readonly></td>
              <td class="wd-time" data-label="<?=$languageArray['time_code'][$language]?>"><input type="time" class="form-control" id="time${idx}" name="weightDetails[${idx}][time]" value="${detail.time}"></td>
              <td class="wd-photo" ${allowPhoto == 'Y' ? '' : 'style="display:none"'}>
                <input type="hidden" id="photo${idx}" name="weightDetails[${idx}][photoPath]" value="${detail.photoPath || ''}">
                <input type="file" name="photoFiles[${idx}]" id="photoFile${idx}" accept=".png,.jpg,.jpeg" style="display:none">
                ${detail.photoPath ? '<a href="php/viewPhoto.php?file=' + detail.photoPath + '" target="_blank" class="btn btn-sm btn-light mr-1" title="<?=htmlspecialchars($languageArray['view_photo_code'][$language] ?? 'View Photo', ENT_QUOTES)?>"><i class="fas fa-image"></i></a>' : ''}
                <button type="button" class="btn btn-modern btn-modern-secondary btn-sm" title="<?=htmlspecialchars($languageArray['capture_photo_code'][$language] ?? 'Capture photo', ENT_QUOTES)?>" aria-label="<?=htmlspecialchars($languageArray['capture_photo_code'][$language] ?? 'Capture photo', ENT_QUOTES)?>" onclick="$('#photoFile${idx}').click()"><i class="fas fa-camera"></i></button>
                <span id="photoStatus${idx}"></span>
              </td>
              <td class="wd-actions">
                <button type="button" class="btn btn-modern btn-modern-warning btn-sm" onclick="rejectRow(this)"><i class="fas fa-times"></i></button>
                <button type="button" class="btn btn-modern btn-modern-danger btn-sm" onclick="removeWeightDetail(this)"><i class="fas fa-trash"></i></button>
              </td>
            </tr>
          `;
          tbody.append(row);

          addRowSupplierCell(tbody.find('tr:last'), detail.supplier || '', false);
          tbody.find(`select[name="weightDetails[${idx}][currency]"]`).val(detail.currency || defaultCurrencyId);
          
          // Store original options and filter by selected category
          var newProductSelect = tbody.find(`select[name="weightDetails[${idx}][product]"]`);
          newProductSelect.data('original-options', newProductSelect.html());
          var selectedCategory = $('#category').val();
          if (selectedCategory) {
              newProductSelect.find('option').each(function() {
                  if ($(this).val() && $(this).data('category') != selectedCategory) {
                      $(this).remove();
                  }
              });
          }
          
          // Filter grades by product
          var gradeSelect = tbody.find(`select[name="weightDetails[${idx}][grade_id]"]`);
          var productName = detail.product_name;
          // Store original options before filtering
          gradeSelect.data('original-options', gradeSelect.html());
          gradeSelect.find('option').each(function() {
            var gradeProduct = $(this).attr('data-product');
            if(gradeProduct && gradeProduct !== productName) {
              $(this).remove();
            }
          });

          // Set selected grade_id
          gradeSelect.val(detail.grade_id);

          // Set hidden grade name
          tbody.find(`input[name="weightDetails[${idx}][grade]"]`).val(detail.grade);

          // Set selected product
          tbody.find(`select[name="weightDetails[${idx}][product]"]`).val(detail.product);

          // Set hidden product_name
          tbody.find(`input[name="weightDetails[${idx}][product_name]"]`).val(detail.product_name);

          totalGross += parseFloat(detail.gross) || 0;
          totalTare += parseFloat(detail.tare) || 0;
          totalNet += parseFloat(detail.net) || 0;
          totalPrice += parseFloat(detail.total) || 0;
          totalBeforeDiscount += parseFloat(detail.before_discount) || 0;
          var discVal = parseFloat(detail.discount) || 0;
          var beforeDisc = parseFloat(detail.before_discount) || 0;
          if (detail.discount_type === 'percent') {
            totalDiscount += beforeDisc * discVal / 100;
          } else {
            totalDiscount += discVal;
          }
        }

        $('#weightDetailsFooter').find('#totalWeightGross').text(totalGross.toFixed(2));
        $('#weightDetailsFooter').find('#totalWeightTare').text(totalTare.toFixed(2));
        $('#weightDetailsFooter').find('#totalWeightNet').text(totalNet.toFixed(2));
        $('#weightDetailsFooter').find('#totalWeightPrice').text(totalPrice.toFixed(2));
        $('#weightDetailsFooter').find('#totalWeightBeforeDiscount').text(totalBeforeDiscount.toFixed(2));
        $('#weightDetailsFooter').find('#totalWeightDiscount').text(totalDiscount.toFixed(2));
        var totalBasket = 0;
        $('#weightDetailsTable tr').each(function() {
          totalBasket += parseInt($(this).find('input[name*="[no_basket]"]').val() || 0);
        });
        $('#weightDetailsFooter').find('#totalWeightBasket').text(totalBasket);
        $('#weightDetailsTable tr.details').each(function() {
          addWeightRowChrome($(this));
        });
      }
      
      // Populate reject details table
      var tbody = $('#rejectDetailsTable');
      
      if(obj.message.rejectDetails && obj.message.rejectDetails.length > 0) {
        var totalRejectGross = 0;
        var totalRejectTare = 0;
        var totalRejectNet = 0;
        var totalRejectPrice = 0;

        for(var i = 0; i < obj.message.rejectDetails.length; i++) {
          var detail = obj.message.rejectDetails[i];
          var idx = rejectCount++;
          var row = `
            <tr class="details">
              <td class="wd-sel"></td>
              <td style="display:none">
                <input type="hidden" id="product${idx}" name="rejectDetails[${idx}][product]" value="${detail.product}">
                <input type="hidden" id="product_desc${idx}" name="rejectDetails[${idx}][product_desc]" value="${detail.product_desc}">
                <input type="hidden" id="pretare${idx}" name="rejectDetails[${idx}][pretare]" value="${detail.pretare}">
                <input type="hidden" id="unit${idx}" name="rejectDetails[${idx}][unit]" value="${detail.unit}">
                <input type="hidden" id="package${idx}" name="rejectDetails[${idx}][package]" value="${detail.package}">
                <input type="hidden" id="fixedfloat${idx}" name="rejectDetails[${idx}][fixedfloat]" value="${detail.fixedfloat}">
                <input type="hidden" id="isedit${idx}" name="rejectDetails[${idx}][isedit]" value="${detail.isedit}">
                <input type="hidden" id="reject${idx}" name="rejectDetails[${idx}][reject]" value="${detail.reject}">
                <input type="hidden" id="isRejected${idx}" name="rejectDetails[${idx}][isRejected]" value="${detail.isRejected}">
              </td>
              <td class="wd-product" data-label="<?=$languageArray['product_code'][$language]?>"><input type="hidden" id="product_name${idx}" name="rejectDetails[${idx}][product_name]" value="${detail.product_name}"><input type="text" class="form-control" value="${detail.product_name}" readonly></td>
              <td class="wd-grade" data-label="<?=$languageArray['grade_code'][$language]?>">
                <input type="hidden" id="grade${idx}" name="rejectDetails[${idx}][grade]" value="${detail.grade}"><input type="text" class="form-control" value="${detail.grade}" readonly>
              </td>
              <td class="wd-gross" data-label="<?=$languageArray['gross_code'][$language]?>"><input type="number" class="form-control" id="gross${idx}" name="rejectDetails[${idx}][gross]" value="${(parseFloat(detail.gross)||0).toFixed(2)}" step="0.01"></td>
              <td class="wd-tare" data-label="<?=$languageArray['tare_code'][$language]?>"><input type="number" class="form-control" id="tare${idx}" name="rejectDetails[${idx}][tare]" value="${(parseFloat(detail.tare)||0).toFixed(2)}" step="0.01"></td>
              <td class="wd-net" data-label="<?=$languageArray['net_code'][$language]?>"><input type="number" class="form-control" id="net${idx}" name="rejectDetails[${idx}][net]" value="${(parseFloat(detail.net)||0).toFixed(2)}" readonly></td>
              <td class="wd-currency" data-label="<?=$languageArray['currency_code'][$language]?>" ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '' : 'style="display:none"'}>
                <select class="form-control select2" id="currency${idx}" name="rejectDetails[${idx}][currency]" ${allowPrice == 'Y' && userAllowPrice == 'Y' ? 'required' : ''}>
                  <option value="" selected disabled><?=htmlspecialchars($languageArray['select_currency_code'][$language] ?? 'Select Currency', ENT_QUOTES)?></option>
                  <?php while($rowCurrency=mysqli_fetch_assoc($currency4)){ ?>
                    <option value="<?=$rowCurrency['id'] ?>" data-currency="<?=$rowCurrency['currency'] ?>"><?=$rowCurrency['currency'] ?></option>
                  <?php } ?>
                </select>
              </td>
              <td class="wd-price" data-label="<?=$languageArray['price_code'][$language]?>" ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '' : 'style="display:none"'}><input type="number" class="form-control" id="price${idx}" name="rejectDetails[${idx}][price]" value="${parseFloat(detail.price)||0}" readonly></td>
              <td class="wd-before" data-label="<?=$languageArray['before_disc_code'][$language] ?? 'Before Disc'?>" ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '' : 'style="display:none"'}><input type="number" class="form-control" id="before_discount${idx}" name="rejectDetails[${idx}][before_discount]" value="${(parseFloat(detail.before_discount)||0).toFixed(2)}" readonly></td>
              <td class="wd-discount" data-label="<?=$languageArray['discount_code'][$language] ?? 'Discount'?>" ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '' : 'style="display:none"'}>
                <div class="input-group">
                  <select class="form-control" id="discount_type${idx}" name="rejectDetails[${idx}][discount_type]" style="max-width:60px;">
                    <option value="fixed" ${(detail.discount_type||'fixed')==='fixed'?'selected':''}>Fix</option>
                    <option value="percent" ${detail.discount_type==='percent'?'selected':''}>%</option>
                  </select>
                  <input type="number" class="form-control" id="discount${idx}" name="rejectDetails[${idx}][discount]" value="${(parseFloat(detail.discount)||0).toFixed(2)}" step="0.01">
                </div>
              </td>
              <td class="wd-total" data-label="<?=$languageArray['total_code'][$language]?>" ${allowPrice == 'Y' && userAllowPrice == 'Y' ? '' : 'style="display:none"'}><input type="number" class="form-control" id="total${idx}" name="rejectDetails[${idx}][total]" value="${(parseFloat(detail.total)||0).toFixed(2)}" readonly></td>
              <td class="wd-time" data-label="<?=$languageArray['time_code'][$language]?>"><input type="time" class="form-control" id="time${idx}" name="rejectDetails[${idx}][time]" value="${detail.time}"></td>
              <td class="wd-photo" ${allowPhoto == 'Y' ? '' : 'style="display:none"'}>
                <input type="hidden" id="photo${idx}" name="rejectDetails[${idx}][photoPath]" value="${detail.photoPath || ''}">
                <input type="file" name="rejectPhotoFiles[${idx}]" id="rejectPhotoFile${idx}" accept=".png,.jpg,.jpeg" style="display:none">
                ${detail.photoPath ? '<a href="php/viewPhoto.php?file=' + detail.photoPath + '" target="_blank" class="btn btn-sm btn-light mr-1" title="<?=htmlspecialchars($languageArray['view_photo_code'][$language] ?? 'View Photo', ENT_QUOTES)?>"><i class="fas fa-image"></i></a>' : ''}
                <button type="button" class="btn btn-modern btn-modern-secondary btn-sm" title="<?=htmlspecialchars($languageArray['capture_photo_code'][$language] ?? 'Capture photo', ENT_QUOTES)?>" aria-label="<?=htmlspecialchars($languageArray['capture_photo_code'][$language] ?? 'Capture photo', ENT_QUOTES)?>" onclick="$(\'#rejectPhotoFile${idx}\').click()"><i class="fas fa-camera"></i></button>
                <span id="rejectPhotoStatus${idx}"></span>
              </td>
              <td class="wd-actions">
                <button type="button" class="btn btn-modern btn-modern-success btn-sm" onclick="acceptRow(this)"><i class="fas fa-check"></i></button>
                <button type="button" class="btn btn-modern btn-modern-danger btn-sm" onclick="removeRejectDetail(this)"><i class="fas fa-trash"></i></button>
              </td>
            </tr>
          `;
          tbody.append(row);
          
          tbody.find(`select[name="rejectDetails[${idx}][currency]"]`).val(detail.currency || defaultCurrencyId);

          // Set the selected value for the grade dropdown
          tbody.find(`select[name="rejectDetails[${idx}][grade]"]`).val(detail.grade);

          totalRejectGross += parseFloat(detail.gross) || 0;
          totalRejectTare += parseFloat(detail.tare) || 0;
          totalRejectNet += parseFloat(detail.net) || 0;
          totalRejectPrice += parseFloat(detail.total) || 0;
        }

        $('#rejectDetailsFooter').find('#totalRejectGross').text(totalRejectGross.toFixed(2));
        $('#rejectDetailsFooter').find('#totalRejectTare').text(totalRejectTare.toFixed(2));
        $('#rejectDetailsFooter').find('#totalRejectNet').text(totalRejectNet.toFixed(2));
        $('#rejectDetailsFooter').find('#totalRejectPrice').text(totalRejectPrice.toFixed(2));
        $('#rejectDetailsTable tr.details').each(function() {
          addWeightRowChrome($(this));
        });
      }

      $('.select2').each(function() {
        $(this).select2({
          allowClear: true,
          placeholder: <?=json_encode($languageArray['please_select_code'][$language] ?? 'Please Select')?>,
          dropdownParent: $('#extendModal .modal-content')
        });
      });

      // Weigh out rows need productsDataByType, so fill them once products are loaded
      weightOutCount = 0;
      var weightOutDetails = obj.message.weightOutDetails || [];

      // Load products by type then show modal
      loadProductsByType('Local', function() {
        for (var o = 0; o < weightOutDetails.length; o++) {
          addWeightOutRow(weightOutDetails[o]);
        }
        updateTotals();
        $('#extendModal').modal('show');
      });

      $('#extendForm').validate({
        errorElement: 'span',
        ignore: [],
        errorPlacement: function (error, element) {
          error.addClass('invalid-feedback').css('display', 'block');
          if (element.hasClass('select2') || element.next('.select2-container').length) {
            error.insertAfter(element.next('.select2-container'));
          } else {
            element.closest('td').append(error);
          }
        },
        highlight: function (element, errorClass, validClass) {
          $(element).addClass('is-invalid');
          openWeightRow($(element).closest('tr.details')); // a collapsed row would hide the error
          if ($(element).hasClass('select2') || $(element).next('.select2-container').length) {
            $(element).next('.select2-container').find('.select2-selection').addClass('is-invalid').css('border-color', '#dc3545');
          }
        },
        unhighlight: function (element, errorClass, validClass) {
          $(element).removeClass('is-invalid');
          $(element).next('.select2-container').find('.select2-selection').removeClass('is-invalid').css('border-color', '');
        }
      });
    }
    else if(obj.status === 'failed'){
      toastr["error"](obj.message, "Failed:");
    }
    else{
      toastr["error"]("Something wrong when pull data", "Failed:");
    }
    $('#spinnerLoading').hide();
  });
}

function deactivate(id) {
  if (confirm('Are you sure you want to delete this item?')) {
    $('#cancelModal').find('#id').val(id);
    $('#cancelModal').modal('show');

    $('#cancelForm').validate({
      errorElement: 'span',
      errorPlacement: function (error, element) {
          error.addClass('invalid-feedback');
          element.closest('.form-group').append(error);
      },
      highlight: function (element, errorClass, validClass) {
          $(element).addClass('is-invalid');
      },
      unhighlight: function (element, errorClass, validClass) {
          $(element).removeClass('is-invalid');
      }
    });
  }
}

// ============================================================================
// PRICING FUNCTIONS
// ============================================================================

// Mirrors roundUnitPrice() in php/lookup.php so screen and invoice agree; whole cents avoid float errors
function roundUnitPrice(price) {
  var cents = Math.round(price * 100);
  switch (roundingMethod) {
    case 'CASH': {
      return Math.floor((cents + 24) / 50) * 50 / 100; // .25 and .75 go down
    }
    case 'ROUND': {
      return Math.floor((cents + 5) / 10) * 10 / 100;
    }
    case 'CEIL': {
      return Math.floor((cents + 9) / 10) * 10 / 100;
    }
    case 'FLOOR': {
      return Math.floor(cents / 10) * 10 / 100;
    }
    default: {
      return price;
    }
  }
}

function formatAveragePrice(totalPrice, totalNet, applyCompanyRounding = true) {
  if (totalNet <= 0) return '0.00';
  var cents = totalPrice / totalNet * 100;
  var price = Math.sign(cents) * Math.round(Math.abs(cents) + Math.abs(cents) * Number.EPSILON) / 100;
  return (applyCompanyRounding ? roundUnitPrice(price) : price).toFixed(2);
}

function formatRoundedTotal(totalPrice, totalNet) {
  return (totalNet * Number(formatAveragePrice(totalPrice, totalNet))).toFixed(2);
}

function calculatePrice(productId, status, customerId, currentGrade, element, overridePrice, forceReplace) {
  var currencyId = element.closest('tr').find('select[name*="[currency]"]').val();

  if (productId && currencyId){
    $('#spinnerLoading').show();

    $.post('php/modules/products/getProduct.php', {userID: productId, status: status, customerID: customerId, grade: currentGrade, currency: currencyId, type: "getPrice"}, function(data){
      var obj = JSON.parse(data);

      if(obj.status === 'success'){
        var pricingType = obj.message.pricingType;
        var existingPrice = element.closest('tr').find('input[id^="price"]').val();
        var price;
        if (overridePrice !== undefined) {
          price = parseFloat(overridePrice) || 0;
        } else if (forceReplace) {
          price = parseFloat(obj.message.price) || 0;
        } else {
          price = (existingPrice !== '' && parseFloat(existingPrice) > 0) ? parseFloat(existingPrice) : (parseFloat(obj.message.price) || 0);
        }
        if (pricingType == 'Float') {
          price = roundUnitPrice(price);
        }
        var net = parseFloat(element.closest('tr').find('input[id^="net"]').val()) || 0;
        var total = (pricingType == 'Float') ? price * net : price;

        element.closest('tr').find('input[id^="fixedfloat"]').val(pricingType);
        element.closest('tr').find('input[id^="price"]').val(price);
        element.closest('tr').find('input[id^="before_discount"]').val(total.toFixed(2));
        var discountType = element.closest('tr').find('select[id^="discount_type"]').val();
        var discount = parseFloat(element.closest('tr').find('input[id^="discount"]').val()) || 0;
        var finalTotal = discountType === 'percent' ? total - (total * discount / 100) : total - discount;
        if (finalTotal < 0) finalTotal = 0;
        element.closest('tr').find('input[name*="[total]"]').val(finalTotal.toFixed(2)).trigger('change');
      }
      else if(obj.status === 'failed'){
        toastr["error"](obj.message, "Failed:");
      }
      else{
        toastr["error"]("Something wrong when delete", "Failed:");
      }
      $('#spinnerLoading').hide();
    });
  }
}

// ============================================================================
// WEIGHT DETAILS TABLE MANAGEMENT
// ============================================================================

var weightRowText = <?=json_encode([
  'item' => $languageArray['item_code'][$language] ?? 'Item',
  'weight' => $languageArray['weight_kg_code'][$language] ?? 'Weight (kg)',
  'pricing' => $languageArray['pricing_code'][$language] ?? 'Pricing',
  'done' => $languageArray['done_code'][$language] ?? 'Done'
])?>;

// Adds the summary line, group labels and Done button to a weigh-in or reject row (safe to call twice)
function addWeightRowChrome(row) {
  if (row.children('td.wd-summary').length > 0) {
    return;
  }
  var showPrice = allowPrice == 'Y' && userAllowPrice == 'Y';
  var cols = ['name', 'gross', 'tare', 'net'];
  if (allowPcsBasket == 'Y') {
    cols.push('pcs');
  }
  if (showPrice) {
    cols = cols.concat(['cur', 'price', 'before', 'disc', 'total']);
  }
  cols.push('time', 'icons');

  var summary = $('<td class="wd-summary"></td>');
  $.each(cols, function(i, col) {
    summary.append($('<span></span>').addClass('ws-' + col));
  });
  summary.find('.ws-icons').html('<i class="fas fa-camera ws-photo mr-2"></i><i class="fas fa-chevron-down"></i>');
  if (allowPhoto != 'Y') {
    summary.find('.ws-photo').hide();
  }
  row.append(summary);

  row.append($('<td class="wd-group wd-group-item"></td>').text(weightRowText.item));
  row.append($('<td class="wd-group wd-group-weight"></td>').text(weightRowText.weight));
  var priceGroup = $('<td class="wd-group wd-group-price"></td>').text(weightRowText.pricing);
  if (!showPrice) {
    priceGroup.hide();
  }
  row.append(priceGroup);

  var discountType = row.find('select[name$="[discount_type]"]');
  var discountToggle = $('<div class="wd-disc-toggle btn-group btn-group-sm mr-2"></div>');
  discountType.find('option').each(function() {
    discountToggle.append($('<button type="button" class="btn btn-outline-secondary"></button>').attr('data-value', $(this).val()).text($(this).text()));
  });
  discountType.after(discountToggle);

  row.find('td.wd-actions').append($('<button type="button" class="btn btn-modern btn-modern-primary btn-sm wd-done" onclick="closeWeightRow(this)"></button>').text(weightRowText.done));
  refreshWeightSummary(row);
}

// Copies the row's current input values into its summary line
function refreshWeightSummary(row) {
  var summary = row.children('td.wd-summary');
  if (summary.length == 0) {
    return;
  }
  var num = function(selector) {
    return parseFloat(row.find(selector).val()) || 0;
  };
  var pickedText = function(selector) {
    var select = row.find(selector);
    if (!select.val()) {
      return '';
    }
    return select.find('option:selected').text();
  };

  // Reject rows have a fixed product and grade instead of selects
  var product = row.find('select[name$="[product]"]').length ? pickedText('select[name$="[product]"]') : row.find('input[name$="[product_name]"]').val();
  var grade = row.find('select[name$="[grade_id]"]').length ? pickedText('select[name$="[grade_id]"]') : row.find('input[name$="[grade]"]').val();
  var name = [product, grade].filter(Boolean).join(' · ');
  var supplier = pickedText('select[name$="[supplier]"]');
  if (supplier) {
    name = supplier + ' — ' + name;
  }
  var before = num('input[name$="[before_discount]"]');
  var discount = num('input[name$="[discount]"]');
  if (row.find('select[name$="[discount_type]"]').val() === 'percent') {
    discount = before * discount / 100;
  }
  var fileInput = row.find('input[type="file"]')[0];
  var hasPhoto = !!row.find('input[name$="[photoPath]"]').val() || !!(fileInput && fileInput.files && fileInput.files.length);

  summary.find('.ws-name').text(name || '—');
  summary.find('.ws-gross').text(num('input[name$="[gross]"]').toFixed(2));
  summary.find('.ws-tare').text(num('input[name$="[tare]"]').toFixed(2));
  summary.find('.ws-net').text(num('input[name$="[net]"]').toFixed(2));
  summary.find('.ws-pcs').text(parseInt(row.find('input[name$="[no_basket]"]').val()) || 0);
  summary.find('.ws-cur').text(pickedText('select[name$="[currency]"]'));
  summary.find('.ws-price').text(num('input[name$="[price]"]').toFixed(2));
  summary.find('.ws-before').text(before.toFixed(2));
  summary.find('.ws-disc').text(discount.toFixed(2));
  summary.find('.ws-total').text(num('input[name$="[total]"]').toFixed(2));
  summary.find('.ws-time').text(row.find('input[name$="[time]"]').val() || '');
  summary.find('.ws-photo').toggleClass('text-success', hasPhoto);

  var currency = pickedText('select[name$="[currency]"]');
  var pricingLabel = weightRowText.pricing;
  if (currency) {
    pricingLabel += ' (' + currency + ')';
  }
  row.children('td.wd-group-price').text(pricingLabel);
  var discountType = row.find('select[name$="[discount_type]"]').val();
  row.find('.wd-disc-toggle .btn').each(function() {
    $(this).toggleClass('active', $(this).attr('data-value') === discountType);
  });
}

// Only one row per table is open for editing at a time
function openWeightRow(row) {
  row.siblings('tr.editing').removeClass('editing');
  row.addClass('editing');
}

function closeWeightRow(button) {
  var row = $(button).closest('tr');
  row.removeClass('editing');
  refreshWeightSummary(row);
}

function rejectRow(button) {
  var row = $(button).closest('tr');
  var supplierCell = row.children('td.processing-col');
  supplierCell.find('select').each(function() {
    if ($(this).hasClass('select2-hidden-accessible')) {
      $(this).select2('destroy');
    }
  });
  supplierCell.remove();
  var rejectIndex = $('#rejectDetailsTable tr').length;
  
  row.find('input[type="hidden"], input[type="number"], input[type="time"], select').each(function() {
    var name = $(this).attr('name');
    var id = $(this).attr('id');
    if(name) {
      var newName = name.replace('weightDetails', 'rejectDetails').replace(/\[\d+\]/, '[' + rejectIndex + ']');
      $(this).attr('name', newName);
    }
    if(id) {
      $(this).attr('id', id.replace(/\d+$/, rejectIndex));
    }
  });

  // Rename file input from photoFiles to rejectPhotoFiles
  row.find('input[type="file"]').each(function() {
    var name = $(this).attr('name');
    if(name) {
      $(this).attr('name', name.replace('photoFiles', 'rejectPhotoFiles').replace(/\[\d+\]/, '[' + rejectIndex + ']'));
    }
  });

  // Hardcode product and grade to REJECT
  row.find('input[name*="[product]"]').val('35');
  row.find('input[name*="[product_name]"]').val('REJECT (拒收)');
  row.find('input[name*="[product_desc]"]').val('REJ');
  row.find('input[name*="[isRejected]"]').val('YES');

  // Replace product_name select/text with static display
  var productCell = row.find('select[name*="[product_name]"]').closest('td');
  if(productCell.length) {
    productCell.find('select').select2('destroy').remove();
    productCell.text('REJECT (拒收)');
    $('<input>').attr({type:'hidden', name:'rejectDetails['+rejectIndex+'][product_name]', value:'REJECT (拒收)'}).appendTo(productCell);
  }

  // Replace grade select with static display
  var gradeCell = row.find('select[name*="[grade]"]').closest('td');
  if(gradeCell.length) {
    gradeCell.find('select').select2('destroy').remove();
    gradeCell.text('REJ');
    $('<input>').attr({type:'hidden', name:'rejectDetails['+rejectIndex+'][grade]', value:'REJ'}).appendTo(gradeCell);
  }

  row.find('button[onclick*="rejectRow"]').replaceWith('<button type="button" class="btn btn-modern btn-modern-success btn-sm" onclick="acceptRow(this)"><i class="fas fa-check"></i></button>');
  row.find('button[onclick*="removeWeightDetail"]').attr('onclick', 'removeRejectDetail(this)');
  
  row.removeClass('editing');
  $('#rejectDetailsTable').append(row);
  reindexWeightDetails();
  reindexRejectDetails();
  updateTotals();
}

function acceptRow(button) {
  var row = $(button).closest('tr');
  var weightIndex = $('#weightDetailsTable tr').length;
  
  row.find('input[type="hidden"], input[type="number"], input[type="time"], select').each(function() {
    var name = $(this).attr('name');
    var id = $(this).attr('id');
    if(name) {
      var newName = name.replace('rejectDetails', 'weightDetails').replace(/\[\d+\]/, '[' + weightIndex + ']');
      $(this).attr('name', newName);
    }
    if(id) {
      $(this).attr('id', id.replace(/\d+$/, weightIndex));
    }
  });

  // Rename file input from rejectPhotoFiles to photoFiles
  row.find('input[type="file"]').each(function() {
    var name = $(this).attr('name');
    if(name) {
      $(this).attr('name', name.replace('rejectPhotoFiles', 'photoFiles').replace(/\[\d+\]/, '[' + weightIndex + ']'));
    }
  });
  
  // Rows added directly as reject have a fixed product and grade, so give them the weigh-in fields
  var needsProduct = row.find('select[name$="[product]"]').length == 0;
  if (needsProduct) {
    var idx = weightCount++;
    var namePrefix = 'weightDetails[' + weightIndex + ']';
    row.find('input[name$="[product]"]').remove();
    // On saved rows these sit in the cells emptied below
    row.find('input[name$="[product_desc]"]').after(row.find('input[name$="[product_name]"], input[name$="[grade]"]').val(''));
    row.children('td.wd-product').empty().append($('<select class="form-control select2" required></select>').attr({id: 'product' + idx, name: namePrefix + '[product]'}).html(buildProductOptions()));
    row.children('td.wd-grade').empty().append($('<select class="form-control select2" required></select>').attr({id: 'grade_id' + idx, name: namePrefix + '[grade_id]'}).html(buildGradeOptions('')));
    row.children('td.wd-sel').css('text-align', 'center').html('<input type="checkbox" id="weightCheckbox' + idx + '">');
    row.find('input[name$="[gross]"]').attr({required: true, min: '0.01'});
    row.find('input[name$="[net]"], input[name$="[price]"]').prop('readonly', false);
    var pcsCell = $('<td class="wd-pcs"></td>').attr('data-label', <?=json_encode($languageArray['pcs_basket_code'][$language] ?? 'Pcs/Basket')?>);
    pcsCell.append($('<input type="number" class="form-control" step="1" min="0" value="0">').attr({id: 'no_basket' + idx, name: namePrefix + '[no_basket]'}));
    pcsCell.toggle(allowPcsBasket == 'Y');
    row.children('td.wd-net').after(pcsCell);
  }

  // Undo the REJECT values set by rejectRow
  var productName = row.find('select[name$="[product]"] option:selected').attr('data-name') || '';
  row.find('input[name$="[product_name]"], input[name$="[product_desc]"]').val(productName);
  row.find('input[name$="[isRejected]"]').val('NO');

  row.find('button[onclick*="acceptRow"]').replaceWith('<button type="button" class="btn btn-modern btn-modern-warning btn-sm" onclick="rejectRow(this)"><i class="fas fa-times"></i></button>');
  row.find('button[onclick*="removeRejectDetail"]').attr('onclick', 'removeWeightDetail(this)');
  
  row.removeClass('editing');
  $('#weightDetailsTable').append(row);
  addRowSupplierCell(row, '', false);
  addWeightRowChrome(row);
  reindexWeightDetails();
  reindexRejectDetails();
  updateTotals();
  // Initialize Select2 for the moved row's select elements
  row.find('.select2').each(function() {
    $(this).select2({
      allowClear: true,
      placeholder: <?=json_encode($languageArray['please_select_code'][$language] ?? 'Please Select')?>,
      dropdownParent: $('#extendModal .modal-content'),
      width: '100%'
    });
  });
  if (needsProduct) {
    openWeightRow(row);
  }
}

function reindexWeightDetails() {
  $('#weightDetailsTable tr').each(function(index) {
    $(this).find('input, select').each(function() {
      var name = $(this).attr('name');
      if(name) {
        $(this).attr('name', name.replace(/\[\d+\]/, '[' + index + ']'));
      }
    });
  });
}

function reindexRejectDetails() {
  $('#rejectDetailsTable tr').each(function(index) {
    $(this).find('input, select').each(function() {
      var name = $(this).attr('name');
      if(name) {
        $(this).attr('name', name.replace(/\[\d+\]/, '[' + index + ']'));
      }
    });
  });
}

function removeWeightDetail(button) {
  $(button).closest('tr').remove();
  reindexWeightDetails();
  updateTotals();
}

function removeRejectDetail(button) {
  $(button).closest('tr').remove();
  reindexRejectDetails();
  updateTotals();
}

function updateTotals() {
  var totalGross = 0, totalTare = 0, totalNet = 0, totalPrice = 0, totalBeforeDiscount = 0, totalDiscount = 0, totalBasket = 0;
  $('#weightDetailsTable tr').each(function() {
    totalGross += parseFloat($(this).find('input[name*="[gross]"]').val() || 0);
    totalTare += parseFloat($(this).find('input[name*="[tare]"]').val() || 0);
    totalNet += parseFloat($(this).find('input[name*="[net]"]').val() || 0);
    totalPrice += parseFloat($(this).find('input[name*="[total]"]').val() || 0);
    totalBeforeDiscount += parseFloat($(this).find('input[name*="[before_discount]"]').val() || 0);
    var discType = $(this).find('select[name*="[discount_type]"]').val();
    var discVal = parseFloat($(this).find('input[name*="[discount]"]').val() || 0);
    var beforeDisc = parseFloat($(this).find('input[name*="[before_discount]"]').val() || 0);
    if (discType === 'percent') {
      totalDiscount += beforeDisc * discVal / 100;
    } else {
      totalDiscount += discVal;
    }
  });
  $('#totalWeightGross').text(totalGross.toFixed(2));
  $('#totalWeightTare').text(totalTare.toFixed(2));
  $('#totalWeightNet').text(totalNet.toFixed(2));
  $('#totalWeightPrice').text(totalPrice.toFixed(2));
  $('#totalWeightUnroundedAveragePrice').text(formatAveragePrice(totalPrice, totalNet, false));
  if (showRoundedTotal) {
    $('#totalWeightAveragePrice').text(formatAveragePrice(totalPrice, totalNet));
    $('#totalWeightRoundedTotal').text(formatRoundedTotal(totalPrice, totalNet));
  }
  $('#totalWeightBeforeDiscount').text(totalBeforeDiscount.toFixed(2));
  $('#totalWeightDiscount').text(totalDiscount.toFixed(2));
  $('#weightDetailsTable tr').each(function() {
    totalBasket += parseInt($(this).find('input[name*="[no_basket]"]').val() || 0);
  });
  $('#totalWeightBasket').text(totalBasket);
  $('#weightDetailsTable tr.details, #rejectDetailsTable tr.details').each(function() {
    refreshWeightSummary($(this));
  });

  var totalRejectGross = 0, totalRejectTare = 0, totalRejectNet = 0, totalRejectPrice = 0, totalRejectBeforeDiscount = 0, totalRejectDiscount = 0;
  $('#rejectDetailsTable tr').each(function() {
    totalRejectGross += parseFloat($(this).find('input[name*="[gross]"]').val() || 0);
    totalRejectTare += parseFloat($(this).find('input[name*="[tare]"]').val() || 0);
    totalRejectNet += parseFloat($(this).find('input[name*="[net]"]').val() || 0);
    totalRejectPrice += parseFloat($(this).find('input[name*="[total]"]').val() || 0);
    totalRejectBeforeDiscount += parseFloat($(this).find('input[name*="[before_discount]"]').val() || 0);
    var discType = $(this).find('select[name*="[discount_type]"]').val();
    var discVal = parseFloat($(this).find('input[name*="[discount]"]').val() || 0);
    var beforeDisc = parseFloat($(this).find('input[name*="[before_discount]"]').val() || 0);
    if (discType === 'percent') {
      totalRejectDiscount += beforeDisc * discVal / 100;
    } else {
      totalRejectDiscount += discVal;
    }
  });
  $('#totalRejectGross').text(totalRejectGross.toFixed(2));
  $('#totalRejectTare').text(totalRejectTare.toFixed(2));
  $('#totalRejectNet').text(totalRejectNet.toFixed(2));
  $('#totalRejectPrice').text(totalRejectPrice.toFixed(2));
  $('#totalRejectBeforeDiscount').text(totalRejectBeforeDiscount.toFixed(2));
  $('#totalRejectDiscount').text(totalRejectDiscount.toFixed(2));

  var totalOutGross = 0, totalOutTare = 0, totalOutNet = 0, totalOutPrice = 0, totalOutBeforeDiscount = 0, totalOutDiscount = 0, totalOutBasket = 0;
  $('#weightOutDetailsTable tr').each(function() {
    totalOutGross += parseFloat($(this).find('input[name*="[gross]"]').val() || 0);
    totalOutTare += parseFloat($(this).find('input[name*="[tare]"]').val() || 0);
    totalOutNet += parseFloat($(this).find('input[name*="[net]"]').val() || 0);
    totalOutPrice += parseFloat($(this).find('input[name*="[total]"]').val() || 0);
    totalOutBeforeDiscount += parseFloat($(this).find('input[name*="[before_discount]"]').val() || 0);
    totalOutBasket += parseInt($(this).find('input[name*="[no_basket]"]').val() || 0);
    var discType = $(this).find('select[name*="[discount_type]"]').val();
    var discVal = parseFloat($(this).find('input[name*="[discount]"]').val() || 0);
    var beforeDisc = parseFloat($(this).find('input[name*="[before_discount]"]').val() || 0);
    if (discType === 'percent') {
      totalOutDiscount += beforeDisc * discVal / 100;
    } else {
      totalOutDiscount += discVal;
    }
  });
  $('#totalOutGross').text(totalOutGross.toFixed(2));
  $('#totalOutTare').text(totalOutTare.toFixed(2));
  $('#totalOutNet').text(totalOutNet.toFixed(2));
  $('#totalOutPrice').text(totalOutPrice.toFixed(2));
  $('#totalOutBeforeDiscount').text(totalOutBeforeDiscount.toFixed(2));
  $('#totalOutDiscount').text(totalOutDiscount.toFixed(2));
  $('#totalOutBasket').text(totalOutBasket);
}

// ============================================================================
// PROCESSING: WEIGH IN (SUPPLIER) / WEIGH OUT (CUSTOMER)
// ============================================================================

// Price list and party for a weight row. PROCESSING prices weigh in from the row's supplier and weigh out from the product default.
function getPricingContext(row) {
  var status = $('#extendModal').find('#status').val();
  var customerId = $('#extendModal').find('#customer').val();
  var supplierId = $('#extendModal').find('#supplier').val();
  var context = { status: status, partyId: customerId };

  if (status == 'PROCESSING') {
    if (row.closest('#weightOutDetailsTable').length) {
      // No customer on PROCESSING: weigh out uses the product's default selling price
      context.status = 'DISPATCH';
      context.partyId = '';
    } else {
      // Weigh In: each row has its own supplier
      context.status = 'RECEIVING';
      context.partyId = row.find('select[name$="[supplier]"]').val() || '';
    }
  } else if (status == 'RECEIVING' || status == 'INCOMING') {
    context.partyId = supplierId;
  }

  return context;
}

// PROCESSING layout: supplier column on Weigh In rows and the Weigh Out section
function toggleProcessingLayout(isProcessing) {
  var modal = $('#extendModal');
  if (isProcessing && modal.find('#weightOutSection').length > 0) {
    modal.find('#weightDetailsTable').closest('table').find('.processing-col').show();
    modal.find('#weightOutSection').show();
    modal.find('#weightDetailsTitle').text(weighInLabel);
  } else {
    modal.find('#weightDetailsTable').closest('table').find('.processing-col').hide();
    modal.find('#weightOutSection').hide();
    modal.find('#weightDetailsTitle').text(weightDetailsLabel);
  }
}

// Supplier cell for a Weigh In row; only visible on PROCESSING
function buildRowSupplierCell(namePrefix, supplierId) {
  var isProcessing = $('#extendModal').find('#status').val() == 'PROCESSING';
  var cell = $('<td class="processing-col wd-supplier"></td>').attr('data-label', "<?=$languageArray['supplier_code'][$language]?>");
  if (!isProcessing) {
    cell.hide();
  }
  var select = $('<select class="form-control select2"></select>').attr('name', namePrefix + '[supplier]').html(supplierOptions);
  if (supplierId) {
    select.val(supplierId);
  }
  cell.append(select);
  return cell;
}

// Give a Weigh In row its supplier cell (after the checkbox cell) if it has none
function addRowSupplierCell(row, supplierId, initSelect2) {
  if (row.children('td.processing-col').length > 0) {
    return;
  }
  var name = row.find('select[name*="[product]"], input[name*="[product]"]').first().attr('name') || '';
  var namePrefix = name.replace(/\[product\]$/, '');
  var cell = buildRowSupplierCell(namePrefix, supplierId);
  row.children('td').first().after(cell);
  if (!initSelect2) {
    return;
  }
  cell.find('select').select2({
    allowClear: true,
    placeholder: "Select Supplier",
    dropdownParent: $('#extendModal .modal-content'),
    width: '100%'
  });
}


// Add a weigh out row; detail is a saved line when editing, null for a new row
function addWeightOutRow(detail) {
  var isNew = !detail;
  if (isNew) {
    var now = new Date();
    detail = {
      product: '', product_name: '', product_desc: '', grade: '', grade_id: '',
      pretare: '0.00', unit: 'Kg', package: '', fixedfloat: '', isedit: 'N',
      reject: '0.00', isRejected: 'NO', gross: 0, tare: 0, net: 0, no_per_basket: 0,
      currency: '', price: 0, before_discount: 0, discount: 0, discount_type: 'fixed', total: 0,
      time: now.getHours().toString().padStart(2, '0') + ':' + now.getMinutes().toString().padStart(2, '0') + ':' + now.getSeconds().toString().padStart(2, '0'),
      photoPath: ''
    };
  }

  var idx = weightOutCount++;
  var rowNum = $('#weightOutDetailsTable tr').length + 1;
  var n = 'weightOutDetails[' + (rowNum - 1) + ']';
  var showPrice = allowPrice == 'Y' && userAllowPrice == 'Y';
  var priceCell = showPrice ? '' : 'style="display:none"';

  var row = `
    <tr class="details">
      <td class="wd-sel" style="text-align: center"></td>
      <td style="display:none">
        <input type="hidden" id="product_nameOut${idx}" name="${n}[product_name]" value="">
        <input type="hidden" id="product_descOut${idx}" name="${n}[product_desc]" value="">
        <input type="hidden" id="pretareOut${idx}" name="${n}[pretare]" value="">
        <input type="hidden" id="unitOut${idx}" name="${n}[unit]" value="">
        <input type="hidden" id="packageOut${idx}" name="${n}[package]" value="">
        <input type="hidden" id="fixedfloatOut${idx}" name="${n}[fixedfloat]" value="">
        <input type="hidden" id="iseditOut${idx}" name="${n}[isedit]" value="">
        <input type="hidden" id="rejectOut${idx}" name="${n}[reject]" value="">
        <input type="hidden" id="isRejectedOut${idx}" name="${n}[isRejected]" value="">
        <input type="hidden" id="gradeOut${idx}" name="${n}[grade]" value="">
      </td>
      <td class="wd-product" data-label="<?=$languageArray['product_code'][$language]?>">
        <select class="form-control select2" id="productOut${idx}" name="${n}[product]">
          ${buildProductOptions()}
        </select>
      </td>
      <td class="wd-grade" data-label="<?=$languageArray['grade_code'][$language]?>">
        <select class="form-control select2" id="grade_idOut${idx}" name="${n}[grade_id]">
          ${buildGradeOptions(detail.product)}
        </select>
      </td>
      <td class="wd-gross" data-label="<?=$languageArray['gross_code'][$language]?>"><input type="number" class="form-control" id="grossOut${idx}" name="${n}[gross]" step="0.01" value="${(parseFloat(detail.gross)||0).toFixed(2)}"></td>
      <td class="wd-tare" data-label="<?=$languageArray['tare_code'][$language]?>"><input type="number" class="form-control" id="tareOut${idx}" name="${n}[tare]" step="0.01" value="${(parseFloat(detail.tare)||0).toFixed(2)}"></td>
      <td class="wd-net" data-label="<?=$languageArray['net_code'][$language]?>"><input type="number" class="form-control" id="netOut${idx}" name="${n}[net]" step="0.01" value="${(parseFloat(detail.net)||0).toFixed(2)}"></td>
      <td class="wd-pcs" data-label="<?=$languageArray['pcs_basket_code'][$language] ?? 'Pcs/Basket'?>" ${allowPcsBasket == 'Y' ? '' : 'style="display:none"'}>
        <input type="number" class="form-control" id="no_basketOut${idx}" name="${n}[no_basket]" step="1" min="0" value="${parseInt(detail.no_per_basket)||0}">
      </td>
      <td class="wd-currency" data-label="<?=$languageArray['currency_code'][$language]?>" ${priceCell}>
        <select class="form-control select2" id="currencyOut${idx}" name="${n}[currency]">${currencyOptions}</select>
      </td>
      <td class="wd-price" data-label="<?=$languageArray['price_code'][$language]?>" ${priceCell}><input type="number" class="form-control" id="priceOut${idx}" name="${n}[price]" step="0.01" value="${(parseFloat(detail.price)||0).toFixed(2)}"></td>
      <td class="wd-before" data-label="<?=$languageArray['before_disc_code'][$language] ?? 'Before Disc'?>" ${priceCell}><input type="number" class="form-control" id="before_discountOut${idx}" name="${n}[before_discount]" step="0.01" value="${(parseFloat(detail.before_discount)||0).toFixed(2)}" readonly></td>
      <td class="wd-discount" data-label="<?=$languageArray['discount_code'][$language] ?? 'Discount'?>" ${priceCell}>
        <div class="input-group">
          <select class="form-control" id="discount_typeOut${idx}" name="${n}[discount_type]" style="max-width:60px;">
            <option value="fixed">Fix</option>
            <option value="percent">%</option>
          </select>
          <input type="number" class="form-control" id="discountOut${idx}" name="${n}[discount]" step="0.01" value="${(parseFloat(detail.discount)||0).toFixed(2)}">
        </div>
      </td>
      <td class="wd-total" data-label="<?=$languageArray['total_code'][$language]?>" ${priceCell}><input type="number" class="form-control" id="totalOut${idx}" name="${n}[total]" step="0.01" value="${(parseFloat(detail.total)||0).toFixed(2)}" readonly></td>
      <td class="wd-time" data-label="<?=$languageArray['time_code'][$language]?>"><input type="time" class="form-control" id="timeOut${idx}" name="${n}[time]" value=""></td>
      <td class="wd-photo" ${allowPhoto == 'Y' ? '' : 'style="display:none"'}>
        <input type="hidden" id="photoOut${idx}" name="${n}[photoPath]" value="">
        <input type="file" name="photoOutFiles[${rowNum - 1}]" id="photoOutFile${idx}" accept=".png,.jpg,.jpeg" style="display:none">
        ${detail.photoPath ? '<a href="php/viewPhoto.php?file=' + encodeURIComponent(detail.photoPath) + '" target="_blank" class="btn btn-sm btn-light mr-1"><i class="fas fa-image"></i></a>' : ''}
        <button type="button" class="btn btn-modern btn-modern-secondary btn-sm" title="<?=htmlspecialchars($languageArray['capture_photo_code'][$language] ?? 'Capture photo', ENT_QUOTES)?>" aria-label="<?=htmlspecialchars($languageArray['capture_photo_code'][$language] ?? 'Capture photo', ENT_QUOTES)?>" onclick="$('#photoOutFile${idx}').click()"><i class="fas fa-camera"></i></button>
        <span id="photoOutStatus${idx}"></span>
      </td>
      <td class="wd-actions">
        <button type="button" class="btn btn-modern btn-modern-danger btn-sm" onclick="removeWeightOutDetail(this)"><i class="fas fa-trash"></i></button>
      </td>
    </tr>
  `;
  $('#weightOutDetailsTable').append(row);
  var newRow = $('#weightOutDetailsTable tr:last');

  // Set saved values with .val() so text from the DB is never parsed as HTML
  newRow.find('input[name$="[product_name]"]').val(detail.product_name || '');
  newRow.find('input[name$="[product_desc]"]').val(detail.product_desc || '');
  newRow.find('input[name$="[pretare]"]').val(detail.pretare || '0.00');
  newRow.find('input[name$="[unit]"]').val(detail.unit || 'Kg');
  newRow.find('input[name$="[package]"]').val(detail.package || '');
  newRow.find('input[name$="[fixedfloat]"]').val(detail.fixedfloat || '');
  newRow.find('input[name$="[isedit]"]').val(detail.isedit || 'N');
  newRow.find('input[name$="[reject]"]').val(detail.reject || '0.00');
  newRow.find('input[name$="[isRejected]"]').val(detail.isRejected || 'NO');
  newRow.find('input[name$="[grade]"]').val(detail.grade || '');
  newRow.find('input[name$="[time]"]').val(detail.time || '');
  newRow.find('input[name$="[photoPath]"]').val(detail.photoPath || '');
  newRow.find('select[name$="[discount_type]"]').val(detail.discount_type || 'fixed');
  if (detail.product) {
    newRow.find('select[name$="[product]"]').val(detail.product);
  }
  if (detail.grade_id) {
    newRow.find('select[name$="[grade_id]"]').val(detail.grade_id);
  }

  newRow.find('.select2').each(function() {
    $(this).select2({
      allowClear: true,
      placeholder: <?=json_encode($languageArray['please_select_code'][$language] ?? 'Please Select')?>,
      dropdownParent: $('#extendModal .modal-content'),
      width: '100%'
    });
  });

  var currencySelect = newRow.find('select[name$="[currency]"]');
  if (isNew) {
    // New row: default currency, which also fetches the product price
    var currencyId = defaultCurrencyId;
    if (currencyId) {
      currencySelect.val(currencyId).trigger('change');
    }
  } else {
    // Saved row: keep the saved price, only refresh the select2 display
    currencySelect.val(detail.currency || defaultCurrencyId).trigger('change.select2');
  }
}

function reindexWeightOutDetails() {
  $('#weightOutDetailsTable tr').each(function(index) {
    $(this).find('input, select').each(function() {
      var name = $(this).attr('name');
      if (name) {
        $(this).attr('name', name.replace(/\[\d+\]/, '[' + index + ']'));
      }
    });
  });
}

function removeWeightOutDetail(button) {
  $(button).closest('tr').remove();
  reindexWeightOutDetails();
  updateTotals();
}

function loadBasketRows(details) {
  $('#basketDetailsTable').empty();
  basketRowCount = 0;
  details.forEach(function(detail) {
    addBasketRow(detail);
  });
  if (details.length == 0) {
    addBasketRow();
  }
  updateBasketTotals();
}

function addBasketRow(detail) {
  var n = 'basketDetails[' + (basketRowCount++) + ']';
  var weight = detail ? (parseFloat(detail.weight) || 0).toFixed(2) : '';
  var count = detail ? (parseInt(detail.count) || 0) : '';
  $('#basketDetailsTable').append(`
    <div class="basket-row d-flex flex-wrap align-items-center py-2 border-bottom">
      <span class="basket-row-no text-muted text-center mr-3"></span>
      <input type="number" class="form-control w-auto text-right mr-2" name="${n}[weight]" step="0.01" min="0" value="${weight}" placeholder="0.00" aria-label="<?=$languageArray['empty_baskets_weight_code'][$language] ?? 'Empty Baskets Weight'?>">
      <span class="basket-row-unit text-muted mr-3">kg</span>
      <span class="basket-row-op text-muted mr-3">&divide;</span>
      <input type="number" class="form-control w-auto text-right mr-2" name="${n}[count]" step="1" min="0" value="${count}" placeholder="0" aria-label="<?=$languageArray['basket_count_code'][$language] ?? 'Basket Count'?>">
      <span class="basket-row-unit text-muted mr-3"><i class="fas fa-shopping-basket"></i></span>
      <span class="basket-row-op text-muted mr-3">=</span>
      <span class="basket-row-avg font-weight-bold mr-3"></span>
      <button type="button" class="btn btn-modern btn-modern-danger btn-sm" onclick="removeBasketRow(this)" title="<?=$languageArray['delete_code'][$language] ?? 'Delete'?>" aria-label="<?=$languageArray['delete_code'][$language] ?? 'Delete'?>"><i class="fas fa-trash"></i></button>
    </div>
  `);
}

function removeBasketRow(button) {
  $(button).closest('.basket-row').remove();
  updateBasketTotals();
}

function updateBasketTotals() {
  // Whole hundredths avoid float errors when rounding the average
  var totalCents = 0, totalCount = 0;
  $('#basketDetailsTable .basket-row').each(function(index) {
    var cents = Math.round((parseFloat($(this).find('input[name$="[weight]"]').val()) || 0) * 100);
    var count = parseInt($(this).find('input[name$="[count]"]').val()) || 0;
    $(this).find('.basket-row-no').text(index + 1);
    $(this).find('.basket-row-avg').text((count > 0 ? Math.round(cents / count) / 100 : 0).toFixed(2) + ' kg');
    totalCents += cents;
    totalCount += count;
  });
  var avg = totalCount > 0 ? Math.round(totalCents / totalCount) / 100 : 0;
  $('#emptyBasketWeight').val((totalCents / 100).toFixed(2));
  $('#basketCount').val(totalCount);
  $('#avgBasketWeight').val(avg.toFixed(2));
}

// A row needs both weight and count, or neither; a half-filled row distorts the average
function checkBasketRows() {
  var badRow = 0;
  $('#basketDetailsTable .basket-row').each(function(index) {
    var weight = parseFloat($(this).find('input[name$="[weight]"]').val()) || 0;
    var count = parseInt($(this).find('input[name$="[count]"]').val()) || 0;
    if (!(weight > 0 && count > 0) && !(weight == 0 && count == 0)) {
      badRow = index + 1;
      return false;
    }
  });
  if (badRow) {
    toastr["error"]("<?=$languageArray['basket_row_incomplete_code'][$language] ?? 'Please fill in both weight and count for basket row'?> " + badRow, "Validation Error:");
    return false;
  }
  return true;
}

// ============================================================================
// PRINT FUNCTIONS
// ============================================================================

function print(id) {
  // Store single ID for print
  $('#printID').val(id);
  $('#printOptionsForm').data('multiPrintIds', null); // Clear multi-print data
  $('#printOptionsModal').modal('show');

  $('#printOptionsForm').validate({
    errorElement: 'span',
    errorPlacement: function (error, element) {
        error.addClass('invalid-feedback');
        element.closest('.form-group').append(error);
    },
    highlight: function (element, errorClass, validClass) {
        $(element).addClass('is-invalid');
    },
    unhighlight: function (element, errorClass, validClass) {
        $(element).removeClass('is-invalid');
    }
  });
}

function printSelected() {
  var selectedIds = [];
  $('#weightTable tbody .rowCheckbox:checked').each(function() {
    selectedIds.push($(this).val());
  });
  if (selectedIds.length === 0) {
    toastr["warning"]("<?=$languageArray['please_select_record_code'][$language] ?? 'Please select at least one record to print.'?>", "Warning:");
    return;
  }
  
  // Max 10 records limit
  if (selectedIds.length > 10) {
    toastr["error"]("<?=$languageArray['max_print_records_code'][$language] ?? 'Maximum 10 records can be printed at once. Please select fewer records.'?>", "Error:");
    return;
  }
  
  // Store selected IDs for multi-print processing
  $('#printOptionsForm').data('multiPrintIds', selectedIds);
  $('#printID').val(''); // Clear single ID
  $('#printOptionsModal').modal('show');
  
  $('#printOptionsForm').validate({
    errorElement: 'span',
    errorPlacement: function (error, element) {
        error.addClass('invalid-feedback');
        element.closest('.form-group').append(error);
    },
    highlight: function (element, errorClass, validClass) {
        $(element).addClass('is-invalid');
    },
    unhighlight: function (element, errorClass, validClass) {
        $(element).removeClass('is-invalid');
    }
  });
}

// Reusable print preview function for single record
function openPrintPreview(printHtml, paperSize) {
  var printWindow = window.open('', '', 'height=' + screen.height + ',width=' + screen.width);
  printWindow.document.write(printHtml);
  printWindow.document.close();
  
  if (paperSize == 'A5') {
    // A5: Wait for all QR images to load
    var qrImages = printWindow.document.querySelectorAll('.qr-block img');
    if (qrImages.length > 0) {
      var loadedCount = 0;
      var totalImages = qrImages.length;
      var allLoaded = function() {
        loadedCount++;
        if (loadedCount >= totalImages) {
          setTimeout(function() {
            printWindow.print();
            printWindow.close();
          }, 300);
        }
      };
      qrImages.forEach(function(img) {
        if (img.complete) {
          allLoaded();
        } else {
          img.onload = allLoaded;
          img.onerror = allLoaded;
        }
      });
      // Fallback timeout
      setTimeout(function() {
        if (loadedCount < totalImages) {
          printWindow.print();
          printWindow.close();
        }
      }, 5000);
    } else {
      setTimeout(function() {
        printWindow.print();
        printWindow.close();
      }, 300);
    }
  } else {
    // A4: Wait for Paged.js to render
    var pollCount = 0;
    var poll = setInterval(function() {
      pollCount++;
      var rendered = printWindow.document.querySelector('.pagedjs_pages');
      if (rendered || pollCount > 60) {
        clearInterval(poll);
        setTimeout(function() {
          printWindow.print();
          printWindow.close();
        }, 300);
      }
    }, 200);
  }
}

function openMultiPrintPreview(ids, formData, paperSize) {
  var processedPages = [];
  var currentIndex = 0;
  var totalRecords = ids.length;
  
  $('#spinnerLoading').show();
  
  function processNextRecord() {
    if (currentIndex >= totalRecords) {
      $('#spinnerLoading').hide();
      combineAndPrint(processedPages, paperSize);
      return;
    }
    
    var recordId = ids[currentIndex];
    var singleFormData = formData + '&userID=' + recordId + '&mode=content';
    
    $.post('php/modules/wholesales/print.php', singleFormData, function(data) {
      var obj = JSON.parse(data);
      if (obj.status === 'success') {
        processedPages.push(obj.message);
      }
      currentIndex++;
      processNextRecord();
    }).fail(function() {
      currentIndex++;
      processNextRecord();
    });
  }
  
  processNextRecord();
}

function combineAndPrint(pages, paperSize) {
  if (pages.length === 0) {
    toastr["error"]("<?=$languageArray['no_records_to_print_code'][$language] ?? 'No records to print'?>", "Error:");
    return;
  }
  
  var combinedHtml = '';
  
  if (paperSize == 'A5') {
    combinedHtml = '<html><head><style>' +
      '@page { size: A4 portrait; margin: 0; }' +
      '* { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }' +
      'body { font-family: Arial, sans-serif; font-size: 11px; margin: 0; padding: 0 1mm; background: #fff; }' +
      '.record-section { page-break-after: always; width: 210mm; height: 148mm; overflow: hidden; padding: 5mm 0; }' +
      '.record-section:last-child { page-break-after: avoid; }' +
      '.a5-wrapper { width: 100%; height: 138mm; }' +
      '.slip-border { border: 2px solid #000; padding: 8px; box-sizing: border-box; width: 100%; height: 100%; position: relative; }' +
      '.header-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 6px; }' +
      '.company-name { font-size: 16px; font-weight: bold; }' +
      '.slip-title { font-size: 18px; font-weight: bold; text-decoration: underline; text-align: right; margin-right: 50px; }' +
      '.info-block { display: flex; justify-content: space-between; margin-bottom: 8px; border-bottom: 1px solid #000; padding-bottom: 6px; }' +
      '.info-left { flex: 1; }' +
      '.info-right { text-align: left; }' +
      '.info-row { display: flex; margin-bottom: 3px; }' +
      '.info-label { font-weight: bold; width: 90px; flex-shrink: 0; }' +
      '.info-left .info-label { width: 75px; }' +
      '.info-value { flex: 1; }' +
      'table.items { width: 100%; border-collapse: collapse; margin-bottom: 10px; }' +
      'table.items th { border-bottom: 2px solid #000; padding: 3px 4px; text-decoration: underline; font-weight: bold; text-align: center; font-size: 14px; }' +
      'table.items td { padding: 2px 4px; text-align: center; font-size: 14px; }' +
      '.a5-footer { display: flex; justify-content: space-between; align-items: flex-end; position: absolute; bottom: 8px; left: 8px; right: 8px; }' +
      '.qr-block { }' +
      '.footer-row { }' +
      'table.summary { border-collapse: collapse; }' +
      'table.summary th, table.summary td { border: 1px solid #000; padding: 6px 8px; text-align: center; }' +
      'table.summary th { font-weight: bold; }' +
      'table.summary td { font-weight: bold; }' +
      '@media print { @page { size: A4 portrait; margin: 0; } body { padding: 0 1mm; } }' +
      '</style></head><body>' + pages.join('') + '</body></html>';
  } else {
    combinedHtml = '<html><head><style>' +
      '* { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }' +
      'body { font-family: Arial, sans-serif; font-size: 13px; margin: 0; padding: 10mm; }' +
      '.record-section { page-break-after: always; margin-bottom: 10mm; }' +
      '.record-section:last-child { page-break-after: avoid; }' +
      '.record-header { margin-bottom: 10px; border-bottom: 1px solid #000; padding-bottom: 5px; }' +
      '.header-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 5px; }' +
      '.company-name { font-size: 18px; font-weight: bold; }' +
      '.slip-title { font-size: 20px; font-weight: bold; text-decoration: underline; }' +
      '.info-block { display: flex; justify-content: space-between; }' +
      '.info-row { margin-bottom: 1px; font-size: 12px; display: flex; white-space: nowrap; }' +
      '.info-label { font-weight: bold; width: 95px; display: inline-block; text-align: left; flex-shrink: 0; }' +
      '.info-value { }' +
      '.info-right { }' +
      'table.items { width: 100%; border-collapse: collapse; }' +
      'table.items th { border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 6px 4px; font-weight: bold; text-align: center; font-size: 13px; }' +
      'table.items td { border: none; padding: 4px; text-align: center; font-size: 13px; }' +
      'table.items td:nth-child(2) { text-align: left; }' +
      '.summary-section { margin-top: 20px; display: flex; justify-content: flex-end; }' +
      'table.summary { border-collapse: collapse; }' +
      'table.summary th, table.summary td { border: 1px solid #000; padding: 8px 12px; text-align: center; }' +
      'table.summary th { background: #f0f0f0; font-weight: bold; }' +
      'table.summary td { font-weight: bold; font-size: 13px; }' +
      '.row { display: flex; flex-wrap: wrap; margin-right: -5px; margin-left: -5px; }' +
      '.col-4 { flex: 0 0 33.333333%; max-width: 33.333333%; padding: 0 5px; box-sizing: border-box; }' +
      '.col-8 { flex: 0 0 66.666667%; max-width: 66.666667%; padding: 0 5px; box-sizing: border-box; }' +
      '.mb-1 { margin-bottom: 0.25rem; }' +
      '.mb-3 { margin-bottom: 1rem; }' +
      '.address { font-size: 14px; }' +
      '.header-row { margin-bottom: 5px; font-size: 14px; display: flex; }' +
      '.header-label { width: 120px; flex-shrink: 0; }' +
      '.header-value { flex: 1; }' +
      'table.grade-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }' +
      'table.grade-table th, table.grade-table td { border: 1px solid black; padding: 5px; text-align: center; font-size: 10px; }' +
      'table.grade-table th { background-color: #f0f0f0; }' +
      '.info-section { display: flex; width: 100%; margin-bottom: 3px; border-bottom: 1px solid #000; padding-bottom: 3px; }' +
      '.info-col { flex: 1; padding-right: 6px; }' +
      '.irow { display: flex; margin-bottom: 1px; font-size: 11px; }' +
      '.ilabel { width: 90px; flex-shrink: 0; font-weight: bold; }' +
      '.ivalue { flex: 1; }' +
      '.hrow { display: flex; font-size: 11px; margin-bottom: 2px; }' +
      '.hlabel { width: 90px; flex-shrink: 0; }' +
      '.hvalue { flex: 1; }' +
      '.status-title { font-size: 22px; font-weight: bold; text-align: center; margin-bottom: 4px; }' +
      '@page { size: A4 portrait; margin: 10mm; }' +
      '@media print { body { margin: 0; padding: 0; } }' +
      '</style></head><body>' + pages.join('') + '</body></html>';
  }
  
  var printWindow = window.open('', '_blank', 'height=' + screen.height + ',width=' + screen.width);
  printWindow.document.write(combinedHtml);
  printWindow.document.close();
  
  setTimeout(function() {
    printWindow.focus();
    printWindow.print();
    printWindow.close();
  }, 500);
}

// ============================================================================
// INVOICE EXPORT
// ============================================================================

function exportInvoices() {
  var ids = [];
  $('#weightTable tbody .rowCheckbox:checked').each(function() {
    ids.push($(this).val());
  });
  if (ids.length === 0) {
    toastr["warning"]("Please select at least one invoice.", "Warning:");
    return;
  }
  if (ids.length === 1) {
    printInvoice(ids[0]);
    return;
  }
  $('#spinnerLoading').show();
  var requests = ids.map(function(id) {
    return $.get('php/modules/wholesales/printWholesalesInvoice.php?id=' + id);
  });
  $.when.apply($, requests).then(function() {
    var responses = ids.length === 1 ? [arguments] : Array.from(arguments);
    var combined = '';
    responses.forEach(function(args) {
      var obj = JSON.parse(args[0]);
      if (obj.status === 'success') {
        var parser = new DOMParser();
        var doc = parser.parseFromString(obj.message, 'text/html');
        var body = doc.body.innerHTML;
        combined += '<div style="page-break-after: always;">' + body + '</div>';
      }
    });
    if (combined) {
      var firstObj = JSON.parse(responses[0][0]);
      var firstDoc = new DOMParser().parseFromString(firstObj.message, 'text/html');
      var head = firstDoc.head.innerHTML;
      var printWindow = window.open('', '_blank');
      printWindow.document.write('<html><head>' + head + '</head><body>' + combined + '</body></html>');
      printWindow.document.close();
    }
    $('#spinnerLoading').hide();
  }).fail(function() {
    toastr["error"]("Failed to load invoices.", "Error:");
    $('#spinnerLoading').hide();
  });
}

function printInvoice(id) {
  $.get('php/modules/wholesales/printWholesalesInvoice.php?id=' + id, function(data){
    var obj = JSON.parse(data);
    if(obj.status === 'success') {
      var printWindow = window.open('', '_blank');
      printWindow.document.write(obj.message);
      printWindow.document.close();
    }
    else if(obj.status === 'failed'){
      toastr["error"](obj.message, "Failed:");
    }
    else{
      toastr["error"]("Something wrong when printing invoice", "Failed:");
    }
  });
}

</script>
