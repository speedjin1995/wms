<?php
require_once 'php/db_connect.php';
require_once 'php/lookup.php';
session_start();

if (!isset($_SESSION['userID'])) {
    echo '<script>window.location.href = "login.html";</script>';
    exit;
}

$company       = $_SESSION['customer'];
$role          = $_SESSION['role'] ?? 'NORMAL';
// Language
$language = $_SESSION['language'];
$languageArray = $_SESSION['languageArray'];

$companyFilter = ($role != 'SADMIN') ? "AND company = '$company'" : '';
$categoryFilter = ($role != 'SADMIN') ? "AND p.customer = '$company'" : '';

$categories = $db->query("SELECT DISTINCT c.id, c.category_name FROM categories c INNER JOIN products p ON p.category = c.id WHERE c.deleted = 0 AND p.deleted = 0 $categoryFilter ORDER BY c.category_name ASC");
$products   = $db->query("SELECT id, product_name, category FROM products WHERE deleted = 0 " . (($role != 'SADMIN') ? "AND customer = '$company'" : '') . " ORDER BY product_name ASC");
$grades     = $db->query("SELECT id, units FROM grades WHERE deleted = 0 " . (($role != 'SADMIN') ? "AND customer = '$company'" : '') . " ORDER BY units ASC");

$totalRaw    = $db->query("SELECT COALESCE(SUM(balance),0) as total FROM raw_stock_balance WHERE deleted=0 $companyFilter")->fetch_assoc()['total'];
$totalGraded = $db->query("SELECT COALESCE(SUM(balance),0) as total FROM grading_stock_balance WHERE deleted=0 $companyFilter")->fetch_assoc()['total'];
$totalBoxes  = $db->query("SELECT COALESCE(SUM(box_quantity),0) as total FROM stock_balances WHERE deleted=0 AND box_quantity > 0 $companyFilter")->fetch_assoc()['total'];

$grandTotal  = floatval($totalRaw) + floatval($totalGraded);
$rawPct      = $grandTotal > 0 ? round((floatval($totalRaw)    / $grandTotal) * 100) : 0;
$gradedPct   = $grandTotal > 0 ? round((floatval($totalGraded) / $grandTotal) * 100) : 0;
$packedPct   = $totalBoxes > 0 ? min(100, round($totalBoxes / 10)) : 0;
?>

<style>
/* ── Font ─────────────────────────────────────────── */
#stockDashboardWrap, #stockDashboardWrap *:not(i):not(.fas):not(.far):not(.fab) {
  font-family: 'Source Sans Pro', Assistant, sans-serif;
}
/* ── Design tokens ─────────────────────────────────────── */
:root {
  --sd-bg:       #F0F2F5;
  --sd-card:     #FFFFFF;
  --sd-border:   #E2E8F0;
  --sd-muted:    #64748B;
  --sd-fg:       #0F172A;
  --sd-secondary:#F1F5F9;
  --sd-accent:   #003392;
  --sd-radius:   10px;
  --sd-blue:     #3B82F6;
  --sd-amber:    #F59E0B;
  --sd-emerald:  #10B981;
}

/* ── Page wrapper ──────────────────────────────────────── */
#stockDashboardWrap {
  /*background: var(--sd-bg);*/
  padding: 0px;
  /*font-size: 14px;*/
}

.custom-container-fluid {
  padding-left: 0px;
  padding-right: 0px;
}

/* ── Action bar ──────────────────────────────────────── */
.sd-action-bar {
  background: #fff;
  padding: 25px;
  border-radius: 5px;
}

.sd-page-title {
  font-size: 20px;
  line-height: 25px;
  letter-spacing: 0.75px;
  font-weight: 700;
  color: #1a1a1a;
  margin: 0;
}

.sd-subtitle {
  color: #D9A82D;
  font-size: 14px;
  line-height: 22px;
  letter-spacing: 0.75px;
  font-weight: 400;
  margin: 5px 0 0;
  text-transform: capitalize;
}

/* ── Tab switcher ──────────────────────────────────────── */
.sd-tabs {
  display: flex;
  gap: 5px;
  background: #fff;
  border: 1px solid #E3C66A;
  border-radius: 5px;
  padding: 5px;
}

.sd-tab {
  padding: 5px 15px;
  border-radius: 5px;
  font-size: 14px;
  font-weight: 700;
  border: none;
  background: transparent;
  color: #1a1a1a;
  cursor: pointer;
  transition: all .15s;
  white-space: nowrap;
}

.sd-tab:hover, .sd-tab.active {
  background: #E3C66A;
  color: #fff;
}

.sd-tab.active {
  box-shadow: 0 1px 4px rgba(0, 0, 0, .25);
}

.btn-outline-secondary {
  color: #EA580C;
  border: 1px solid #EA580C;
  border-radius: 5px;
  font-size: 14px;
  line-height: 22px;
  display: flex;
  justify-content: center;
  align-items: center;
  padding: 5px;
  width: 40px;
  height: 40px;
}

.btn-outline-secondary:hover {
  color: #fff;
  background: #EA580C;
}

/* ── KPI Cards ─────────────────────────────────────────── */
.custom-data-box {
  margin-top: 25px;
  margin-bottom: 25px;
}

.sd-kpi {
  background: #fff;
  border: 1px solid #fff;
  border-radius: 5px;
  padding: 15px;
  display: flex;
  flex-direction: column;
  gap: 15px;
  /* box-shadow: 0 1px 3px rgba(0, 0, 0, .06); */
  transition: box-shadow .2s;
}
.sd-kpi:hover {
  box-shadow: 0px 0px 10px 0px rgba(227, 198, 106, 1);
}

.sd-kpi-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
}

.sd-kpi-icon {
  width: 40px;
  height: 40px;
  border-radius: 5px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 16px;
}

.sd-kpi-icon.blue {
  background: #EFF6FF;
  color: var(--sd-blue);
}

.sd-kpi-icon.amber {
  background: #FFFBEB;
  color: var(--sd-amber);
}

.sd-kpi-icon.emerald {
  background: #ECFDF5;
  color: var(--sd-emerald);
}

.sd-kpi-badge {
  font-size: 12px;
  line-height: 20px;
  letter-spacing: 0.75px;
  font-weight: 700;
  padding: 2.5px 7.5px;
  border-radius: 999px;
}

.sd-kpi-badge.blue {
  background: #EFF6FF;
  color: #1D4ED8;
}

.sd-kpi-badge.amber {
  background: #FFFBEB;
  color: #B45309;
}

.sd-kpi-badge.emerald {
  background: #ECFDF5;
  color: #065F46;
}

.sd-kpi-label {
  font-size: 12px;
  line-height: 20px;
  color: #D9A82D;
  text-transform: uppercase;
  letter-spacing: 0.75px;
  font-weight: 400;
  margin: 0;
}

.sd-kpi-value {
  font-size: 25px;
  line-height: 30px;
  letter-spacing: 0.75px;
  font-weight: 700;
  color: #1a1a1a;
}

.sd-kpi-unit {
  font-size: 14px;
  line-height: 22px;
  letter-spacing: 0.75px;
  font-weight: 400;
  color: #1a1a1a;
  margin-left: 5px;
}

.sd-kpi-bar {
  height: 5px;
  border-radius: 999px;
  background: var(--sd-border);
  overflow: hidden;
}

.sd-kpi-bar-fill {
  height: 100%;
  border-radius: 999px;
  transition: width .6s ease;
}

.blue-fill {
  background: var(--sd-blue);
}

.amber-fill {
  background: var(--sd-amber);
}

.emerald-fill {
  background: var(--sd-emerald);
}

/* ── Summary bar ───────────────────────────────────────── */
.sd-summary-bar {
  background: #fff;
  border: 1px solid #fff;
  border-radius: 5px;
  padding: 25px;
  flex-wrap: wrap;
  align-items: center;
  gap: 15px;
  margin-bottom: 25px;
}

.sd-summary-bar-title {
  display: flex;
  align-items: center;
  gap: 10px;
  color: #1a1a1a;
  font-size: 20px;
  line-height: 25px;
  letter-spacing: 0.75px;
  font-weight: 700;
  margin-bottom: 5px;
}

.sd-summary-items {
  display: flex;
  flex-wrap: wrap;
  gap: 15px;
}

.sd-summary-item {
  display: flex;
  align-items: center;
  gap: 10px;
}

.sd-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  flex-shrink: 0;
}

.sd-dot.blue {
  background: var(--sd-blue);
}

.sd-dot.amber {
  background: var(--sd-amber);
}

.sd-dot.emerald {
  background: var(--sd-emerald);
}

.sd-summary-item-label {
  font-size: 14px;
  line-height: 22px;
  letter-spacing: 0.75px;
  font-weight: 400;
  color: #D9A82D;
}

.sd-summary-item-val {
  font-size: 14px;
  line-height: 22px;
  letter-spacing: 0.75px;
  font-weight: 700;
  color: #1a1a1a;
}

.sd-mini-bar {
  width: 60px;
  height: 6px;
  border-radius: 999px;
  background: var(--sd-border);
  overflow: hidden;
}

.sd-mini-bar-fill {
  height: 100%;
  border-radius: 999px;
}

.sd-summary-meta {
  margin-left: auto;
  font-size: 12px;
  line-height: 20px;
  letter-spacing: 0.75px;
  font-weight: 400;
  color: #1a1a1a;
}

/* ── Stock table card ──────────────────────────────────── */
.sd-section {
  margin-bottom: 25px;
}

.sd-table-card {
  background: #fff;
  border: 1px solid #fff;
  border-radius: 5px;
  /*box-shadow: 0 1px 3px rgba(0, 0, 0, .06);*/
  overflow: hidden;
}

.sd-table-header {
  padding: 10px 25px;
  border-bottom: 1px solid #fff;
  display: flex;
  align-items: center;
  gap: 10px;
}

.sd-table-header.blue {
  background: rgba(59,130,246,.15);
}

.sd-table-header.amber {
  background: rgba(245,158,11,.15);
}

.sd-table-header.emerald {
  background: rgba(16,185,129,.15);
}

.sd-table-title {
  font-size: 16px;
  line-height: 24px;
  letter-spacing: 0.75px;
  font-weight: 700;
  margin: 0;
}

.sd-table-title.blue {
  color: #2563EB;
}

.sd-table-title.amber {
  color: #B45309;
}

.sd-table-title.emerald {
  color: #065F46;
}

.sd-count-badge {
  margin-left: auto;
  font-size: 12px;
  line-height: 20px;
  letter-spacing: 0.75px;
  color: #1a1a1a;
  background: #fff;
  border: 1px solid #1a1a1a;
  padding: 2.5px 7.5px;
  border-radius: 999px;
}

/* ── Filter bar ────────────────────────────────────────── */
.sd-filter-bar {
  padding: 10px 25px;
  border-bottom: 1px solid #fff;
  background: #F9F7F2;
}

.sd-search-wrap {
  position: relative;
}

.sd-search-wrap .sd-search-icon {
  position: absolute;
  left: 9px;
  top: 50%;
  transform: translateY(-50%);
  color: var(--sd-muted);
  font-size: 11px;
  pointer-events: none;
}

.sd-search-wrap input {
  padding: 10px 10px 10px 30px;
  font-size: 14px;
  line-height: 22px;
  letter-spacing: 0.75px;
  font-weight: 400;
  height: 40px;
  border: 1px solid #E3C66A;
  border-radius: 5px;
  background: #fff;
  color: #1a1a1a;
  width: 100%;
  transition: border-color .15s, box-shadow .15s;
}
.sd-search-wrap input:focus {
  outline: none; 
  border-color: #1a1a1a;
  box-shadow: unset;
}
.sd-filter-bar .form-control {
  font-size: 14px;
  line-height: 22px;
  letter-spacing: 0.75px;
  font-weight: 400;
  border-radius: 5px;
  border-color: #E3C66A;
  background: #fff;
  height: 40px;
}
.sd-filter-bar .form-control:focus {
  border-color: #1a1a1a;
  box-shadow: unset;
}

.sd-filter-bar .select2-container .select2-selection--single {
  height: 40px !important;
  border-color: #E3C66A;
}

.sd-filter-bar .select2-container .select2-selection--single .select2-selection__rendered {
  font-size: 14px;
  line-height: 22px;
  letter-spacing: 0.75px;
  font-weight: 400;
  padding: 0px;
  margin-top: 0px !important;
}

.sd-filter-bar .select2-container .select2-selection--single .select2-selection__arrow {
  height: 40px;
  width: 24px;
}

.sd-filter-bar .select2-container .select2-selection--single .select2-selection__arrow b {
  /*border-width: 6px 5px 0;*/
}

.sd-filter-bar .select2-container .select2-selection__clear {
  font-size: 14px;
  line-height: 22px;
}

.sd-filter-bar .select2-container .select2-selection__placeholder {
  color: rgba(26, 26, 26, .5);
}

/* ── Table styles ──────────────────────────────────────── */
.table-responsive {
  padding: 25px;
}

.sd-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12px;
  line-height: 20px;
  font-weight: 400;
  color: #1a1a1a;
}

.sd-table thead th {
  padding: 10px;
  text-transform: uppercase;
  font-weight: 700;
  white-space: nowrap;
  background: #D9A82D;
  color: #fff;
  font-size: 14px;
  line-height: 22px;
  letter-spacing: 0.75px;
  font-weight: 700;
  text-align: center;
  vertical-align: middle;
  border: 1px solid #fff;
  border-top: 1px solid #D9A82D;
  border-bottom: 1px solid #D9A82D;
}

.sd-table thead th:first-child {
  border-left: 1px solid #D9A82D;
}

.sd-table thead th:last-child {
  border-right: 1px solid #D9A82D;
}

.sd-table thead th.text-right {
  /*text-align: right;*/
}

.sd-table tbody tr {
  border-bottom: 1px solid rgba(226,232,240,.6);
  transition: background .1s;
}

.sd-table tbody tr:hover {
  /*background: rgba(241,245,249,.5);*/
}

.sd-table tbody tr:nth-of-type(odd) {
  background: rgba(26, 26, 26, .15);
}

.sd-table tbody tr:nth-of-type(even) {
  background: #fff;
}

.sd-table tbody td {
  padding: 10px;
  color: #1a1a1a;
  vertical-align: middle;
  border: 1px solid #D9A82D;
  font-size: 12px;
  line-height: 20px;
  letter-spacing: 0.75px;
  font-weight: 400;
}

.sd-table tbody td.text-right {
  text-align: right;
  font-variant-numeric: tabular-nums;
  font-weight: 700;
}

.sd-table tfoot tr:nth-of-type(odd),
.sd-table tfoot tr:nth-of-type(even) {
  background: rgba(227, 198, 106, .25);
  border: 1px solid #D9A82D;
}

.sd-table tfoot tfoot tr th, .sd-table tfoot td {
  border: 1px solid #D9A82D;
  padding: 10px;
  font-size: 12px;
  line-height: 20px;
  letter-spacing: 0.75px;
  font-weight: 700;
  color: #1a1a1a;
}

.sd-table tfoot td {
  /*padding: 10px;
  background: rgba(241,245,249,.4);
  border-top: 2px solid var(--sd-border);
  font-weight: 600;
  color: var(--sd-fg);
  font-size: 12px;*/
}

.sd-table tfoot td.text-right {
  text-align: right;
  font-variant-numeric: tabular-nums;
}

.sd-product-cell {
  display: flex;
  align-items: center;
  gap: 5px;
}

.sd-grade-badge {
  display: inline-block;
  font-size: 12px;
  line-height: 20px;
  letter-spacing: 0.75px;
  border-radius: 5px;
  background: #F9F7F2;
  color: #1a1a1a;
  padding: 5px 15px;
}

.sd-empty {
  padding: 10px;
  text-align: left;
  color: #1a1a1a;
  font-size: 12px;
  line-height: 20px;
  letter-spacing: 0.75px;
  font-weight: 400;
}

/* ── Pagination ────────────────────────────────────────── */
.sd-pagination {
  padding: 10px 25px;
  border-top: 1px solid #fff;
  background: #F9F7F2;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}

.sd-pagination-box {
  gap: 10px;
}

.sd-pag-info {
  font-size: 12px;
  line-height: 20px;
  letter-spacing: 0.75px;
  font-weight: 400;
  color: #1a1a1a;
}

.sd-pag-size {
  display: flex;
  align-items: center;
  gap: 5px;
  font-size: 12px;
  line-height: 20px;
  letter-spacing: 0.75px;
  font-weight: 400;
  color: #1a1a1a;
}

.sd-pag-size select {
  font-size: 12px;
  line-height: 20px;
  letter-spacing: 0.75px;
  font-weight: 400;
  border: 1px solid #E3C66A;
  border-radius: 5px;
  padding: 2.5px;
  background: #fff;
  color: #1a1a1a;
  cursor: pointer;
}

.sd-pag-btns {
  display: flex;
  align-items: center;
  gap: 5px;
}

.sd-pag-btn {
  width: 30px;
  height: 30px;
  border-radius: 5px;
  border: none;
  background: transparent;
  color: #1a1a1a;
  cursor: pointer;
  font-size: 12px;
  line-height: 20px;
  letter-spacing: 0.75px;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all .1s;
}

.sd-pag-btn:hover:not(:disabled) {
  background: transparent;
  color: #1a1a1a;
}

.sd-pag-btn:disabled {
  opacity: .5;
  pointer-events: none;
}

.sd-pag-btn.active {
  background: #1a1a1a;
  color: #fff;
  font-weight: 700;
}
</style>

<!-- Content Header hidden - title handled in action bar -->
<div class="content-header" style="display:none"></div>

<div id="stockDashboardWrap">

  <!-- Action bar -->
  <div class="sd-action-bar">
    <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 15px;">
      <div>
        <h2 class="sd-page-title"><?=$languageArray['stock_balance_code'][$language]?></h2>
        <p class="sd-subtitle"><?=$languageArray['realtime_inventory_code'][$language]?></p>
      </div>
      <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
        <div class="sd-tabs">
          <button class="sd-tab active" data-tab="overview"><?=$languageArray['overview_code'][$language]?></button>
          <button class="sd-tab" data-tab="raw"><?=$languageArray['raw_material_code'][$language]?></button>
          <button class="sd-tab" data-tab="graded"><?=$languageArray['graded_code'][$language]?></button>
          <button class="sd-tab" data-tab="packed"><?=$languageArray['packed_code'][$language]?></button>
        </div>
        <button class="btn btn-sm btn-outline-secondary" id="refreshBtn" title="Refresh">
          <i class="fas fa-redo"></i>
        </button>
        <button class="btn btn-sm custom-export-btn" id="exportBtn">
          <i class="fas fa-file-excel"></i><?=$languageArray['export_excel_code'][$language]?>
        </button>
      </div>
    </div>
  </div>

  <div class="container-fluid custom-container-fluid">

    <!-- KPI Cards -->
    <div class="row custom-data-box">

      <div class="col-12 col-sm-4 mb-3 mb-sm-0">
        <div class="sd-kpi">
          <div class="sd-kpi-top">
            <div class="sd-kpi-icon blue">
              <i class="fas fa-boxes"></i>
            </div>
            <span class="sd-kpi-badge blue" id="kpiBadgeRaw">&#x2191; <?=$languageArray['active_code'][$language]?></span>
          </div>
          <div>
            <p class="sd-kpi-label"><?=$languageArray['total_raw_stock_code'][$language]?></p>
            <div>
              <span class="sd-kpi-value" id="summaryRaw"><?=number_format($totalRaw,2)?></span>
              <span class="sd-kpi-unit">kg</span>
            </div>
          </div>
          <div class="sd-kpi-bar">
            <div class="sd-kpi-bar-fill blue-fill" id="kpiBarRaw" style="width:<?=$rawPct?>%"></div>
          </div>
        </div>
      </div>

      <div class="col-12 col-sm-4 mb-3 mb-sm-0">
        <div class="sd-kpi">
          <div class="sd-kpi-top">
            <div class="sd-kpi-icon amber">
              <i class="fas fa-layer-group"></i>
            </div>
            <span class="sd-kpi-badge amber" id="kpiBadgeGraded"><?=$totalGraded > 0 ? '&#x2191; Active' : '&#x2193; Empty'?></span>
          </div>
          <div>
            <p class="sd-kpi-label"><?=$languageArray['total_graded_stock_code'][$language]?></p>
            <div>
              <span class="sd-kpi-value" id="summaryGraded"><?=number_format($totalGraded,2)?></span>
              <span class="sd-kpi-unit">kg</span>
            </div>
          </div>
          <div class="sd-kpi-bar">
            <div class="sd-kpi-bar-fill amber-fill" id="kpiBarGraded" style="width:<?=$gradedPct?>%"></div>
          </div>
        </div>
      </div>

      <div class="col-12 col-sm-4">
        <div class="sd-kpi">
          <div class="sd-kpi-top">
            <div class="sd-kpi-icon emerald">
              <i class="fas fa-box"></i>
            </div>
            <span class="sd-kpi-badge emerald" id="kpiBadgePacked"><?=$totalBoxes > 0 ? '&#x2191; Active' : '&#x2193; Empty'?></span>
          </div>
          <div>
            <p class="sd-kpi-label"><?=$languageArray['total_packed_stock_code'][$language]?></p>
            <div>
              <span class="sd-kpi-value" id="summaryPacked"><?=number_format($totalBoxes)?></span>
              <span class="sd-kpi-unit"><?=$languageArray['boxes_code'][$language]?></span>
            </div>
          </div>
          <div class="sd-kpi-bar">
            <div class="sd-kpi-bar-fill emerald-fill" id="kpiBarPacked" style="width:<?=$packedPct?>%"></div>
          </div>
        </div>
      </div>

    </div><!-- /row KPI Cards -->

    <!-- Summary bar -->
    <div class="sd-summary-bar">
      <div class="sd-summary-bar-title">
        <i class="fas fa-chart-bar"></i>
        <span><?=$languageArray['stock_summary_code'][$language]?></span>
      </div>
      <div class="sd-summary-items">
        <div class="sd-summary-item">
          <span class="sd-dot blue"></span>
          <span class="sd-summary-item-label"><?=$languageArray['raw_code'][$language]?></span>
          <span class="sd-summary-item-val" id="summaryBarRaw"><?=number_format($totalRaw,2)?> kg</span>
          <div class="sd-mini-bar d-none d-sm-block">
            <div class="sd-mini-bar-fill blue-fill" style="width:<?=$rawPct?>%"></div>
          </div>
        </div>
        <div class="sd-summary-item">
          <span class="sd-dot amber"></span>
          <span class="sd-summary-item-label"><?=$languageArray['graded_code'][$language]?></span>
          <span class="sd-summary-item-val" id="summaryBarGraded"><?=number_format($totalGraded,2)?> kg</span>
          <div class="sd-mini-bar d-none d-sm-block">
            <div class="sd-mini-bar-fill amber-fill" style="width:<?=$gradedPct?>%"></div>
          </div>
        </div>
        <div class="sd-summary-item">
          <span class="sd-dot emerald"></span>
          <span class="sd-summary-item-label"><?=$languageArray['packed_code'][$language]?></span>
          <span class="sd-summary-item-val" id="summaryBarPacked"><?=number_format($totalBoxes)?> <?=$languageArray['boxes_code'][$language]?></span>
          <div class="sd-mini-bar d-none d-sm-block">
            <div class="sd-mini-bar-fill emerald-fill" style="width:<?=$packedPct?>%"></div>
          </div>
        </div>
      </div>
      <div class="sd-summary-meta d-none d-lg-block" id="summaryMeta"></div>
    </div><!-- /summary bar -->

    <?php
    // Build reusable option strings
    ob_start();
    $categories->data_seek(0);
    while ($r = $categories->fetch_assoc()):
    ?>
      <option value="<?=$r['id']?>"><?=htmlspecialchars($r['category_name'])?></option>
    <?php
    endwhile;
    $catOptions = ob_get_clean();

    ob_start();
    $products->data_seek(0);
    while ($r = $products->fetch_assoc()):
    ?>
      <option value="<?=$r['id']?>" data-category="<?=$r['category']?>"><?=htmlspecialchars($r['product_name'])?></option>
    <?php
    endwhile;
    $prodOptions = ob_get_clean();

    ob_start();
    $grades->data_seek(0);
    while ($r = $grades->fetch_assoc()):
    ?>
      <option value="<?=$r['id']?>"><?=htmlspecialchars($r['units'])?></option>
    <?php
    endwhile;
    $gradeOptions = ob_get_clean();
    ?>

    <!-- RAW MATERIAL TABLE -->
    <div id="sectionRaw" class="sd-section">
      <div class="sd-table-card">
        <div class="sd-table-header blue">
          <span class="sd-dot blue"></span>
          <h3 class="sd-table-title blue"><?=$languageArray['raw_material_stock_code'][$language]?></h3>
          <span class="sd-count-badge" id="rawCount">0 <?=$languageArray['items_code'][$language]?></span>
        </div>
        <div class="sd-filter-bar">
          <div class="row align-items-center g-2">
            <div class="col-12 col-sm-3">
              <label style="font-size:11px;color:var(--sd-muted);margin-bottom:2px;"><?=$languageArray['search_code'][$language]?></label>
              <div class="sd-search-wrap">
                <i class="fas fa-search sd-search-icon"></i>
                <input type="text" id="rawSearch" placeholder="Search...">
              </div>
            </div>
            <div class="col-6 col-sm-3">
              <label style="font-size:11px;color:var(--sd-muted);margin-bottom:2px;"><?=$languageArray['category_code'][$language]?></label>
              <select class="form-control form-control-sm select2-filter" id="rawCategoryFilter">
                <option value=""></option>
                <?=$catOptions?>
              </select>
            </div>
            <div class="col-6 col-sm-3">
              <label style="font-size:11px;color:var(--sd-muted);margin-bottom:2px;"><?=$languageArray['product_code'][$language]?></label>
              <select class="form-control form-control-sm select2-filter" id="rawProductFilter">
                <option value=""></option>
                <?=$prodOptions?>
              </select>
            </div>
            <div class="col-6 col-sm-3">
              <label style="font-size:11px;color:var(--sd-muted);margin-bottom:2px;"><?=$languageArray['grade_code'][$language]?></label>
              <select class="form-control form-control-sm select2-filter" id="rawGradeFilter">
                <option value=""></option>
                <?=$gradeOptions?>
              </select>
            </div>
          </div>
        </div>
        <div class="table-responsive">
          <table class="sd-table">
            <thead>
              <tr>
                <th><?=$languageArray['category_code'][$language]?></th>
                <th><?=$languageArray['product_code'][$language]?></th>
                <th id="rawGradeHead"><?=$languageArray['grade_code'][$language]?></th>
                <th class="text-right"><?=$languageArray['balance_code'][$language]?> (kg)</th>
              </tr>
            </thead>
            <tbody id="rawBody">
              <tr>
                <td colspan="4" class="sd-empty">
                  <i class="fas fa-spinner fa-spin mr-1"></i><?=$languageArray['loading_code'][$language]?>...
                </td>
              </tr>
            </tbody>
            <tfoot>
              <tr>
                <td colspan="3" id="rawTotalLabel"><?=$languageArray['total_code'][$language]?></td>
                <td class="text-right" id="rawTotal">0.00</td>
              </tr>
            </tfoot>
          </table>
        </div>
        <div class="sd-pagination" id="rawPagination"></div>
      </div>
    </div><!-- /sectionRaw -->

    <!-- GRADED STOCK TABLE -->
    <div id="sectionGraded" class="sd-section">
      <div class="sd-table-card">
        <div class="sd-table-header amber">
          <span class="sd-dot amber"></span>
          <h3 class="sd-table-title amber"><?=$languageArray['graded_stock_code'][$language]?></h3>
          <span class="sd-count-badge" id="gradedCount">0 <?=$languageArray['items_code'][$language]?></span>
        </div>
        <div class="sd-filter-bar">
          <div class="row align-items-center">
            <div class="col-12 col-sm-3">
              <label style="font-size:11px;color:var(--sd-muted);margin-bottom:2px;"><?=$languageArray['search_code'][$language]?></label>
              <div class="sd-search-wrap">
                <i class="fas fa-search sd-search-icon"></i>
                <input type="text" id="gradedSearch" placeholder="Search...">
              </div>
            </div>
            <div class="col-6 col-sm-3">
              <label style="font-size:11px;color:var(--sd-muted);margin-bottom:2px;"><?=$languageArray['category_code'][$language]?></label>
              <select class="form-control form-control-sm select2-filter" id="gradedCategoryFilter">
                <option value=""></option>
                <?=$catOptions?>
              </select>
            </div>
            <div class="col-6 col-sm-3">
              <label style="font-size:11px;color:var(--sd-muted);margin-bottom:2px;"><?=$languageArray['product_code'][$language]?></label>
              <select class="form-control form-control-sm select2-filter" id="gradedProductFilter">
                <option value=""></option>
                <?=$prodOptions?>
              </select>
            </div>
            <div class="col-6 col-sm-3">
              <label style="font-size:11px;color:var(--sd-muted);margin-bottom:2px;"><?=$languageArray['grade_code'][$language]?></label>
              <select class="form-control form-control-sm select2-filter" id="gradedGradeFilter">
                <option value=""></option>
                <?=$gradeOptions?>
              </select>
            </div>
          </div>
        </div>
        <div class="table-responsive">
          <table class="sd-table">
            <thead>
              <tr>
                <th><?=$languageArray['category_code'][$language]?></th>
                <th><?=$languageArray['product_code'][$language]?></th>
                <th><?=$languageArray['grade_code'][$language]?></th>
                <th class="text-right"><?=$languageArray['balance_code'][$language]?> (kg)</th>
              </tr>
            </thead>
            <tbody id="gradedBody">
              <tr>
                <td colspan="4" class="sd-empty">
                  <i class="fas fa-spinner fa-spin"></i><?=$languageArray['loading_code'][$language]?>...
                </td>
              </tr>
            </tbody>
            <tfoot>
              <tr>
                <td colspan="3"><?=$languageArray['total_code'][$language]?></td>
                <td class="text-right" id="gradedTotal">0.00</td>
              </tr>
            </tfoot>
          </table>
        </div>
        <div class="sd-pagination" id="gradedPagination"></div>
      </div>
    </div><!-- /sectionGraded -->

    <!-- RAW VS GRADED COMPARE -->
    <div id="sectionCompare" class="mb-4 sd-section">
      <div class="sd-table-card">
        <div class="sd-table-header">
          <h3 class="sd-table-title"><?=$languageArray['raw_material_stock_code'][$language]?> vs <?=$languageArray['graded_stock_code'][$language]?></h3>
          <span class="sd-count-badge" id="compareCount">0 <?=$languageArray['items_code'][$language]?></span>
        </div>
        <div class="table-responsive">
          <table class="sd-table">
            <thead>
              <tr>
                <th><?=$languageArray['category_code'][$language]?></th>
                <th><?=$languageArray['product_code'][$language]?></th>
                <th class="text-right"><?=$languageArray['raw_material_stock_code'][$language]?> (kg)</th>
                <th class="text-right"><?=$languageArray['graded_stock_code'][$language]?> (kg)</th>
                <th class="text-right"><?=$languageArray['variance_code'][$language] ?? 'Variance'?> (kg)</th>
              </tr>
            </thead>
            <tbody id="compareBody">
              <tr>
                <td colspan="5" class="sd-empty">
                  <i class="fas fa-spinner fa-spin mr-1"></i><?=$languageArray['loading_code'][$language]?>...
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div><!-- /sectionCompare -->

    <!-- PACKED STOCK TABLE -->
    <div id="sectionPacked" class="sd-section">
      <div class="sd-table-card">
        <div class="sd-table-header emerald">
          <span class="sd-dot emerald"></span>
          <h3 class="sd-table-title emerald"><?=$languageArray['packed_stock_code'][$language]?></h3>
          <span class="sd-count-badge" id="packedCount">0 <?=$languageArray['items_code'][$language]?></span>
        </div>
        <div class="sd-filter-bar">
          <div class="row align-items-center">
            <div class="col-12 col-sm-3">
              <label style="font-size:11px;color:var(--sd-muted);margin-bottom:2px;"><?=$languageArray['search_code'][$language]?></label>
              <div class="sd-search-wrap">
                <i class="fas fa-search sd-search-icon"></i>
                <input type="text" id="packedSearch" placeholder="Search...">
              </div>
            </div>
            <div class="col-6 col-sm-3">
              <label style="font-size:11px;color:var(--sd-muted);margin-bottom:2px;"><?=$languageArray['category_code'][$language]?></label>
              <select class="form-control form-control-sm select2-filter" id="packedCategoryFilter">
                <option value=""></option>
                <?=$catOptions?>
              </select>
            </div>
            <div class="col-6 col-sm-3">
              <label style="font-size:11px;color:var(--sd-muted);margin-bottom:2px;"><?=$languageArray['product_code'][$language]?></label>
              <select class="form-control form-control-sm select2-filter" id="packedProductFilter">
                <option value=""></option>
                <?=$prodOptions?>
              </select>
            </div>
            <div class="col-6 col-sm-3">
              <label style="font-size:11px;color:var(--sd-muted);margin-bottom:2px;"><?=$languageArray['grade_code'][$language]?></label>
              <select class="form-control form-control-sm select2-filter" id="packedGradeFilter">
                <option value=""></option>
                <?=$gradeOptions?>
              </select>
            </div>
          </div>
        </div>
        <div class="table-responsive">
          <table class="sd-table">
            <thead>
              <tr>
                <th><?=$languageArray['category_code'][$language]?></th>
                <th><?=$languageArray['product_code'][$language]?></th>
                <th><?=$languageArray['grade_code'][$language]?></th>
                <th><?=$languageArray['packaging_size_code'][$language]?></th>
                <th class="text-right"><?=$languageArray['balance_code'][$language]?> (<?=$languageArray['boxes_code'][$language]?>)</th>
              </tr>
            </thead>
            <tbody id="packedBody">
              <tr>
                <td colspan="5" class="sd-empty">
                  <i class="fas fa-spinner fa-spin"></i><?=$languageArray['loading_code'][$language]?>...
                </td>
              </tr>
            </tbody>
            <tfoot>
              <tr>
                <td colspan="4"><?=$languageArray['total_code'][$language]?></td>
                <td class="text-right" id="packedTotal">0</td>
              </tr>
            </tfoot>
          </table>
        </div>
        <div class="sd-pagination" id="packedPagination"></div>
      </div>
    </div><!-- /sectionPacked -->

    <div class="text-center" style="font-size: 12px; line-height: 20px; letter-spacing: 0.75px; font-weight: 400; color: #1a1a1a;">
      <?=$languageArray['stockos_code'][$language]?> &middot; <?=$languageArray['data_refreshed_code'][$language]?> <span id="footerUpdated"></span>
    </div>

  </div><!-- /container-fluid -->
</div><!-- /stockDashboardWrap -->

<script>
/* ── State ─────────────────────────────────────────────── */
var rawData    = [];
var gradedData = [];
var stockLevel  = 'GRADE';
var packedData = [];
var rawPage    = 1;
var gradedPage = 1;
var packedPage = 1;
var rawPageSize    = 10;
var gradedPageSize = 10;
var packedPageSize = 10;
var activeTab = 'overview';
$(function() {
  $('.sd-tab').on('click', function() {
    applyTab($(this).data('tab'));
  });

  /* ── Init Select2 ──────────────────────────────────────── */
  $('.select2-filter').each(function() {
    $(this).select2({
      allowClear: true,
      placeholder: 'All',
      width: '100%',
      dropdownParent: $(this).closest('.sd-filter-bar')
    });
  });

  /* ── Search (debounced) ────────────────────────────────── */
  var searchTimer;

  $('#rawSearch').on('input', function() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function() { rawPage = 1; renderRaw(); }, 300);
  });

  $('#gradedSearch').on('input', function() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function() { gradedPage = 1; renderGraded(); }, 300);
  });

  $('#packedSearch').on('input', function() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function() { packedPage = 1; renderPacked(); }, 300);
  });

  /* ── Filter change → reload from server ───────────────── */
  $('#rawCategoryFilter, #rawProductFilter, #rawGradeFilter').on('change', loadRaw);
  $('#gradedCategoryFilter, #gradedProductFilter, #gradedGradeFilter').on('change', loadGraded);
  $('#packedCategoryFilter, #packedProductFilter, #packedGradeFilter').on('change', loadPacked);

  /* ── Refresh ───────────────────────────────────────────── */
  $('#refreshBtn').on('click', function() {
    var $icon = $(this).find('i');
    $icon.addClass('fa-spin');
    $.when(
      $.post('php/stock/getStockDashboard.php', { type: 'raw' },    function(d) { var o = JSON.parse(d); rawData = o.data || []; stockLevel = o.stock_level || stockLevel; }),
      $.post('php/stock/getStockDashboard.php', { type: 'graded' }, function(d) { gradedData = JSON.parse(d).data || []; }),
      $.post('php/stock/getStockDashboard.php', { type: 'packed' }, function(d) { packedData = JSON.parse(d).data || []; })
    ).then(function() {
      applyStockLevel();
      renderRaw();
      renderGraded();
      renderPacked();
      loadCompare();
      setTimestamp();
      $icon.removeClass('fa-spin');
    });
  });

  /* ── Export Excel ──────────────────────────────────────── */
  $('#exportBtn').on('click', function() {
    window.location.href = 'php/stock/exportStockDashboard.php';
  });

  /* ── Init ──────────────────────────────────────────────── */
  setTimestamp();
  bindCascade('rawCategoryFilter',    'rawProductFilter');
  bindCascade('gradedCategoryFilter', 'gradedProductFilter');
  bindCascade('packedCategoryFilter', 'packedProductFilter');
  applyTab('overview');
  loadRaw();
  loadGraded();
  loadPacked();
  loadCompare();
});

/* ── Timestamp ─────────────────────────────────────────── */
function setTimestamp() {
  var now = new Date();
  var s = now.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) +
          ', ' +
          now.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' });
  $('#lastUpdated, #footerUpdated').text(s);
}

/* ── Tab logic ─────────────────────────────────────────── */
function applyTab(tab) {
  activeTab = tab;
  $('#sectionCompare').toggle(tab === 'overview');
  $('.sd-tab').removeClass('active');
  $('.sd-tab[data-tab="' + tab + '"]').addClass('active');

  if (tab === 'overview') {
    $('#sectionRaw, #sectionGraded, #sectionPacked').show();
  } else if (tab === 'raw') {
    $('#sectionRaw').show();
    $('#sectionGraded, #sectionPacked').hide();
  } else if (tab === 'graded') {
    $('#sectionGraded').show();
    $('#sectionRaw, #sectionPacked').hide();
  } else if (tab === 'packed') {
    $('#sectionPacked').show();
    $('#sectionRaw, #sectionGraded').hide();
  }
}

/* ── Category → Product cascade ───────────────────────── */
function bindCascade(catId, prodId) {
  $('#' + catId).on('change', function() {
    var cat   = $(this).val();
    var $prod = $('#' + prodId);

    $prod.select2('destroy');
    $prod.find('option').each(function() {
      if (!$(this).val()) return;
      $(this).toggle(!cat || $(this).data('category') == cat);
    });
    $prod.val('').select2({
      allowClear: true,
      placeholder: 'All',
      width: '100%',
      dropdownParent: $prod.closest('.sd-filter-bar')
    });
  });
}
/* ── Render helpers ────────────────────────────────────── */
function dotCell(color, text) {
  return '<div class="sd-product-cell"><span class="sd-dot ' + color + '"></span>' + escHtml(text) + '</div>';
}

function gradePill(text) {
  return '<span class="sd-grade-badge">' + escHtml(text) + '</span>';
}

function escHtml(s) {
  return $('<div>').text(s || '').html();
}

/* ── Pagination renderer ───────────────────────────────── */
function renderPagination(containerId, total, page, pageSize, onPage, onSize) {
  var totalPages = Math.max(1, Math.ceil(total / pageSize));
  var from = total === 0 ? 0 : (page - 1) * pageSize + 1;
  var to   = Math.min(page * pageSize, total);

  var html = '<div class="d-flex align-items-center sd-pagination-box">' +
              '<span class="sd-pag-info">Showing ' + from + '–' + to + ' of ' + total + '</span>' +
              '<div class="sd-pag-size"><span>Rows:</span>' +
              '<select onchange="(' + onSize.toString() + ')(this.value)">' +
              [5, 10, 25, 50].map(function(s) {
                return '<option value="' + s + '"' + (s === pageSize ? ' selected' : '') + '>' + s + '</option>';
              }).join('') +
              '</select></div></div>';

  var pages = getPageNums(page, totalPages);
  html += '<div class="sd-pag-btns">';
  html += '<button class="sd-pag-btn" onclick="(' + onPage.toString() + ')(1)" ' + (page === 1 ? 'disabled' : '') + '><i class="fas fa-angle-double-left"></i></button>';
  html += '<button class="sd-pag-btn" onclick="(' + onPage.toString() + ')(' + (page - 1) + ')" ' + (page === 1 ? 'disabled' : '') + '><i class="fas fa-angle-left"></i></button>';

  pages.forEach(function(p) {
    if (p === '...') {
      html += '<span class="sd-pag-btn" style="cursor:default">···</span>';
    } else {
      html += '<button class="sd-pag-btn' + (p === page ? ' active' : '') + '" onclick="(' + onPage.toString() + ')(' + p + ')">' + p + '</button>';
    }
  });

  html += '<button class="sd-pag-btn" onclick="(' + onPage.toString() + ')(' + (page + 1) + ')" ' + (page === totalPages ? 'disabled' : '') + '><i class="fas fa-angle-right"></i></button>';
  html += '<button class="sd-pag-btn" onclick="(' + onPage.toString() + ')(' + totalPages + ')" ' + (page === totalPages ? 'disabled' : '') + '><i class="fas fa-angle-double-right"></i></button>';
  html += '</div>';

  $('#' + containerId).html(html);
}

function getPageNums(cur, total) {
  if (total <= 7) {
    var a = [];
    for (var i = 1; i <= total; i++) {
      a.push(i);
    }
    return a;
  }
  var pages = [1];
  if (cur > 3) pages.push('...');
  for (var p = Math.max(2, cur - 1); p <= Math.min(total - 1, cur + 1); p++) {
    pages.push(p);
  }
  if (cur < total - 2) pages.push('...');
  pages.push(total);
  return pages;
}

/* ── Filter helper ─────────────────────────────────────── */
function filterRows(rows, search, cat, prod, grade) {
  return rows.filter(function(r) {
    if (cat         && r.category_id != cat)          return false;
    if (prod        && r.product_id  != prod)         return false;
    if (grade       && r.grade       != grade)        return false;
    if (search) {
      var s = search.toLowerCase();
      if ((r.product_name  || '').toLowerCase().indexOf(s) === -1 &&
          (r.category_name || '').toLowerCase().indexOf(s) === -1) {
        return false;
      }
    }
    return true;
  });
}

/* ── RAW ───────────────────────────────────────────────── */
function renderRaw() {
  var filtered = filterRows(
    rawData,
    $('#rawSearch').val(),
    $('#rawCategoryFilter').val(),
    $('#rawProductFilter').val(),
    $('#rawGradeFilter').val()
  );

  var total = 0;
  filtered.forEach(function(r) {
    total += parseFloat(r.balance) || 0;
  });

  var paged = filtered.slice((rawPage - 1) * rawPageSize, rawPage * rawPageSize);
  var tbody = $('#rawBody').empty();

  if (!paged.length) {
    tbody.append('<tr><td colspan="4" class="sd-empty">No data available</td></tr>');
  } else {
    paged.forEach(function(r) {
      tbody.append(
        '<tr>' +
        '<td>' + escHtml(r.category_name) + '</td>' +
        '<td>' + dotCell('blue', r.product_name) + '</td>' +
        (stockLevel === 'PRODUCT' ? '' : '<td>' + gradePill(r.grade_name) + '</td>') +
        '<td class="text-right">' + parseFloat(r.balance).toFixed(2) + '</td>' +
        '</tr>'
      );
    });
  }

  $('#rawTotal').text(total.toFixed(2));
  $('#rawCount').text(filtered.length + ' items');
  $('#summaryRaw').text(parseFloat(total).toFixed(2));
  $('#summaryBarRaw').text(parseFloat(total).toFixed(2) + ' kg');

  renderPagination(
    'rawPagination', filtered.length, rawPage, rawPageSize,
    function(p) { rawPage = p; renderRaw(); },
    function(s) { rawPageSize = parseInt(s); rawPage = 1; renderRaw(); }
  );
}

function loadRaw() {
  rawPage = 1;
  $.post('php/stock/getStockDashboard.php', {
    type:        'raw',
    category:    $('#rawCategoryFilter').val(),
    product:     $('#rawProductFilter').val(),
    grade:       $('#rawGradeFilter').val()
  }, function(data) {
    var obj = JSON.parse(data);
    rawData = (obj.status === 'success') ? obj.data : [];
    stockLevel = obj.stock_level || 'GRADE';
    applyStockLevel();
    renderRaw();
  });
}

/* ── GRADED ────────────────────────────────────────────── */
function renderGraded() {
  var filtered = filterRows(
    gradedData,
    $('#gradedSearch').val(),
    $('#gradedCategoryFilter').val(),
    $('#gradedProductFilter').val(),
    $('#gradedGradeFilter').val()
  );

  var total = 0;
  filtered.forEach(function(r) {
    total += parseFloat(r.balance) || 0;
  });

  var paged = filtered.slice((gradedPage - 1) * gradedPageSize, gradedPage * gradedPageSize);
  var tbody = $('#gradedBody').empty();

  if (!paged.length) {
    tbody.append('<tr><td colspan="4" class="sd-empty">No data available</td></tr>');
  } else {
    paged.forEach(function(r) {
      tbody.append(
        '<tr>' +
        '<td>' + escHtml(r.category_name) + '</td>' +
        '<td>' + dotCell('amber', r.product_name) + '</td>' +
        '<td>' + gradePill(r.grade_name) + '</td>' +
        '<td class="text-right">' + parseFloat(r.balance).toFixed(2) + '</td>' +
        '</tr>'
      );
    });
  }

  $('#gradedTotal').text(total.toFixed(2));
  $('#gradedCount').text(filtered.length + ' items');
  $('#summaryGraded').text(parseFloat(total).toFixed(2));
  $('#summaryBarGraded').text(parseFloat(total).toFixed(2) + ' kg');

  renderPagination(
    'gradedPagination', filtered.length, gradedPage, gradedPageSize,
    function(p) { gradedPage = p; renderGraded(); },
    function(s) { gradedPageSize = parseInt(s); gradedPage = 1; renderGraded(); }
  );
}

function loadGraded() {
  gradedPage = 1;
  $.post('php/stock/getStockDashboard.php', {
    type:        'graded',
    category:    $('#gradedCategoryFilter').val(),
    product:     $('#gradedProductFilter').val(),
    grade:       $('#gradedGradeFilter').val()
  }, function(data) {
    var obj = JSON.parse(data);
    gradedData = (obj.status === 'success') ? obj.data : [];
    renderGraded();
  });
}

/* ── STOCK LEVEL (PRODUCT / GRADE) ─────────────────────── */
function applyStockLevel() {
  var isProduct = stockLevel === 'PRODUCT';
  $('#rawGradeHead').toggle(!isProduct);
  $('#rawGradeFilter').val('').closest('.col-6').toggle(!isProduct);
  $('#rawTotalLabel').attr('colspan', isProduct ? 2 : 3);
}

/* ── RAW VS GRADED ─────────────────────────────────────── */
function loadCompare() {
  $.post('php/stock/getStockDashboard.php', { type: 'compare' }, function(data) {
    var obj = JSON.parse(data);
    renderCompare((obj.status === 'success') ? obj.data : []);
  });
}

function renderCompare(rows) {
  var tbody = $('#compareBody').empty();

  if (!rows.length) {
    tbody.append('<tr><td colspan="5" class="sd-empty">No data available</td></tr>');
  }
  rows.forEach(function(r) {
    var raw    = parseFloat(r.raw_balance) || 0;
    var graded = parseFloat(r.graded_balance) || 0;
    tbody.append(
      '<tr>' +
      '<td>' + escHtml(r.category_name) + '</td>' +
      '<td>' + dotCell('blue', r.product_name) + '</td>' +
      '<td class="text-right">' + raw.toFixed(2) + '</td>' +
      '<td class="text-right">' + graded.toFixed(2) + '</td>' +
      '<td class="text-right">' + (raw - graded).toFixed(2) + '</td>' +
      '</tr>'
    );
  });
  $('#compareCount').text(rows.length + ' items');
}

/* ── PACKED ────────────────────────────────────────────── */
function renderPacked() {
  var filtered = filterRows(
    packedData,
    $('#packedSearch').val(),
    $('#packedCategoryFilter').val(),
    $('#packedProductFilter').val(),
    $('#packedGradeFilter').val()
  );

  var total = 0;
  filtered.forEach(function(r) {
    total += parseInt(r.box_quantity) || 0;
  });

  var paged = filtered.slice((packedPage - 1) * packedPageSize, packedPage * packedPageSize);
  var tbody = $('#packedBody').empty();

  if (!paged.length) {
    tbody.append('<tr><td colspan="5" class="sd-empty">No data available</td></tr>');
  } else {
    paged.forEach(function(r) {
      tbody.append(
        '<tr>' +
        '<td>' + escHtml(r.category_name) + '</td>' +
        '<td>' + dotCell('emerald', r.product_name) + '</td>' +
        '<td>' + gradePill(r.grade_name) + '</td>' +
        '<td>' + escHtml(r.packaging_name) + '</td>' +
        '<td class="text-right">' + r.box_quantity + '</td>' +
        '</tr>'
      );
    });
  }

  $('#packedTotal').text(total);
  $('#packedCount').text(filtered.length + ' items');
  $('#summaryPacked').text(total);
  $('#summaryBarPacked').text(total + ' boxes');

  renderPagination(
    'packedPagination', filtered.length, packedPage, packedPageSize,
    function(p) { packedPage = p; renderPacked(); },
    function(s) { packedPageSize = parseInt(s); packedPage = 1; renderPacked(); }
  );
}

function loadPacked() {
  packedPage = 1;
  $.post('php/stock/getStockDashboard.php', {
    type:     'packed',
    category: $('#packedCategoryFilter').val(),
    product:  $('#packedProductFilter').val(),
    grade:    $('#packedGradeFilter').val()
  }, function(data) {
    var obj = JSON.parse(data);
    packedData = (obj.status === 'success') ? obj.data : [];
    renderPacked();
  });
}
</script>

