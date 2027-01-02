<?php

// =============================================================================
// SHARED HELPERS
// =============================================================================

// Movement numbers are global across companies. The row lock lasts until commit.
function reserveMovementNumbers(mysqli $db, int $count): array {
    $day = date('Ymd');
    $stmt = $db->prepare(
        "INSERT INTO stock_movement_sequences (movement_day, last_number)
         VALUES (?, LAST_INSERT_ID(?))
         ON DUPLICATE KEY UPDATE last_number = LAST_INSERT_ID(last_number + VALUES(last_number))"
    );
    $stmt->bind_param('si', $day, $count);
    $stmt->execute();
    $last = (int)$db->query('SELECT LAST_INSERT_ID()')->fetch_row()[0];
    $stmt->close();
    if ($last > 9999999999) {
        throw new OverflowException('Stock movement number exceeds the column length');
    }

    $numbers = [];
    for ($number = $last - $count + 1; $number <= $last; $number++) {
        $numbers[] = sprintf('SM%s%04d', $day, $number);
    }
    return $numbers;
}

function generateMovementNo($db, $company) {
    return reserveMovementNumbers($db, 1)[0];
}

/**
 * Inserts a single row into stock_movements.
 *
 * movement_type : ADD | MINUS | REVERSAL
 * status        : RECEIVING | DISPATCH | INCOMING | OUTGOING | PACKAGING | etc.
 * original_movement_id : set on REVERSAL rows — points to the movement being reversed
 * edit_ref      : shared by the REVERSAL + new entry pair on edit, equals the
 *                 movement_no of the original row, used to group the pair in reports
 */
function addStockMovement($db, $movementNo, $productId, $grade, $company, $module, $sourceId, $movementType, $status, $quantity, $balanceBefore, $balanceAfter, $customer, $supplier, $userId, $originalMovementId = null, $editRef = null, $type = null, $stockTable = null) {
    $stmt = $db->prepare("INSERT INTO stock_movements (movement_no, product_id, grade, type, company, module, source_id, movement_type, status, quantity, balance_before, balance_after, customer, supplier, original_movement_id, edit_ref, created_by, stock_table) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->bind_param('ssssssssssssssssss', $movementNo, $productId, $grade, $type, $company, $module, $sourceId, $movementType, $status, $quantity, $balanceBefore, $balanceAfter, $customer, $supplier, $originalMovementId, $editRef, $userId, $stockTable);
    $stmt->execute();
    $stmt->close();
}


// =============================================================================
// WHOLESALES
// Manages raw_stock_balance — weight-based stock (kg) before packaging.
// Used by: wholesales, packaging batches.
// =============================================================================

/**
 * CREATE / EDIT — writes ADD or MINUS movement and updates raw_stock_balance.
 *
 * On CREATE : single ADD or MINUS row.
 * On EDIT   : REVERSAL of previous qty + new ADD/MINUS. Both rows share edit_ref.
 *
 * Direction:
 *   RECEIVING / INCOMING → ADD
 *   everything else      → MINUS  (including PACKAGING)
 */
function processRawStock($db, $productId, $grade, $company, $newValue, $userId, $status, $isEdit = false, $beforeValue = 0, $sourceId = null, $module = 'wholesales', $customer = null, $supplier = null, $type = 'Local') {
    try {
        $isAdd = ($status === 'RECEIVING' || $status === 'INCOMING');

        $stmt = $db->prepare("SELECT id, balance FROM raw_stock_balance WHERE product_id = ? AND grade = ? AND type = ? AND company = ? AND deleted = '0'");
        $stmt->bind_param('ssss', $productId, $grade, $type, $company);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($row) {
            $currentBalance = floatval($row['balance']);

            if ($isEdit) {
                $origStmt = $db->prepare("SELECT id, movement_no FROM stock_movements WHERE source_id = ? AND module = ? AND product_id = ? AND grade = ? AND type = ? AND company = ? AND movement_type != 'REVERSAL' AND stock_table = 'raw' ORDER BY id DESC LIMIT 1");
                $origStmt->bind_param('ssssss', $sourceId, $module, $productId, $grade, $type, $company);
                $origStmt->execute();
                $origRow = $origStmt->get_result()->fetch_assoc();
                $origStmt->close();

                $reversalQty      = floatval($beforeValue);
                $balAfterReversal = $isAdd ? $currentBalance - $reversalQty : $currentBalance + $reversalQty;
                $newQty           = floatval($newValue);
                $finalBalance     = $isAdd ? $balAfterReversal + $newQty    : $balAfterReversal - $newQty;

                addStockMovement($db, generateMovementNo($db, $company), $productId, $grade, $company, $module, $sourceId, 'REVERSAL', $status, $reversalQty, $currentBalance, $balAfterReversal, $customer, $supplier, $userId, $origRow['id'] ?? null, $origRow['movement_no'] ?? null, $type, 'raw');
                addStockMovement($db, generateMovementNo($db, $company), $productId, $grade, $company, $module, $sourceId, $isAdd ? 'ADD' : 'MINUS', $status, $newQty, $balAfterReversal, $finalBalance, $customer, $supplier, $userId, null, $origRow['movement_no'] ?? null, $type, 'raw');
            } else {
                $qty          = floatval($newValue);
                $finalBalance = $isAdd ? $currentBalance + $qty : $currentBalance - $qty;

                addStockMovement($db, generateMovementNo($db, $company), $productId, $grade, $company, $module, $sourceId, $isAdd ? 'ADD' : 'MINUS', $status, $qty, $currentBalance, $finalBalance, $customer, $supplier, $userId, null, null, $type, 'raw');
            }

            $upd = $db->prepare("UPDATE raw_stock_balance SET balance = ?, modified_by = ? WHERE id = ?");
            $upd->bind_param('sss', $finalBalance, $userId, $row['id']);
            $upd->execute();
            $upd->close();
        } else {
            $qty          = floatval($newValue);
            $finalBalance = $isAdd ? $qty : -$qty;

            addStockMovement($db, generateMovementNo($db, $company), $productId, $grade, $company, $module, $sourceId, $isAdd ? 'ADD' : 'MINUS', $status, $qty, 0, $finalBalance, $customer, $supplier, $userId, null, null, $type, 'raw');

            $ins = $db->prepare("INSERT INTO raw_stock_balance (product_id, grade, type, company, balance, created_by) VALUES (?,?,?,?,?,?)");
            $ins->bind_param('ssssss', $productId, $grade, $type, $company, $finalBalance, $userId);
            $ins->execute();
            $ins->close();
        }

        return ['status' => 'success'];
    } catch (Exception $e) {
        return ['status' => 'failed', 'message' => $e->getMessage()];
    }
}

/**
 * DELETE — finds the latest non-REVERSAL movement per product/grade for the
 * given source and writes a REVERSAL row to undo its effect on raw_stock_balance.
 */
function processDeleteRawStock($db, $sourceId, $module, $company, $userId, $type = 'Local') {
    try {
        $stmt = $db->prepare("SELECT s.id, s.movement_no, s.product_id, s.grade, s.type, s.movement_type, s.status, s.quantity, s.customer, s.supplier FROM stock_movements s INNER JOIN (SELECT product_id, grade, type, MAX(id) as max_id FROM stock_movements WHERE source_id = ? AND module = ? AND company = ? AND type = ? AND movement_type != 'REVERSAL' AND stock_table = 'raw' GROUP BY product_id, grade, type) latest ON s.id = latest.max_id");
        $stmt->bind_param('ssss', $sourceId, $module, $company, $type);
        $stmt->execute();
        $movements = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        foreach ($movements as $m) {
            $balStmt = $db->prepare("SELECT id, balance FROM raw_stock_balance WHERE product_id = ? AND grade = ? AND type = ? AND company = ? AND deleted = '0'");
            $balStmt->bind_param('ssss', $m['product_id'], $m['grade'], $type, $company);
            $balStmt->execute();
            $balRow = $balStmt->get_result()->fetch_assoc();
            $balStmt->close();

            if (!$balRow) continue;

            $currentBalance = floatval($balRow['balance']);
            $qty            = floatval($m['quantity']);
            $newBalance     = ($m['movement_type'] === 'ADD') ? $currentBalance - $qty : $currentBalance + $qty;

            addStockMovement($db, generateMovementNo($db, $company), $m['product_id'], $m['grade'], $company, $module, $sourceId, 'REVERSAL', $m['status'], $qty, $currentBalance, $newBalance, $m['customer'], $m['supplier'], $userId, $m['id'], $m['movement_no'], $type, 'raw');

            $upd = $db->prepare("UPDATE raw_stock_balance SET balance = ?, modified_by = ? WHERE id = ?");
            $upd->bind_param('sss', $newBalance, $userId, $balRow['id']);
            $upd->execute();
            $upd->close();
        }

        return ['status' => 'success'];
    } catch (Exception $e) {
        return ['status' => 'failed', 'message' => $e->getMessage()];
    }
}


// =============================================================================
// GRADING
// Manages grading_stock_balance — weight-based stock per product/grade after grading.
// Used by: grading module.
// =============================================================================

/**
 * CREATE / EDIT — writes ADD movement and updates grading_stock_balance.
 * Grading always ADDs stock (output of grading process).
 * On EDIT: REVERSAL of previous qty + new ADD. Both rows share edit_ref.
 */
function processGradingStock($db, $productId, $grade, $company, $newValue, $userId, $isEdit = false, $beforeValue = 0, $sourceId = null, $isAdd = true, $module = 'grading', $status = 'GRADING', $type = 'Local') {
    try {
        $stmt = $db->prepare("SELECT id, balance FROM grading_stock_balance WHERE product_id = ? AND grade = ? AND type = ? AND company = ? AND deleted = '0'");
        $stmt->bind_param('ssss', $productId, $grade, $type, $company);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($row) {
            $currentBalance = floatval($row['balance']);

            if ($isEdit) {
                $origStmt = $db->prepare("SELECT id, movement_no FROM stock_movements WHERE source_id = ? AND module = ? AND product_id = ? AND grade = ? AND COALESCE(type, 'Local') = ? AND company = ? AND movement_type != 'REVERSAL' AND stock_table = 'graded' ORDER BY id DESC LIMIT 1");
                $origStmt->bind_param('ssssss', $sourceId, $module, $productId, $grade, $type, $company);
                $origStmt->execute();
                $origRow = $origStmt->get_result()->fetch_assoc();
                $origStmt->close();

                $reversalQty      = floatval($beforeValue);
                $balAfterReversal = $isAdd ? $currentBalance - $reversalQty : $currentBalance + $reversalQty;
                $newQty           = floatval($newValue);
                $finalBalance     = $isAdd ? $balAfterReversal + $newQty : $balAfterReversal - $newQty;

                addStockMovement($db, generateMovementNo($db, $company), $productId, $grade, $company, $module, $sourceId, 'REVERSAL', $status, $reversalQty, $currentBalance, $balAfterReversal, null, null, $userId, $origRow['id'] ?? null, $origRow['movement_no'] ?? null, $type, 'graded');
                addStockMovement($db, generateMovementNo($db, $company), $productId, $grade, $company, $module, $sourceId, $isAdd ? 'ADD' : 'MINUS', $status, $newQty, $balAfterReversal, $finalBalance, null, null, $userId, null, $origRow['movement_no'] ?? null, $type, 'graded');
            } else {
                $qty          = floatval($newValue);
                $finalBalance = $isAdd ? $currentBalance + $qty : $currentBalance - $qty;

                addStockMovement($db, generateMovementNo($db, $company), $productId, $grade, $company, $module, $sourceId, $isAdd ? 'ADD' : 'MINUS', $status, $qty, $currentBalance, $finalBalance, null, null, $userId, null, null, $type, 'graded');
            }

            $upd = $db->prepare("UPDATE grading_stock_balance SET balance = ?, modified_by = ? WHERE id = ?");
            $upd->bind_param('sss', $finalBalance, $userId, $row['id']);
            $upd->execute();
            $upd->close();
        } else {
            $qty          = floatval($newValue);
            $finalBalance = $isAdd ? $qty : -$qty;

            addStockMovement($db, generateMovementNo($db, $company), $productId, $grade, $company, $module, $sourceId, $isAdd ? 'ADD' : 'MINUS', $status, $qty, 0, $finalBalance, null, null, $userId, null, null, $type, 'graded');

            $ins = $db->prepare("INSERT INTO grading_stock_balance (product_id, grade, type, company, balance, created_by) VALUES (?,?,?,?,?,?)");
            $ins->bind_param('ssssss', $productId, $grade, $type, $company, $finalBalance, $userId);
            $ins->execute();
            $ins->close();
        }

        return ['status' => 'success'];
    } catch (Exception $e) {
        return ['status' => 'failed', 'message' => $e->getMessage()];
    }
}

/**
 * DELETE — reverses all grading stock movements for the given grading record and type.
 * Legacy movements with NULL type are treated as 'Local'.
 */
function processDeleteGradingStock($db, $sourceId, $company, $userId, $module = 'grading', $type = 'Local') {
    try {
        // Movements already reversed are skipped, so a second delete cannot reverse them again.
        // $type null: each movement reverses under its own type (NULL = Local).
        $params     = [$sourceId, $module, $company];
        $paramTypes = 'sss';
        $typeWhere  = '';
        if ($type !== null) {
            $typeWhere  = " AND COALESCE(m.type, 'Local') = ?";
            $params[]   = $type;
            $paramTypes .= 's';
        }

        $stmt = $db->prepare("SELECT s.id, s.movement_no, s.product_id, s.grade, COALESCE(s.type, 'Local') AS type, s.movement_type, s.quantity, s.status FROM stock_movements s INNER JOIN (SELECT m.product_id, m.grade, COALESCE(m.type, 'Local') AS type, MAX(m.id) AS max_id FROM stock_movements m WHERE m.source_id = ? AND m.module = ? AND m.company = ? AND m.movement_type != 'REVERSAL' AND m.stock_table = 'graded' AND NOT EXISTS (SELECT 1 FROM stock_movements r WHERE r.original_movement_id = m.id AND r.movement_type = 'REVERSAL')$typeWhere GROUP BY m.product_id, m.grade, COALESCE(m.type, 'Local')) latest ON s.id = latest.max_id");
        $stmt->bind_param($paramTypes, ...$params);
        $stmt->execute();
        $movements = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        foreach ($movements as $m) {
            $balStmt = $db->prepare("SELECT id, balance FROM grading_stock_balance WHERE product_id = ? AND grade = ? AND type = ? AND company = ? AND deleted = '0'");
            $balStmt->bind_param('ssss', $m['product_id'], $m['grade'], $m['type'], $company);
            $balStmt->execute();
            $balRow = $balStmt->get_result()->fetch_assoc();
            $balStmt->close();

            if (!$balRow) continue;

            $currentBalance = floatval($balRow['balance']);
            $qty            = floatval($m['quantity']);
            $newBalance     = ($m['movement_type'] === 'ADD') ? $currentBalance - $qty : $currentBalance + $qty;

            addStockMovement($db, generateMovementNo($db, $company), $m['product_id'], $m['grade'], $company, $module, $sourceId, 'REVERSAL', $m['status'], $qty, $currentBalance, $newBalance, null, null, $userId, $m['id'], $m['movement_no'], $m['type'], 'graded');

            $upd = $db->prepare("UPDATE grading_stock_balance SET balance = ?, modified_by = ? WHERE id = ?");
            $upd->bind_param('sss', $newBalance, $userId, $balRow['id']);
            $upd->execute();
            $upd->close();
        }

        return ['status' => 'success'];
    } catch (Exception $e) {
        return ['status' => 'failed', 'message' => $e->getMessage()];
    }
}


// =============================================================================
// PACKAGING BATCH
// Manages stock_balances — box-count stock per product/grade/packaging_size.
// Used by: packaging batches (produce boxes), loading orders (dispatch boxes).
// =============================================================================

/**
 * Single entry point for packaging batch stock processing.
 *
 * $action    : 'CREATE' | 'EDIT' | 'DELETE'
 * $newItems  : $_POST['weightDetails'] rows  (keys: product, grade, packaging_size, weight)
 * $prevItems : DB rows from packaging_batch_items (keys: product_id, grade, packaging_size, weight)
 *
 * CREATE : MINUS grading_stock_balance by total weight per product/grade,
 *          ADD box counts to stock_balances per product/grade/packaging_size.
 * EDIT   : reverse previous → apply new.
 * DELETE : REVERSAL on grading_stock_balance, decrement stock_balances.
 */
function processPackagingBatch($db, $batchId, $company, $userId, $action, $newItems = [], $prevItems = [], $type = 'Local') {
    try {
        if (($action === 'EDIT' || $action === 'DELETE') && !empty($prevItems)) {
            // Reverse each movement under the type it was posted with (the batch type may have changed)
            $result = processDeleteGradingStock($db, $batchId, $company, $userId, 'packaging', null);
            if ($result['status'] !== 'success') {
                return $result;
            }
            $result = _decrementStockBalances($db, $company, $userId, $prevItems);
            if ($result['status'] !== 'success') {
                return $result;
            }
        }

        if ($action === 'CREATE' || $action === 'EDIT') {
            $grouped = [];
            foreach ($newItems as $item) {
                $key = $item['product'] . '_' . $item['grade'];
                $grouped[$key]['product'] = $item['product'];
                $grouped[$key]['grade']   = $item['grade'];
                $grouped[$key]['net']     = ($grouped[$key]['net'] ?? 0) + floatval($item['weight']);
            }
            foreach ($grouped as $g) {
                $balance = _getGradedBalance($db, $g['product'], $g['grade'], $type, $company);
                if (round($balance * 100) < round($g['net'] * 100)) {
                    return ['status' => 'failed', 'message' => 'Insufficient graded stock for ' . _stockItemLabel($db, $g['product'], $g['grade']) . '. Available: ' . number_format($balance, 2) . ' kg'];
                }

                $result = processGradingStock($db, $g['product'], $g['grade'], $company, $g['net'], $userId, false, 0, $batchId, false, 'packaging', 'PACKAGING', $type);
                if ($result['status'] !== 'success') {
                    return $result;
                }
            }

            $result = _incrementStockBalances($db, $company, $userId, $newItems);
            if ($result['status'] !== 'success') {
                return $result;
            }
        }

        return ['status' => 'success'];
    } catch (Exception $e) {
        return ['status' => 'failed', 'message' => $e->getMessage()];
    }
}

/** Current graded balance of product + grade + type. */
function _getGradedBalance($db, $productId, $grade, $type, $company) {
    $stmt = $db->prepare("SELECT balance FROM grading_stock_balance WHERE product_id = ? AND grade = ? AND type = ? AND company = ? AND deleted = '0'");
    $stmt->bind_param('ssss', $productId, $grade, $type, $company);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ? floatval($row['balance']) : 0.0;
}

/** Readable "product (grade)" for error messages. */
function _stockItemLabel($db, $productId, $grade) {
    $stmt = $db->prepare("SELECT p.product_name, g.units FROM products p LEFT JOIN grades g ON g.id = ? WHERE p.id = ?");
    $stmt->bind_param('ss', $grade, $productId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ? $row['product_name'] . ' (' . $row['units'] . ')' : 'product ' . $productId;
}

/**
 * Increment stock_balances box_quantity.
 * Each item = 1 box. Groups by product + grade + packaging_size.
 * $items keys: product, grade, packaging_size
 */
function _incrementStockBalances($db, $company, $userId, $items) {
    foreach (_groupByPackaging($items, 'new') as $g) {
        $row = _getStockBalanceRow($db, $g['product_id'], $g['grade'], $g['packaging_size'], $company);
        if ($row) {
            $newQty = intval($row['box_quantity']) + $g['box_count'];
            $upd = $db->prepare("UPDATE stock_balances SET box_quantity = ?, modified_by = ? WHERE id = ?");
            $upd->bind_param('sss', $newQty, $userId, $row['id']);
            $upd->execute();
            $upd->close();
        } else {
            $ins = $db->prepare("INSERT INTO stock_balances (product_id, grade, packaging_size, box_quantity, company, created_by) VALUES (?,?,?,?,?,?)");
            $ins->bind_param('ssssss', $g['product_id'], $g['grade'], $g['packaging_size'], $g['box_count'], $company, $userId);
            $ins->execute();
            $ins->close();
        }
    }
    return ['status' => 'success'];
}

/**
 * Decrement stock_balances box_quantity (floor 0).
 * $items keys: product_id, grade, packaging_size
 */
function _decrementStockBalances($db, $company, $userId, $items) {
    foreach (_groupByPackaging($items, 'prev') as $g) {
        $row = _getStockBalanceRow($db, $g['product_id'], $g['grade'], $g['packaging_size'], $company);
        // Boxes already loaded out cannot be taken back, so refuse instead of flooring at 0
        if (!$row || intval($row['box_quantity']) < $g['box_count']) {
            return ['status' => 'failed', 'message' => 'Boxes already dispatched for ' . _stockItemLabel($db, $g['product_id'], $g['grade']) . ', cannot reverse this batch'];
        }
        $newQty = intval($row['box_quantity']) - $g['box_count'];
        $upd = $db->prepare("UPDATE stock_balances SET box_quantity = ?, modified_by = ? WHERE id = ?");
        $upd->bind_param('sss', $newQty, $userId, $row['id']);
        $upd->execute();
        $upd->close();
    }
    return ['status' => 'success'];
}

/**
 * Groups items by product + grade + packaging_size and counts boxes.
 * $source 'new'  → item keys are product, grade, packaging_size  (from POST)
 * $source 'prev' → item keys are product_id, grade, packaging_size (from DB)
 */
function _groupByPackaging($items, $source) {
    $grouped = [];
    foreach ($items as $item) {
        $productId = ($source === 'new') ? $item['product'] : $item['product_id'];
        $key = $productId . '_' . $item['grade'] . '_' . $item['packaging_size'];
        if (!isset($grouped[$key])) {
            $grouped[$key] = ['product_id' => $productId, 'grade' => $item['grade'], 'packaging_size' => $item['packaging_size'], 'box_count' => 0];
        }
        $grouped[$key]['box_count']++;
    }
    return $grouped;
}

/** Fetches a single stock_balances row by product + grade + packaging_size + company. */
function _getStockBalanceRow($db, $productId, $grade, $packagingSize, $company) {
    $stmt = $db->prepare("SELECT id, box_quantity FROM stock_balances WHERE product_id = ? AND grade = ? AND packaging_size = ? AND company = ? AND deleted = 0");
    $stmt->bind_param('ssss', $productId, $grade, $packagingSize, $company);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row;
}


// =============================================================================
// DAILY STOCK ADJUSTMENT
// Stores daily adjustment records for historical tracking.
// =============================================================================

/**
 * Saves a daily stock adjustment record.
 * Inserts new record or updates existing if same date + product + grade + company.
 *
 * @param string $adjDate       Date in Y-m-d format
 * @param string $productId     Product ID
 * @param string $grade         Grade ID
 * @param float  $balanceBefore Balance before adjustment
 * @param float  $adjustment    Adjustment value (positive = add, negative = deduct)
 * @param string $company       Company ID
 * @param string $userId        User ID
 */
function saveDailyStockAdjustment($db, $adjDate, $productId, $grade, $balanceBefore, $adjustment, $company, $userId) {
    $chkStmt = $db->prepare("SELECT id, adjustment FROM stock_adjustment_daily WHERE DATE(adjustment_date) = ? AND product = ? AND grade = ? AND company = ? AND deleted = 0");
    $chkStmt->bind_param('ssss', $adjDate, $productId, $grade, $company);
    $chkStmt->execute();
    $existingRow = $chkStmt->get_result()->fetch_assoc();
    $chkStmt->close();

    if ($existingRow) {
        // Accumulate adjustment instead of overwriting
        $newAdjustment = floatval($existingRow['adjustment']) + floatval($adjustment);
        $upd = $db->prepare("UPDATE stock_adjustment_daily SET balance_before = ?, adjustment = ?, modified_by = ? WHERE id = ?");
        $upd->bind_param('ssss', $balanceBefore, $newAdjustment, $userId, $existingRow['id']);
        $upd->execute();
        $upd->close();
    } else {
        $ins = $db->prepare("INSERT INTO stock_adjustment_daily (adjustment_date, product, grade, balance_before, adjustment, company, created_by) VALUES (?,?,?,?,?,?,?)");
        $ins->bind_param('sssssss', $adjDate, $productId, $grade, $balanceBefore, $adjustment, $company, $userId);
        $ins->execute();
        $ins->close();
    }
}

/**
 * Gets daily stock adjustment for a specific date, product, grade, and company.
 *
 * @return array|null  Returns row with adjustment value or null if not found
 */
function getDailyStockAdjustment($db, $adjDate, $productId, $grade, $company) {
    $stmt = $db->prepare("SELECT * FROM stock_adjustment_daily WHERE DATE(adjustment_date) = ? AND product = ? AND grade = ? AND company = ? AND deleted = 0 LIMIT 1");
    $stmt->bind_param('ssss', $adjDate, $productId, $grade, $company);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row;
}

// =============================================================================
// LOADING ORDER
// Manages stock_balances — dispatches packaged boxes to customers.
// =============================================================================

/**
 * DISPATCH / REVERSAL for loading orders.
 * Writes a stock_movements row and adjusts stock_balances box_quantity.
 *
 * $action : 'DISPATCH' | 'REVERSAL'
 */
function processPackagedStock($db, $productId, $grade, $packagingSize, $boxQty, $company, $userId, $loadingOrderId, $customerId, $action = 'DISPATCH') {
    try {
        $row        = _getStockBalanceRow($db, $productId, $grade, $packagingSize, $company);
        $currentQty = $row ? intval($row['box_quantity']) : 0;
        $newQty     = ($action === 'DISPATCH') ? $currentQty - intval($boxQty) : $currentQty + intval($boxQty);
        $movType    = ($action === 'DISPATCH') ? 'MINUS' : 'REVERSAL';

        $origRow = null;
        if ($action !== 'DISPATCH') {
            $origStmt = $db->prepare("SELECT m.id, m.movement_no FROM stock_movements m WHERE m.source_id = ? AND m.module = 'loading' AND m.product_id = ? AND m.grade = ? AND m.company = ? AND m.movement_type = 'MINUS' AND NOT EXISTS (SELECT 1 FROM stock_movements r WHERE r.original_movement_id = m.id AND r.movement_type = 'REVERSAL') ORDER BY m.id DESC LIMIT 1");
            $origStmt->bind_param('ssss', $loadingOrderId, $productId, $grade, $company);
            $origStmt->execute();
            $origRow = $origStmt->get_result()->fetch_assoc();
            $origStmt->close();
        }

        addStockMovement($db, generateMovementNo($db, $company), $productId, $grade, $company, 'loading', $loadingOrderId, $movType, 'DISPATCH', $boxQty, $currentQty, $newQty, $customerId, null, $userId, $origRow['id'] ?? null, $origRow['movement_no'] ?? null);

        if ($row) {
            $upd = $db->prepare("UPDATE stock_balances SET box_quantity = ?, modified_by = ? WHERE id = ?");
            $upd->bind_param('sss', $newQty, $userId, $row['id']);
            $upd->execute();
            $upd->close();
        } else {
            $ins = $db->prepare("INSERT INTO stock_balances (product_id, grade, packaging_size, box_quantity, company, created_by) VALUES (?,?,?,?,?,?)");
            $ins->bind_param('ssssss', $productId, $grade, $packagingSize, $newQty, $company, $userId);
            $ins->execute();
            $ins->close();
        }

        return ['status' => 'success'];
    } catch (Exception $e) {
        return ['status' => 'failed', 'message' => $e->getMessage()];
    }
}
