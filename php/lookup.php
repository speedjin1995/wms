<?php
function searchCompanyById($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM companies WHERE id=?")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row;
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchCompanyFeatureById($value, $db) {
    $features = [];

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT feature, value FROM company_features WHERE company=?")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $features[$row['feature']] = $row['value'];
            }
            $select_stmt->close();
        }
    }

    return $features;
}

function searchCompanyRoundingMethod($company, $db) {
    $method = '';

    if ($select_stmt = $db->prepare("SELECT misc_value FROM company_features WHERE company=? AND feature='include_rounding' AND value='Y'")) {
        $select_stmt->bind_param('s', $company);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $method = $row['misc_value'] ?? '';
        }
        $select_stmt->close();
    }

    return $method;
}

function roundUnitPrice($price, $method) {
    // Whole cents avoid float errors at the 0.25 / 0.75 boundaries
    $cents = (int) round($price * 100);

    switch ($method) {
        case 'CASH':  return intdiv($cents + 24, 50) * 50 / 100; // .25 and .75 go down
        case 'ROUND': return intdiv($cents + 5, 10) * 10 / 100;
        case 'CEIL':  return intdiv($cents + 9, 10) * 10 / 100;
        case 'FLOOR': return intdiv($cents, 10) * 10 / 100;
        default:      return $price;
    }
}

function searchCustomerParentById($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM customers WHERE id=?")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['parent'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchCustomerIdByName($value, $company, $db) {
    $id = null;

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM customers WHERE customer_name=? AND customer=? AND deleted = 0")) {
            $select_stmt->bind_param('ss', $value, $company);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['id'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchCustomerNameById($value, $otherValue, $db) {
    $id = '';

    if(isset($value)){
        if ($value == 'OTHERS'){
            return $otherValue;
        }

        if ($select_stmt = $db->prepare("SELECT * FROM customers WHERE id=?")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['customer_name'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchSupplierParentById($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM supplies WHERE id=?")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['parent'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchSupplierIdByName($value, $company, $db) {
    $id = null;

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM supplies WHERE supplier_name=? AND customer=? AND deleted = 0")) {
            $select_stmt->bind_param('ss', $value, $company);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['id'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}
function searchSupplierNameById($value, $otherValue, $db) {
    $id = '';

    if(isset($value)){
        if ($value == 'OTHERS'){
            return $otherValue;
        }

        if ($select_stmt = $db->prepare("SELECT * FROM supplies WHERE id=?")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['supplier_name'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchProductNameById($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM products WHERE id=?")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['product_name'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchUserNameById($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM users WHERE id=?")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['name'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchGradesByCompanyId($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM grades WHERE id=?")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row;
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchGradeIdByName($gradeName, $company, $db) {
    $id = null;
    if (!empty($gradeName)) {
        $stmt = $db->prepare("SELECT id FROM grades WHERE units = ? AND customer = ? AND deleted = 0 LIMIT 1");
        $stmt->bind_param('ss', $gradeName, $company);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($row) $id = (int)$row['id'];
    }
    return $id;
}

function searchGradeNameById($gradeId, $db) {
    $name = '';
    if (!empty($gradeId)) {
        $stmt = $db->prepare("SELECT units FROM grades WHERE id = ? AND deleted = 0 LIMIT 1");
        $stmt->bind_param('s', $gradeId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($row) $name = $row['units'];
    }
    return $name;
}

function searchDriverIcByDriverName($value, $company, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM drivers WHERE driver_name=? AND customer=? AND deleted = 0")) {
            $select_stmt->bind_param('ss', $value, $company);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['driver_ic'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchDriverIdByDriverName($value, $company, $db) {
    $id = null;

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM drivers WHERE driver_name=? AND customer=? AND deleted = 0")) {
            $select_stmt->bind_param('ss', $value, $company);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['id'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function checkMasterDataVehicle($value, $company, $db) {
    $exists = true;

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM vehicles WHERE veh_number=? AND customer=? AND deleted = 0")) {
            $select_stmt->bind_param('ss', $value, $company);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $exists = false;
            }
            $select_stmt->close();
        }
    }

    return $exists;
}

function searchStateIdByName($value, $company, $db) {
    $id = null;

    if(isset($value)){
        // States belong to a company, so only match the company's active states
        if ($select_stmt = $db->prepare("SELECT * FROM states WHERE states=? AND customer=? AND deleted = 0")) {
            $select_stmt->bind_param('ss', $value, $company);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['id'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function getStatesByIds($stateJson, $db) {
    $ids = json_decode($stateJson, true);
    if (empty($ids)) {
        return null;
    }

    $idList = implode(',', array_map('intval', $ids));
    $result = $db->query("SELECT states FROM states WHERE id IN ($idList)");
    $names = [];
    while ($r = $result->fetch_assoc()) {
        $names[] = $r['states'];
    }

    return $names;
}

function formatModules($value, $languageArray, $language) {
    $id = '';

    if(isset($value)){
        switch ($value) {
            case 'industrial':
                $id = $languageArray['pulp_and_paste_code'][$language];
                break;
            case 'weighing':
                $id = $languageArray['weighbridge_code'][$language];
                break;
            case 'wholesales':
                $id = $languageArray['wholesales_code'][$language];
                break;
            case 'packing':
                $id = $languageArray['packing_code'][$language];
                break;
            case 'pricing':
                $id = $languageArray['pricing_code'][$language];
                break;
            default:
                $id = 'N/A';
        }
    }

    return $id;
}

function searchCategoryById($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM categories WHERE id=?")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['category_name'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchLocationById($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM locations WHERE id=?")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['locations'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchPaymentMethodById($value, $db) {
    $name = '';

    if(!empty($value)){
        if ($select_stmt = $db->prepare("SELECT name FROM payment_methods WHERE id=?")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $name = $row['name'];
            }
            $select_stmt->close();
        }
    }

    return $name;
}

function searchProcessingTypeById($value, $db) {
    $name = '';

    if(!empty($value)){
        if ($select_stmt = $db->prepare("SELECT name FROM processing_types WHERE id=?")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $name = $row['name'];
            }
            $select_stmt->close();
        }
    }

    return $name;
}

function searchProductionLineById($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM production_lines WHERE id=?")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['production_line'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchPackagingNameById($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM packaging WHERE id=?")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['packaging_name'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchCurrencyNameById($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM currency WHERE id=?")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['currency'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function getCustomerById($id, $db, &$cache) {
    if (!isset($cache[$id])) {
        $stmt = $db->prepare("SELECT * FROM customers WHERE id = ?");
        $stmt->bind_param('s', $id);
        $stmt->execute();
        $cache[$id] = $stmt->get_result()->fetch_assoc() ?: [];
        $stmt->close();
    }
    return $cache[$id];
}

function getSupplierById($id, $db, &$cache) {
    if (!isset($cache[$id])) {
        $stmt = $db->prepare("SELECT * FROM supplies WHERE id = ?");
        $stmt->bind_param('s', $id);
        $stmt->execute();
        $cache[$id] = $stmt->get_result()->fetch_assoc() ?: [];
        $stmt->close();
    }
    return $cache[$id];
}

// Keeps only the weight_details line items whose product belongs to $categoryId (0 = no filter)
function filterDetailsByCategory(array $details, int $categoryId, $db, &$cache) {
    if (!$categoryId) return $details;
    return array_values(array_filter($details, function ($item) use ($categoryId, $db, &$cache) {
        $p = getProductById($item['product'] ?? '', $db, $cache);
        return (int)($p['category'] ?? 0) === $categoryId;
    }));
}

function getProductById($id, $db, &$cache) {
    if (!isset($cache[$id])) {
        $stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->bind_param('s', $id);
        $stmt->execute();
        $cache[$id] = $stmt->get_result()->fetch_assoc() ?: [];
        $stmt->close();
    }
    return $cache[$id];
}

function getCustomerDetailsById($value, $db) {
    $id = [];

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM customers WHERE id=?")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row;
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function getSupplierDetailsById($value, $db) {
    $id = [];

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM supplies WHERE id=?")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row;
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function getGradeIdByName($value, $customer, $db) {
    $id = null;
    if(isset($value, $customer)){
        if ($select_stmt = $db->prepare("SELECT id FROM grades WHERE units = ? AND customer = ? AND deleted='0'")) {
            $select_stmt->bind_param('ss', $value, $customer);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['id'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}
