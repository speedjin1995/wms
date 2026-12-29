<?php
require_once '../../db_connect.php';
require_once '../../lookup.php';
require_once '../../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

session_start();

$company = $_SESSION['customer'];
$configId = $_GET['configId'] ?? '';
$transactionStatus = $_GET['transactionStatus'] ?? '';
$recordType = $_GET['recordType'] ?? '';

if (empty($configId)) {
    die('Invalid request.');
}

// ─── Fetch integration config from database ───────────────────────────────────

$configStmt = $db->prepare("SELECT * FROM integration_configs WHERE id = ? AND company_id = ? AND deleted = 0");
$configStmt->bind_param('ii', $configId, $company);
$configStmt->execute();
$configResult = $configStmt->get_result();
$configRow = $configResult->fetch_assoc();
$configStmt->close();

if (!$configRow) {
    die('Integration config not found.');
}

$mapping = json_decode($configRow['config_json'], true);
$columns = $mapping['columns'] ?? [];

if (empty($columns)) {
    die('Invalid mapping configuration.');
}

// ─── Build search query (same as export.php) ──────────────────────────────────

$searchQuery = '';

if (!empty($_GET['fromDate'])) {
    $dt = DateTime::createFromFormat('d/m/Y', $_GET['fromDate']);
    $searchQuery .= " AND wholesales.created_datetime >= '" . $dt->format('Y-m-d 00:00:00') . "'";
}

if (!empty($_GET['toDate'])) {
    $dt = DateTime::createFromFormat('d/m/Y', $_GET['toDate']);
    $searchQuery .= " AND wholesales.created_datetime <= '" . $dt->format('Y-m-d 23:59:59') . "'";
}

if (!empty($_GET['transactionStatus']) && $_GET['transactionStatus'] != '-') {
    $searchQuery .= " AND wholesales.status = '" . mysqli_real_escape_string($db, $_GET['transactionStatus']) . "'";
}

if (!empty($_GET['recordType']) && $_GET['recordType'] != '-') {
    $searchQuery .= " AND wholesales.records_type = '" . mysqli_real_escape_string($db, $_GET['recordType']) . "'";
}else{
    $searchQuery .= " AND wholesales.records_type = 'wholesales'";
}

if (!empty($_GET['product']) && $_GET['product'] != '-') {
    $searchQuery .= " AND wholesales.product = '" . mysqli_real_escape_string($db, $_GET['product']) . "'";
}

if (!empty($_GET['category']) && $_GET['category'] != '-') {
    $catProductIds = [];
    $catStmt = $db->prepare("SELECT id FROM products WHERE category = ? AND deleted = '0'");
    $catStmt->bind_param('s', $_GET['category']);
    $catStmt->execute();
    $catResult = $catStmt->get_result();
    while ($catRow = $catResult->fetch_assoc()) {
        $catProductIds[] = $catRow['id'];
    }
    $catStmt->close();
    if (count($catProductIds) > 0) {
        $likeConditions = array_map(fn($id) => "wholesales.weight_details LIKE '%\"product\":\"" . $id . "\"%'", $catProductIds);
        $searchQuery .= " AND (" . implode(' OR ', $likeConditions) . ")";
    } else {
        $searchQuery .= " AND 1=0";
    }
}

if (!empty($_GET['customer']) && $_GET['customer'] != '-') {
    $searchQuery .= " AND wholesales.customer = '" . mysqli_real_escape_string($db, $_GET['customer']) . "'";
}

if (!empty($_GET['supplier']) && $_GET['supplier'] != '-') {
    $searchQuery .= " AND wholesales.supplier = '" . mysqli_real_escape_string($db, $_GET['supplier']) . "'";
}

if (!empty($_GET['vehicle']) && $_GET['vehicle'] != '-') {
    if (in_array($_GET['vehicle'], ['UNKOWN NO', 'OTHERS', 'UNKNOWN'])) {
        if (!empty($_GET['otherVehicle']) && $_GET['otherVehicle'] != '-') {
            $searchQuery .= " AND wholesales.vehicle_no = '" . mysqli_real_escape_string($db, $_GET['otherVehicle']) . "'";
        }
    } else {
        $searchQuery .= " AND wholesales.vehicle_no = '" . mysqli_real_escape_string($db, $_GET['vehicle']) . "'";
    }
}

if (!empty($_GET['checkedBy']) && $_GET['checkedBy'] != '-') {
    $searchQuery .= " AND wholesales.checked_by = '" . mysqli_real_escape_string($db, $_GET['checkedBy']) . "'";
}

if (!empty($_GET['weightedBy']) && $_GET['weightedBy'] != '-') {
    $searchQuery .= " AND wholesales.weighted_by = '" . mysqli_real_escape_string($db, $_GET['weightedBy']) . "'";
}

if (!empty($_GET['location']) && $_GET['location'] != '-') {
    $searchQuery .= " AND wholesales.location = '" . mysqli_real_escape_string($db, $_GET['location']) . "'";
}

if (!empty($_GET['indicator']) && $_GET['indicator'] != '-') {
    $searchQuery .= " and wholesales.indicator = '".$_GET['indicator']."'";
}

if (!empty($_GET['status']) && $_GET['status'] != '-') {
    $searchQuery .= " AND wholesales.deleted = '" . ($_GET['status'] === 'deleted' ? '1' : '0') . "'";
}

// ─── Fetch records ────────────────────────────────────────────────────────────

$isMulti = $_GET['isMulti'] ?? 'N';

if ($isMulti === 'Y') {
    $ids   = $_GET['ids'] ?? '';
    $query = $db->query("SELECT * FROM wholesales WHERE id IN (" . $ids . ")");
} else {
    $query = $db->query("SELECT * FROM wholesales WHERE deleted = '0' AND company = '$company'" . $searchQuery);
}

// ─── Lookup caches ────────────────────────────────────────────────────────────

$customerCache = [];
$supplierCache = [];
$productCache  = [];
$currencyCache = [];

// ─── Resolve a single mapping column value ────────────────────────────────────

function resolveValue($colMap, $row, $detail, $db, &$customerCache, &$supplierCache, &$productCache) {
    $source = $colMap['source'];
    $field  = $colMap['field'] ?? '';
    $value  = $colMap['value'] ?? '';
    $case   = $colMap['case'] ?? null; // 'upper', 'lower', 'title'

    switch ($source) {
        case 'wholesales':
            if ($field === 'created_datetime' && !empty($colMap['format'])) {
                $dt = new DateTime($row[$field]);
                $result = $dt->format($colMap['format']);
            } else {
                $result = $row[$field] ?? '';
            }
            break;

        case 'customer_lookup':
            $customer = getCustomerById($row['customer'], $db, $customerCache);
            $result = $customer[$field] ?? '';
            break;

        case 'supplier_lookup':
            $supplier = getSupplierById($row['supplier'], $db, $supplierCache);
            $result = $supplier[$field] ?? '';
            break;

        case 'currency_lookup':
            $result = searchCurrencyNameById($detail[$field] ?? '', $db);
            break;

        case 'location_lookup':
            $result = searchLocationById($row['location'], $db);
            break;

        case 'product_lookup':
            $productId = $detail['product'] ?? '';
            $product   = getProductById($productId, $db, $productCache);
            $result = $product[$field] ?? '';
            break;

        case 'detail':
            $result = $detail[$field] ?? '';
            break;

        case 'computed':
            if ($field === 'net_minus_reject') {
                $net    = floatval($detail['net']    ?? 0);
                $reject = floatval($detail['reject'] ?? 0);
                $result = $net - $reject;
            } elseif ($field === 'payment_mode' || $field === 'cash_payment') {
                $result = '';
                if (strcasecmp(trim(searchPaymentMethodById($row['payment_method'] ?? '', $db)), 'Cash') === 0) {
                    if ($field === 'payment_mode') {
                        $result = 1;
                    } else {
                        // wholesales.total_price sums unit prices, so total the line amounts instead
                        $lines  = json_decode($row['weight_details'], true) ?: [];
                        $result = round(array_sum(array_map('floatval', array_column($lines, 'total'))), 2);
                    }
                }
            } else {
                $result = '';
            }
            break;

        case 'static':
            $result = $value;
            break;

        default:
            $result = '';
    }

    // Apply case transformation
    if ($case && is_string($result)) {
        switch ($case) {
            case 'upper':
                $result = mb_strtoupper($result);
                break;
            case 'lower':
                $result = mb_strtolower($result);
                break;
            case 'title':
                $result = mb_convert_case($result, MB_CASE_TITLE);
                break;
        }
    }

    return $result;
}

// ─── Build spreadsheet rows ───────────────────────────────────────────────────

$allColumns = array_keys($columns);

$dataRows = [];

if ($query && $query->num_rows > 0) {
    while ($row = $query->fetch_assoc()) {
        $weightDetails = json_decode($row['weight_details'], true) ?: [];

        foreach ($weightDetails as $detail) {
            $dataRow = [];

            foreach ($columns as $col => $colMap) {
                $dataRow[$col] = resolveValue($colMap, $row, $detail, $db, $customerCache, $supplierCache, $productCache);
            }

            $dataRows[] = $dataRow;
        }
    }
}

// ─── Write spreadsheet ────────────────────────────────────────────────────────

$spreadsheet = new Spreadsheet();
$sheet       = $spreadsheet->getActiveSheet();

// Header row
foreach ($allColumns as $colIndex => $colName) {
    $coord = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1) . '1';
    $sheet->setCellValue($coord, $colName);
    $sheet->getStyle($coord)->getFont()->setBold(true);
}

// Data rows
foreach ($dataRows as $rowIndex => $dataRow) {
    foreach ($allColumns as $colIndex => $colName) {
        $coord = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1) . ($rowIndex + 2);
        $sheet->setCellValue($coord, $dataRow[$colName] ?? '');
    }
}

// ─── Output ───────────────────────────────────────────────────────────────────

$label    = $mapping['label'] ?? $configRow['name'];
$fileName = $label . '_' . date('Y-m-d') . '.xlsx';

$writer = new Xlsx($spreadsheet);

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $fileName . '"');
header('Cache-Control: max-age=0');

$writer->save('php://output');
exit;
?>
