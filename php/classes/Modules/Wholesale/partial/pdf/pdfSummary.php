<?php
// Summary Report — weight-based table grouped by product/grade
// Function

function calculateSubtotals($allRows, $productGradeColumns) {
    $subtotals = ['gradeWeights' => [], 'totalWeight' => 0, 'totalPcsBasket' => 0, 'totalBinWeight' => 0, 'total_reject' => 0, 'actualWeight' => 0, 'totalPrice' => 0, 'actualPrice' => 0];
    $subtotalGradePrice = [];
    $subtotalGradeActualPrice = [];
    $subtotalCurrencyTotals = [];

    foreach ($allRows as $rowData) {
        foreach ($productGradeColumns as $product => $grades) {
            foreach ($grades as $grade) {
                $key = $product.'|'.$grade;
                if (!isset($subtotals['gradeWeights'][$key])) $subtotals['gradeWeights'][$key] = 0;
                $subtotals['gradeWeights'][$key] += ($rowData['gradeWeights'][$key] ?? 0);
                foreach (($rowData['gradePrice'][$key] ?? []) as $cur => $amt) {
                    if (!isset($subtotalGradePrice[$key][$cur])) $subtotalGradePrice[$key][$cur] = 0;
                    $subtotalGradePrice[$key][$cur] += $amt;
                }
                foreach (($rowData['gradeActualPrice'][$key] ?? []) as $cur => $amt) {
                    if (!isset($subtotalGradeActualPrice[$key][$cur])) $subtotalGradeActualPrice[$key][$cur] = 0;
                    $subtotalGradeActualPrice[$key][$cur] += $amt;
                }
            }
        }
        foreach (($rowData['currencyTotals'] ?? []) as $cur => $totals) {
            if (!isset($subtotalCurrencyTotals[$cur])) $subtotalCurrencyTotals[$cur] = ['totalPrice' => 0, 'actualPrice' => 0];
            $subtotalCurrencyTotals[$cur]['totalPrice']  += $totals['totalPrice'];
            $subtotalCurrencyTotals[$cur]['actualPrice'] += $totals['actualPrice'];
        }
        $subtotals['totalWeight']    += $rowData['totalWeight'];
        $subtotals['totalPcsBasket'] += $rowData['totalPcsBasket'];
        $subtotals['totalBinWeight'] += $rowData['totalBinWeight'];
        $subtotals['total_reject']   += $rowData['total_reject'];
        $subtotals['actualWeight']   += $rowData['actualWeight'];
        $subtotals['totalPrice']     += $rowData['totalPrice'];
        $subtotals['actualPrice']    += $rowData['actualPrice'];
    }

    return [$subtotals, $subtotalGradePrice, $subtotalGradeActualPrice, $subtotalCurrencyTotals];
}

// Variables available: $db, $mpdf, $records, $filters, $companyDetail, $allowPrice, $allowPcsBasket, $userAllowPrice, $defaultCurrency, $fromDate, $toDate, $transactionStatus
$productGradeColumns = [];
$allRows = [];

if (!empty($records)) {
    $count = 1;
    foreach ($records as $row) {
        $startTime = new DateTime($row['start_time']);
        $formattedDate = $startTime->format('d/m/Y');
        $formattedTime = $startTime->format('H:i:s');

        $weighingDetails = json_decode($row['weight_details'], true);
        $arrangedDetails = arrangeByProductGrade($weighingDetails);

        $totalWeight = 0;
        $totalPcsBasket   = 0;
        $totalBinWeight = 0;
        $totalPrice = 0;
        $actualPrice = 0;
        $currency = '';
        $gradeWeights = [];
        $gradePrice = [];
        $gradeActualPrice = [];
        $currencyTotals = [];

        foreach ($arrangedDetails as $product => $grades) {
            foreach ($grades as $grade => $details) {
                if (!isset($productGradeColumns[$product])) $productGradeColumns[$product] = [];
                if (!in_array($grade, $productGradeColumns[$product])) $productGradeColumns[$product][] = $grade;

                $gradeNettWeight = 0;
                foreach ($details as $detail) {
                    $gradeNettWeight += floatval($detail['net'] ?? 0);
                    $totalWeight += floatval($detail['gross'] ?? 0);
                    $totalPcsBasket += floatval($detail['no_per_basket'] ?? 0);
                    $totalBinWeight += floatval($detail['tare'] ?? 0);
                    if (empty($currency) && !empty($detail['currency'])) {
                        $currency = searchCurrencyNameById($detail['currency'], $db);
                    }
                    $detailCurrencyName = !empty($detail['currency']) ? searchCurrencyNameById($detail['currency'], $db) : $defaultCurrency;
                    if (empty($detailCurrencyName)) $detailCurrencyName = $defaultCurrency;

                    $gradeKey = $product.'|'.$grade;
                    if ($detail['fixedfloat'] == 'fixed') {
                        $detailTotal  = floatval($detail['price'] ?? 0);
                        $detailActual = floatval($detail['price'] ?? 0);
                    } else {
                        $detailTotal  = floatval($detail['gross'] ?? 0) * floatval($detail['price'] ?? 0);
                        $detailActual = (floatval($detail['net'] ?? 0) - floatval($detail['reject'] ?? 0)) * floatval($detail['price'] ?? 0);
                    }
                    $totalPrice  += $detailTotal;
                    $actualPrice += $detailActual;

                    if (!isset($gradePrice[$gradeKey][$detailCurrencyName]))       $gradePrice[$gradeKey][$detailCurrencyName] = 0;
                    if (!isset($gradeActualPrice[$gradeKey][$detailCurrencyName])) $gradeActualPrice[$gradeKey][$detailCurrencyName] = 0;
                    $gradePrice[$gradeKey][$detailCurrencyName]       += $detailTotal;
                    $gradeActualPrice[$gradeKey][$detailCurrencyName] += $detailActual;

                    if (!isset($currencyTotals[$detailCurrencyName])) $currencyTotals[$detailCurrencyName] = ['totalPrice' => 0, 'actualPrice' => 0];
                    $currencyTotals[$detailCurrencyName]['totalPrice']  += $detailTotal;
                    $currencyTotals[$detailCurrencyName]['actualPrice'] += $detailActual;
                }
                $gradeWeights[$product.'|'.$grade] = $gradeNettWeight;
            }
        }

        $actualWeight = $totalWeight - $totalBinWeight;

        // Rejected
        $rejectedDetails  = json_decode($row['reject_details'], true);
        $rejectedProductWeight = 0;
        foreach ($rejectedDetails as &$reject) {
            $rejectNetWeight = floatval($reject['net'] ?? 0);
            $rejectedProductWeight += $rejectNetWeight;
        }

        $allRows[] = [
            'count'            => $count,
            'formattedDate'    => $formattedDate,
            'formattedTime'    => $formattedTime,
            'indicator'        => $row['indicator'],
            'location'         => (!empty($row['location']) ? (searchLocationById($row['location'], $db) ?: 'Unknown') : 'Unknown'),
            'serial_no'        => $row['serial_no'],
            'security_bills'   => $row['security_bills'],
            'po_no'            => $row['po_no'],
            'status'           => $row['status'],
            'customer'         => $row['customer'],
            'other_customer'   => $row['other_customer'],
            'supplier'         => $row['supplier'],
            'other_supplier'   => $row['other_supplier'],
            'product'          => searchProductNameById($row['product'], $db),
            'gradeWeights'     => $gradeWeights,
            'gradePrice'       => $gradePrice,
            'gradeActualPrice' => $gradeActualPrice,
            'currencyTotals'   => $currencyTotals,
            'totalWeight'      => $totalWeight,
            'totalBinWeight'   => $totalBinWeight,
            'totalPcsBasket'   => $totalPcsBasket,
            'total_reject'     => $rejectedProductWeight,
            'actualWeight'     => $actualWeight,
            'totalPrice'       => $totalPrice,
            'actualPrice'      => $actualPrice,
            'currency'         => $currency,
            'vehicle_no'       => $row['vehicle_no'],
            'driver'           => $row['driver'],
            'checked_by'       => $row['checked_by'],
            'remark'           => $row['remark'],
            'weighted_by'      => searchUserNameById($row['weighted_by'], $db)
        ];
        $count++;
    }
}

foreach ($productGradeColumns as $product => &$grades) {
    sort($grades);
}
unset($grades);

[$subtotals, $subtotalGradePrice, $subtotalGradeActualPrice, $subtotalCurrencyTotals] = calculateSubtotals($allRows, $productGradeColumns);

// Build table rows
$content = '';
if (!empty($allRows)) {
    foreach ($allRows as $rowData) {
        $isDispatch = ($rowData['status'] == 'DISPATCH' || $rowData['status'] == 'OUTGOING' || $rowData['status'] == 'STOCK-BAL');
        $partyName = $isDispatch
            ? searchCustomerNameById($rowData['customer'], $rowData['other_customer'], $db)
            : searchSupplierNameById($rowData['supplier'], $rowData['other_supplier'], $db);

        $content .= '<tr>';
        $content .= '<td>' . $rowData['count'] . '</td>';
        $content .= '<td>' . $rowData['formattedDate'] . '</td>';
        $content .= '<td>' . $rowData['formattedTime'] . '</td>';
        $content .= '<td>' . $rowData['location'] . '</td>';
        $content .= '<td>' . $rowData['indicator'] . '</td>';
        $content .= '<td>' . $rowData['serial_no'] . '</td>';
        $content .= '<td>' . $rowData['status'] . '</td>';
        $content .= '<td>' . $rowData['po_no'] . '</td>';
        if ($transactionStatus == 'RECEIVING' || $transactionStatus == 'INCOMING') {
            $content .= '<td>' . $rowData['security_bills'] . '</td>';
        }
        $content .= '<td>' . $partyName . '</td>';
        foreach ($productGradeColumns as $product => $grades) {
            foreach ($grades as $grade) {
                $content .= '<td>' . number_format(($rowData['gradeWeights'][$product.'|'.$grade] ?? 0), 2) . '</td>';
            }
        }
        $content .= '<td>' . number_format($rowData['totalWeight'], 2) . '</td>';
        if ($allowPcsBasket == 'Y') {
            $content .= '<td>' . $rowData['totalPcsBasket'] . '</td>';
        }
        $content .= '<td>' . number_format($rowData['totalBinWeight'], 2) . '</td>';
        $content .= '<td>' . number_format($rowData['actualWeight'], 2) . '</td>';
        $content .= '<td>' . number_format($rowData['total_reject'], 2) . '</td>';
        if ($allowPrice == 'Y' && $userAllowPrice == 'Y') {
            $content .= '<td>' . (!empty($rowData['currency']) ? $rowData['currency'] : $defaultCurrency) . '</td>';
            $content .= '<td>' . number_format($rowData['totalPrice'], 2) . '</td>';
            $content .= '<td>' . number_format($rowData['actualPrice'], 2) . '</td>';
        }
        $content .= '<td>' . $rowData['vehicle_no'] . '</td>';
        $content .= '<td>' . $rowData['driver'] . '</td>';
        $content .= '<td>' . $rowData['weighted_by'] . '</td>';
        $content .= '<td>' . $rowData['checked_by'] . '</td>';
        $content .= '<td>' . $rowData['remark'] . '</td>';
        $content .= '</tr>';
    }
} else {
    $content .= '<tr><td colspan="15">No records found...</td></tr>';
}

if ($transactionStatus == 'STOCK-BAL') {
    $statusLabel = 'STOCK BALANCE';
} else {
    $statusLabel = $transactionStatus;
}

$isDispatchStatus = ($transactionStatus == 'DISPATCH' || $transactionStatus == 'STOCK-BAL' || $transactionStatus == 'OUTGOING');
$fixedColCount = ($transactionStatus == 'RECEIVING' || $transactionStatus == 'INCOMING') ? 10 : 9;
$trailingCount = ($allowPrice == 'Y' && $userAllowPrice == 'Y') ? 14 : 11;

// Set PDF header with logo and dynamic report title
$html = '
    <html>
    <head>
        <title>Weekly Monthly Sales Report Weighing</title>
        <style>
            body { font-family: Arial, sans-serif; font-size: 10px; margin: 0; padding: 0; }
            .container-fluid { width: 100%; padding: 0; }
            .row { display: flex; flex-wrap: wrap; }
            .col-6 { flex: 0 0 50%; max-width: 50%; }
            .mb-1 { margin-bottom: 0.25rem; }
            .mb-2 { margin-bottom: 0.5rem; }
            .fw-bold { font-weight: bold; }
            .text-muted { color: #6c757d; }
            .text-end { text-align: right; }
            .border-dark { border-color: #343a40; }
            .table { width: 100%; margin-bottom: 1rem; color: #212529; }
            .table-bordered { border: 1px solid #dee2e6; }
            .table-bordered th, .table-bordered td { border: 1px solid #dee2e6; }
            .header { font-size: 18px; margin-bottom: 20px; }
            .company-info { font-size: 16px; margin-bottom: 10px; }
            .table-container { margin-bottom: 20px; }
            table { width: 100%; border-collapse: collapse; font-size: 9px; }
            th, td { border: 1px solid black; padding: 2px; text-align: center; }
            th { background-color: #f0f0f0; font-weight: bold; }
            hr { margin: 1rem 0; color: inherit; background-color: currentColor; border: 0; opacity: 0.25; }
            hr:not([size]) { height: 1px; }
        </style>
    </head>

    <body class="container-fluid">
        <div class="company-info mb-1">
            <div class="fw-bold">'.$companyDetail['name'].'</div>
            <div class="text-muted">
                <div>'.$companyDetail['address'].'</div>
                <div>'.$companyDetail['address2'].'</div>
                <div>'.$companyDetail['address3'].'</div>
                <div>'.$companyDetail['address4'].'</div>
            </div>
        </div>
        <hr class="border-dark">
        <div class="header mb-1">
            <table style="width: 100%; border: none;">
                <tr>
                    <td style="width: 50%; border: none; text-align: left; padding: 0; font-size: 14px;">
                        <div class="fw-bold">'.$status.' REPORT WEIGHING</div>
                    </td>
                    <td style="width: 50%; border: none; text-align: right; padding: 0; font-size: 14px;">
                        <div class="fw-bold">From Date: '.$fromDate.' - '.$toDate.'</div>
                    </td>
                </tr>
                <tr>
                    <td style="width: 50%; border: none; text-align: left; padding: 0; font-size: 14px;">
                        <div class="fw-bold">From ' . ($isDispatchStatus ? 'Customer' : 'Supplier') . ': ' . ($isDispatchStatus ? searchCustomerNameById($filters['customer'], '', $db) : searchSupplierNameById($filters['supplier'], '', $db)).'</div>
                    </td>
                    <td style="width: 50%; border: none; text-align: right; padding: 0; font-size: 14px;">
                        <div class="fw-bold">Weight Status: '.$statusLabel.'</div>
                    </td>
                </tr>
            </table>
        </div>
        <hr class="border-dark">
        <div class="table-container">
            <table class="table table-bordered">
                <thead>
                    <tr>';
                        // Row 1: fixed cols blank, product names spanning grades, trailing cols blank
                        $totalGradeCols = 0;
                        foreach ($productGradeColumns as $product => $grades) { 
                            $totalGradeCols += count($grades); 
                        }
                        $totalColCount = $fixedColCount + $totalGradeCols + $trailingCount;
                        $html .= '<th colspan="'.$fixedColCount.'" style="background-color:#f0f0f0;"></th>';
                        foreach ($productGradeColumns as $product => $grades) {
                            $html .= '<th colspan="'.count($grades).'" style="text-align:center; font-weight:bold;">'.htmlspecialchars($product).'</th>';
                        }
                        $html .= '<th colspan="'.$trailingCount.'" style="background-color:#f0f0f0;"></th>';
                        $html .= '</tr><tr>
                        <th>No</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Location</th>
                        <th>Machine Nickname</th>
                        <th>Weigh Slip No.</th>
                        <th>Status</th>
                        <th>'.($status == 'DISPATCH' || $status == 'STOCK-BAL' || $status == 'OUTGOING' ? 'Delivery' : 'Purchase').' No.</th>';
                        if ($filters['transactionStatus'] == 'RECEIVING' || $filters['transactionStatus'] == 'INCOMING') {
                            $html .= '<th>Security Bill</th>';
                        }
                        $html .= '<th>'.($filters['transactionStatus'] == 'DISPATCH' || $filters['transactionStatus'] == 'STOCK-BAL' || $filters['transactionStatus'] == 'OUTGOING' ? 'Customer' : 'Supplier').' Name</th>';
                        foreach ($productGradeColumns as $product => $grades) {
                            foreach ($grades as $grade) {
                                $html .= '<th>'.htmlspecialchars($grade).'</th>';
                            }
                        }

                        $html .= '
                        <th>Total Weight</th>';
                        if ($allowPcsBasket == 'Y') {
                            $html .= '<th>Total Pcs/Basket</th>';
                        }

                        $html .= '
                        <th>Total Bin Weight</th>
                        <th>Actual Weight</th>
                        <th>Reject Weight</th>';
                        if ($allowPrice == 'Y' && $userAllowPrice == 'Y') {
                            $html .= '<th>Currency</th><th>Total Price (RM)</th><th>Actual Price (RM)</th>';
                        }

                        $html .= '
                        <th>Vehicle No.</th>
                        <th>Driver Name</th>
                        <th>Weigh By</th>
                        <th>Checked By</th>
                        <th>Remark</th>
                    </tr>
                </thead>
                <tbody>
                    '.$content.'
                </tbody>
                <tfoot>
                    <tr style="font-weight: bold; background-color: #f0f0f0;">
                        <td colspan="'.($filters['transactionStatus'] == 'RECEIVING' || $filters['transactionStatus'] == 'INCOMING' ? '10' : '9').'">SUBTOTAL</td>';
                        foreach ($productGradeColumns as $product => $grades) {
                            foreach ($grades as $grade) {
                                $html .= '<td>'.number_format($subtotals['gradeWeights'][$product.'|'.$grade] ?? 0, 2).'</td>';
                            }
                        }
                        
                        $html .= '
                        <td>'.number_format($subtotals['totalWeight'], 2).'</td>
                        <td>'.$subtotals['totalPcsBasket'].'</td>
                        <td>'.number_format($subtotals['totalBinWeight'], 2).'</td>
                        <td>'.number_format($subtotals['total_reject'], 2).'</td>
                        <td>'.number_format($subtotals['actualWeight'], 2).'</td>';
                        if ($allowPrice == 'Y' && $userAllowPrice == 'Y') {
                            $html .= '<td></td><td></td><td></td>';
                        }
                        $html .= '<td></td><td></td><td></td><td></td><td></td></tr>';
                        if ($allowPrice == 'Y' && $userAllowPrice == 'Y') {
                            $fixedColCount2 = ($filters['transactionStatus'] == 'RECEIVING' || $filters['transactionStatus'] == 'INCOMING') ? 10 : 9;
                            foreach ($subtotalCurrencyTotals as $cur => $curTotals) {
                                $html .= '<tr style="font-weight: bold; background-color: #e8f4e8;">';
                                $html .= '<td colspan="'.$fixedColCount2.'">TOTAL PRICE ('.$cur.')</td>';
                                foreach ($productGradeColumns as $product => $grades) {
                                    foreach ($grades as $grade) {
                                        $key = $product.'|'.$grade;
                                        $html .= '<td>'.number_format($subtotalGradeActualPrice[$key][$cur] ?? 0, 2).'</td>';
                                    }
                                }
                                $html .= '<td></td><td></td><td></td><td></td>';
                                $html .= '<td>'.$cur.'</td>';
                                $html .= '<td>'.number_format($curTotals['totalPrice'], 2).'</td>';
                                $html .= '<td>'.number_format($curTotals['actualPrice'], 2).'</td>';
                                $html .= '<td></td><td></td><td></td><td></td><td></td></tr>';
                            }
                        }
                        $html .= '
                </tfoot>
            </table>
        </div>
    </body>
    </html>
';

$mpdf->WriteHTML($html);
