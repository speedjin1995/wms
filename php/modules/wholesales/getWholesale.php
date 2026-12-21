<?php
require_once "../../db_connect.php";
require_once "../../lookup.php";
$db->set_charset("utf8mb4");

session_start();

if(isset($_POST['userID'])){
	$id = filter_input(INPUT_POST, 'userID', FILTER_SANITIZE_STRING);

    // SADMIN lists every company's records (filterWholesale.php), so only scope other roles
    if ($_SESSION['role'] == 'SADMIN') {
        $update_stmt = $db->prepare("SELECT * FROM wholesales WHERE id=?");
        if ($update_stmt) {
            $update_stmt->bind_param('s', $id);
        }
    } else {
        $update_stmt = $db->prepare("SELECT * FROM wholesales WHERE id=? AND company=?");
        if ($update_stmt) {
            $update_stmt->bind_param('ss', $id, $_SESSION['customer']);
        }
    }

    if ($update_stmt) {
        
        // Execute the prepared query.
        if (! $update_stmt->execute()) {
            echo json_encode(
                array(
                    "status" => "failed",
                    "message" => "Something went wrong"
                )); 
        }
        else{
            $result = $update_stmt->get_result();
            $message = array();
            
            while ($row = $result->fetch_assoc()) {
                $message['id'] = $row['id'];
                $message['serial_no'] = $row['serial_no'];
                $message['security_bills'] = $row['security_bills'];
                $message['po_no'] = $row['po_no'];
                $message['status'] = $row['status'];
                $message['customer'] = $row['customer'];
                $message['supplier'] = $row['supplier'];
                $message['product'] = $row['product'];
                $message['package'] = $row['package'];
                $message['location'] = $row['location'];
                $message['location_name'] = searchLocationById($row['location'], $db);
                $message['vehicle_no'] = $row['vehicle_no'];
                $message['other_vehicle'] = checkMasterDataVehicle($row['vehicle_no'], $row['company'], $db);
                $message['driver'] = $row['driver'];
                $message['other_customer'] = $row['other_customer'];
                $message['other_supplier'] = $row['other_supplier'];
                $message['units'] = $row['units'];
                $message['total_item'] = $row['total_item'];
                $message['total_weight'] = $row['total_weight'];
                $message['total_reject'] = $row['total_reject'];
                $message['total_price'] = $row['total_price'];
                $message['weighted_by'] = searchUserNameById($row['weighted_by'], $db);
                $message['checked_by'] = $row['checked_by'];
                $message['remark'] = $row['remark'];
                $message['remarks2'] = $row['remarks2'];
                $message['created_datetime'] = $row['created_datetime'];
                $message['start_time'] = $row['start_time'];
                $message['end_time'] = $row['end_time'];
                $message['records_type'] = $row['records_type'];
                $message['payment_method'] = $row['payment_method'];
                $message['category'] = $row['category'];
                $message['category_name'] = searchCategoryById($row['category'], $db);
                $message['empty_baskets_weight'] = $row['empty_baskets_weight'];
                $message['basket_count'] = $row['basket_count'];
                $message['avg_basket_weight'] = $row['avg_basket_weight'];
                $basketDetails = json_decode($row['basket_details'] ?? '', true) ?: [];
                // Records saved before basket rows existed only have totals
                if (empty($basketDetails) && (floatval($row['empty_baskets_weight']) > 0 || intval($row['basket_count']) > 0)) {
                    $basketDetails[] = ['weight' => floatval($row['empty_baskets_weight']), 'count' => intval($row['basket_count'])];
                }
                $message['basketDetails'] = $basketDetails;
                $message['type'] = $row['type'] ?? 'Local';
                $message['processing_type'] = $row['processing_type'];
                
                if ($row['status'] == 'DISPATCH'){
                    $message['customer_supplier'] = searchCustomerNameById($row['customer'], $row['other_customer'], $db);
                    $parentId = searchCustomerParentById($row['customer'], $db);
                    $message['parent'] = searchCustomerNameById($parentId, '', $db);
                }else{
                    $message['customer_supplier'] = searchSupplierNameById($row['supplier'], $row['other_supplier'], $db);
                    $parentId = searchSupplierParentById($row['supplier'], $db);
                    $message['parent'] = searchSupplierNameById($parentId, '', $db);
                }

                $weightDetails = array();
                $totalItems = 0;
                $totalReject = 0;
                $totalWeight = 0; 
                $totalPrice = 0;
                if (isset($row['weight_details']) && !empty($row['weight_details'])){
                    $weightDetails = json_decode($row['weight_details'], true);
                    $totalItems = count($weightDetails);
                    $weightDetailsOut = [];
                    foreach ($weightDetails as $weight){
                        $weight['product_name'] = searchProductNameById($weight['product'], $db);
                        $currencyId = $weight['currency'] ?? null;
                        if (!$currencyId || $currencyId == '0' || $currencyId == 'null') {
                            $currencyId = null;
                        }
                        $weight['currency'] = $currencyId;
                        $weight['currency_name'] = $currencyId ? searchCurrencyNameById($currencyId, $db) : '';
                        
                        // Backward compatibility: if grade_id is missing, lookup by grade name
                        if (empty($weight['grade_id']) && !empty($weight['grade'])) {
                            $weight['grade_id'] = searchGradeIdByName($weight['grade'], $row['company'], $db);
                        } else if (!empty($weight['grade_id'])) {
                            $weight['grade'] = searchGradeNameById($weight['grade_id'], $db);
                        }

                        if (!empty($weight['supplier'])) {
                            $weight['supplier_name'] = searchSupplierNameById($weight['supplier'], '', $db);
                        }

                        $totalWeight += floatval($weight['net']);
                        $totalPrice += floatval($weight['total']);
                        $weightDetailsOut[] = $weight;
                    }
                    $weightDetails = $weightDetailsOut;
                }

                $message['weightDetails'] = $weightDetails;
                $message['totalItems'] = $totalItems;
                $message['totalWeight'] = $totalWeight;
                $message['totalPrice'] = $totalPrice;

                $rejectDetails = array();
                if (isset($row['reject_details']) && !empty($row['reject_details'])){
                    $rejectDetails = json_decode($row['reject_details'], true);
                    $rejectDetailsOut = [];

                    foreach ($rejectDetails as $reject){
                        $currencyId = $reject['currency'] ?? null;
                        if (!$currencyId || $currencyId === '0' || $currencyId === 'null') $currencyId = null;
                        $reject['currency'] = $currencyId;
                        $reject['currency_name'] = $currencyId ? searchCurrencyNameById($currencyId, $db) : '';

                        $totalReject += floatval($reject['net']);
                        $rejectDetailsOut[] = $reject;
                    }
                    $rejectDetails = $rejectDetailsOut;
                }

                $message['totalReject'] = $totalReject;
                $message['rejectDetails'] = $rejectDetails;

                // PROCESSING weigh out (customer) lines
                $weightOutDetails = array();
                $totalWeightOut = 0;
                if (isset($row['weight_out_details']) && !empty($row['weight_out_details'])){
                    $decodedOut = json_decode($row['weight_out_details'], true);
                    if (is_array($decodedOut)) {
                        foreach ($decodedOut as $weight){
                            $weight['product_name'] = searchProductNameById($weight['product'], $db);
                            $currencyId = $weight['currency'] ?? null;
                            if (!$currencyId || $currencyId == '0' || $currencyId == 'null') {
                                $currencyId = null;
                            }
                            $weight['currency'] = $currencyId;
                            $weight['currency_name'] = $currencyId ? searchCurrencyNameById($currencyId, $db) : '';
                            if (!empty($weight['grade_id'])) {
                                $weight['grade'] = searchGradeNameById($weight['grade_id'], $db);
                            }
                            $totalWeightOut += floatval($weight['net']);
                            $weightOutDetails[] = $weight;
                        }
                    }
                }
                $message['weightOutDetails'] = $weightOutDetails;
                $message['totalWeightOut'] = $totalWeightOut;

                if ($row['status'] == 'PROCESSING'){
                    $message['customer_name'] = searchCustomerNameById($row['customer'], $row['other_customer'], $db);
                    $message['supplier_name'] = searchSupplierNameById($row['supplier'], $row['other_supplier'], $db);
                }
            }
            
            echo json_encode(
                array(
                    "status" => "success",
                    "message" => $message
                ));   
        }
    }
}
else{
    echo json_encode(
        array(
            "status" => "failed",
            "message" => "Missing Attribute"
            )); 
}
?>