<?php
require_once '../../db_connect.php';
require_once '../../uploadFileHelper.php';
require_once '../../lookup.php';
require_once '../../services/stockManagementService.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
session_start();
require_once __DIR__ . '/../../permissions.php';
if (isset($_POST['id']) && $_POST['id'] != '') {
    requirePermission('record.edit');
} else {
    requirePermission('record.add');
}

function groupWeightDetails($weightDetails) {
    $grouped = [];
    foreach ($weightDetails as $detail) {
        $product = $detail['product'] ?? '';
        $grade = $detail['to_grade'] ?? $detail['grade'] ?? '';
        $key = $product . '_' . $grade;

        if (isset($grouped[$key])) {
            $grouped[$key]['net'] += floatval($detail['net'] ?? 0);
        } else {
            $grouped[$key] = [
                'product' => $product,
                'grade' => $grade,
                'net' => floatval($detail['net'] ?? 0)
            ];
        }
    }
    return $grouped;
}

if(isset($_POST['startTime'])){
    $userID = $_SESSION['userID'];
    $company = $_SESSION['customer'];
    $startTime = filter_input(INPUT_POST, 'startTime', FILTER_SANITIZE_STRING);
    $endTime = null;
    $remarks = null;
    $gradingNo = null;
    $category = null;
    $location = null;
    $type = 'Local';

    $startDateTimeObj = DateTime::createFromFormat('d/m/Y H:i', $startTime);
    $startDateTime = $startDateTimeObj->format("d/m/Y 00:00:00");
    $startDateTime2 = $startDateTimeObj->format("Ymd");
    $startDateTime3 = $startDateTimeObj->format("Y-m-d H:i:s");
    $currentDateTimeObj = new DateTime();
	$year = $currentDateTimeObj->format("y");

    if(isset($_POST['endTime']) && $_POST['endTime'] != null && $_POST['endTime'] != ''){
        $endTime = $_POST['endTime'];
        $endTimeObj = DateTime::createFromFormat('d/m/Y H:i', $endTime);
        $endDateTime = $endTimeObj->format("Y-m-d H:i:s");
    }

    if(isset($_POST['remarks']) && $_POST['remarks'] != null && $_POST['remarks'] != ''){
		$remarks = $_POST['remarks'];
	}

    if(isset($_POST['category']) && $_POST['category'] != null && $_POST['category'] != ''){
		$category = $_POST['category'];
	}

    if(isset($_POST['location']) && $_POST['location'] != null && $_POST['location'] != ''){
		$location = $_POST['location'];
	}

    if(!isset($_POST['gradingNo']) || $_POST['gradingNo'] == null || $_POST['gradingNo'] == ''){
		$gradingNo = 'G'.$startDateTime2;

		if ($select_stmt = $db->prepare("SELECT COUNT(*) FROM grading WHERE created_date >= ? AND deleted='0' AND company = ?")) {
            $select_stmt->bind_param('ss', $startDateTime, $company);
            
            // Execute the prepared query.
            if (! $select_stmt->execute()) {
                echo json_encode(
                    array(
                        "status" => "failed",
                        "message" => "Failed to get latest count"
                    )); 
            }
            else{
                $result = $select_stmt->get_result();
                $count = 1;
                
                if ($row = $result->fetch_assoc()) {
                    $count = (int)$row['COUNT(*)'] + 1;
                }

                $charSize = strlen(strval($count));

                for($i=0; $i<(4-(int)$charSize); $i++){
                    $gradingNo.='0';  // S0000
                }
        
                $gradingNo .= strval($count);  //S00009
                
                // Check grading
                do {
                    // Generate the grading number
                    if ($select_stmt2 = $db->prepare("SELECT COUNT(*) FROM grading WHERE grading_no = ? AND company =?")) {
                        $select_stmt2->bind_param('ss', $gradingNo, $company);
                        
                        // Execute the prepared query to check if the grading number exists
                        if (! $select_stmt2->execute()) {
                            break; // Exit the loop if there's an error
                        }
                        
                        $result = $select_stmt2->get_result();
                        $row = $result->fetch_assoc();
                        $existing_count = (int)$row['COUNT(*)'];
                        
                        if ($existing_count == 0) {
                            // If the grading number does not exist in the table, exit the loop
                            break;
                        }
                        
                        // If the grading number already exists, increment the count and generate a new grading number
                        $count++; // Increment the count
                        $charSize = strlen(strval($count));
                        $gradingNo = 'G'.$startDateTime2;  // Reset the sergradingial number
                        
                        // Generate the new grading number
                        for($ind = 0; $ind < (4 - (int)$charSize); $ind++) {
                            $gradingNo .= '0'; // Append leading zeros
                        }
                        $gradingNo .= strval($count); // Append the count
                    }
                } while (true);
			}
		}
		
		$select_stmt->close();
	}
	else{
	    $gradingNo = $_POST['gradingNo'];
	}

    if(isset($_POST['id']) && $_POST['id'] != null && $_POST['id'] != ''){
        // Fetch existing grading_items for stock reversal on edit
        $existingGroupedWeights = [];
        if (in_array('stocks', $_SESSION['products'])) {
            $existItemsStmt = $db->prepare("SELECT product_id AS product, to_grade AS grade, nett_weight AS net FROM grading_items WHERE grading_id = ? AND deleted = '0' AND to_grade <> 'REJ'");
            $existItemsStmt->bind_param('s', $_POST['id']);
            $existItemsStmt->execute();
            $existingItems = $existItemsStmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $existItemsStmt->close();
            foreach ($existingItems as $ei) {
                $key = $ei['product'] . '_' . $ei['grade'];
                $existingGroupedWeights[$key]['product'] = $ei['product'];
                $existingGroupedWeights[$key]['grade'] = $ei['grade'];
                $existingGroupedWeights[$key]['net'] = ($existingGroupedWeights[$key]['net'] ?? 0) + floatval($ei['net']);
            }
        }

        $oldTypeStmt = $db->prepare("SELECT type FROM grading WHERE id = ?");
        $oldTypeStmt->bind_param('s', $_POST['id']);
        $oldTypeStmt->execute();
        $oldTypeRow = $oldTypeStmt->get_result()->fetch_assoc();
        $oldTypeStmt->close();
        $oldType = $oldTypeRow['type'] ?? 'Local';

        if ($update_stmt = $db->prepare("UPDATE grading SET grading_no=?, location=?, start_date=?, end_date=?, product_category=?, remark=?, type=?, modified_by=? WHERE id=?")){
            $update_stmt->bind_param('sssssssss', $gradingNo, $location, $startDateTime3, $endDateTime, $category, $remarks, $type, $userID, $_POST['id']);
            
            // Execute the prepared query.
            if (! $update_stmt->execute()){
                echo json_encode(
                    array(
                        "status"=> "failed", 
                        "message"=> $update_stmt->error
                    )
                );

            } 
            else{
                $update_stmt->close();

                // Update grading_items
                if(isset($_POST['weightDetails']) && $_POST['weightDetails'] != null && $_POST['weightDetails'] != ''){
                    $data = $_POST['weightDetails'];

                    // Update grading_items deleted to 0 first
                    if ($delete_stmt = $db->prepare("UPDATE grading_items SET deleted='1' WHERE grading_id=? AND to_grade <> 'REJ'")){
                        $delete_stmt->bind_param('s', $_POST['id']);
                        $delete_stmt->execute();
                        $delete_stmt->close();

                        foreach($data as $key => $weightDetail){
                            $time = date('Y-m-d') . ' ' . $weightDetail['time'];
                            $toGrade = $weightDetail['to_grade'] ?? '';
                            if (isset($weightDetail['gradingItemId']) && $weightDetail['gradingItemId'] != null && $weightDetail['gradingItemId'] != ''){
                                if ($update_stmt2 = $db->prepare("UPDATE grading_items SET product_id=?, to_grade=?, gross_weight=?, tare_weight=?, nett_weight=?, weighing_time=?, photo_path=?, deleted='0' WHERE id=?")){
                                    $update_stmt2->bind_param('ssssssss', $weightDetail['product'], $toGrade, $weightDetail['gross'], $weightDetail['tare'], $weightDetail['net'], $time, $weightDetail['photoPath'], $weightDetail['gradingItemId']);
                                    $update_stmt2->execute();
                                    $update_stmt2->close();
                                }
                            }else{
                                if ($insert_stmt2 = $db->prepare("INSERT INTO grading_items (grading_id, product_id, to_grade, gross_weight, tare_weight, nett_weight, weighing_time, photo_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")){
                                    $insert_stmt2->bind_param('ssssssss', $_POST['id'], $weightDetail['product'], $toGrade, $weightDetail['gross'], $weightDetail['tare'], $weightDetail['net'], $time, $weightDetail['photoPath']);
                                    $insert_stmt2->execute();
                                    $insert_stmt2->close();
                                }
                            }
                        }
                    }
                }

                if(isset($_POST['rejectDetails']) && $_POST['rejectDetails'] != null && $_POST['rejectDetails'] != ''){
                    $rejectData = $_POST['rejectDetails'];

                    // Update grading_items deleted for REJ items
                    if ($delete_stmt = $db->prepare("UPDATE grading_items SET deleted='1' WHERE grading_id=? AND to_grade = 'REJ'")){
                        $delete_stmt->bind_param('s', $_POST['id']);
                        $delete_stmt->execute();
                        $delete_stmt->close();

                        foreach($rejectData as $key => $rejectDetail){
                            $rejectTime = date('Y-m-d') . ' ' . $rejectDetail['time'];
                            if (isset($rejectDetail['gradingItemId']) && $rejectDetail['gradingItemId'] != null && $rejectDetail['gradingItemId'] != ''){
                                if ($update_stmt3 = $db->prepare("UPDATE grading_items SET product_id=?, to_grade=?, gross_weight=?, tare_weight=?, nett_weight=?, weighing_time=?, photo_path=?, deleted='0' WHERE id=?")){
                                    $update_stmt3->bind_param('ssssssss', $rejectDetail['product'], $rejectDetail['grade'], $rejectDetail['gross'], $rejectDetail['tare'], $rejectDetail['net'], $rejectTime, $rejectDetail['photoPath'], $rejectDetail['gradingItemId']);
                                    $update_stmt3->execute();
                                    $update_stmt3->close();
                                }
                            }else{
                                if ($insert_stmt3 = $db->prepare("INSERT INTO grading_items (grading_id, product_id, to_grade, gross_weight, tare_weight, nett_weight, weighing_time, photo_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")){
                                    $insert_stmt3->bind_param('ssssssss', $_POST['id'], $rejectDetail['product'], $rejectDetail['grade'], $rejectDetail['gross'], $rejectDetail['tare'], $rejectDetail['net'], $rejectTime, $rejectDetail['photoPath']);
                                    $insert_stmt3->execute();
                                    $insert_stmt3->close();
                                }
                            }
                        }
                    }
                }

                // Process grading stock balance
                if (in_array('stocks', $_SESSION['products']) && isset($_POST['weightDetails'])) {
                    $productWeights = groupWeightDetails($_POST['weightDetails']);
                    if ($oldType !== $type) {
                        // Type changed: reverse everything under the old type, then re-add under the new one
                        processDeleteGradingStock($db, $_POST['id'], $company, $userID, 'grading', $oldType);
                        foreach ($productWeights as $productWeight) {
                            processGradingStock($db, $productWeight['product'], $productWeight['grade'], $company, $productWeight['net'], $userID, false, 0, $_POST['id'], true, 'grading', 'GRADING', $type);
                        }
                    } else {
                        // Reverse old product/grade lines that were removed from the grading
                        foreach ($existingGroupedWeights as $oldKey => $oldWeight) {
                            if (isset($productWeights[$oldKey])) continue;
                            processGradingStock($db, $oldWeight['product'], $oldWeight['grade'], $company, 0, $userID, true, $oldWeight['net'], $_POST['id'], true, 'grading', 'GRADING', $type);
                        }

                        foreach ($productWeights as $key => $productWeight) {
                            $afterValue  = $productWeight['net'];
                            $beforeValue = $existingGroupedWeights[$key]['net'] ?? 0;
                            if (floatval($afterValue) == floatval($beforeValue)) continue;
                            processGradingStock($db, $productWeight['product'], $productWeight['grade'], $company, $afterValue, $userID, true, $beforeValue, $_POST['id'], true, 'grading', 'GRADING', $type);
                        }
                    }
                }

                $db->close();
                
                echo json_encode(
                    array(
                        "status"=> "success", 
                        "message"=> "Updated Successfully!!" 
                    )
                );
            }
        } else{

            echo json_encode(
                array(
                    "status"=> "failed", 
                    "message"=> $update_stmt->error
                )
            );
        }
    }
    else{
        if ($insert_stmt = $db->prepare("INSERT INTO grading (grading_no, location, start_date, end_date, product_category, remark, type, company, created_by) VALUES  (?, ?, ?, ?, ?, ?, ?, ?, ?)")){
            $insert_stmt->bind_param('sssssssss', $gradingNo, $location, $startDateTime3, $endDateTime, $category, $remarks, $type, $company, $userID);
                        
            // Execute the prepared query.
            if (! $insert_stmt->execute()){
                echo json_encode(
                    array(
                        "status"=> "failed", 
                        "message"=> $insert_stmt->error
                    )
                );
            } 
            else{
                $gradingId = $insert_stmt->insert_id;
                $insert_stmt->close();

                # Insert into grading_items table
                if(isset($_POST['weightDetails']) && $_POST['weightDetails'] != null && $_POST['weightDetails'] != ''){
                    $data = $_POST['weightDetails'];
                    foreach($data as $key => $weightDetail){
                        $time = date('Y-m-d') . ' ' . $weightDetail['time'];
                        $toGrade = $weightDetail['to_grade'] ?? '';
                        if ($insert_stmt2 = $db->prepare("INSERT INTO grading_items (grading_id, product_id, to_grade, gross_weight, tare_weight, nett_weight, weighing_time, photo_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")){
                            $insert_stmt2->bind_param('ssssssss', $gradingId, $weightDetail['product'], $toGrade, $weightDetail['gross'], $weightDetail['tare'], $weightDetail['net'], $time, $weightDetail['photoPath']);
                            $insert_stmt2->execute();
                            $insert_stmt2->close();
                        }
                    }
                }

                if(isset($_POST['rejectDetails']) && $_POST['rejectDetails'] != null && $_POST['rejectDetails'] != ''){
                    $data = $_POST['rejectDetails']; 
                    foreach($data as $key => $rejectDetail){
                        $rejectTime = date('Y-m-d') . ' ' . $rejectDetail['time'];
                        if ($insert_stmt3 = $db->prepare("INSERT INTO grading_items (grading_id, product_id, to_grade, gross_weight, tare_weight, nett_weight, weighing_time, photo_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")){
                            $insert_stmt3->bind_param('ssssssss', $gradingId, $rejectDetail['product'], $rejectDetail['grade'], $rejectDetail['gross'], $rejectDetail['tare'], $rejectDetail['net'], $rejectTime, $rejectDetail['photoPath']);
                            $insert_stmt3->execute();
                            $insert_stmt3->close();
                        }
                    }
                }

                // Process grading stock balance
                if (in_array('stocks', $_SESSION['products']) && isset($_POST['weightDetails'])) {
                    $productWeights = groupWeightDetails($_POST['weightDetails']);
                    foreach ($productWeights as $weight) {
                        processGradingStock($db, $weight['product'], $weight['grade'], $company, $weight['net'], $userID, false, 0, $gradingId, true, 'grading', 'GRADING', $type);
                    }
                }

                $db->close();
                
                echo json_encode(
                    array(
                        "status"=> "success", 
                        "message"=> "Added Successfully!!" 
                    )
                );
            }
        } 
        else{
            echo json_encode(
                array(
                    "status"=> "failed", 
                    "message"=> "Failed to prepare statement"
                )
            );
        }
    }
}
else{
    echo json_encode(
        array(
            "status"=> "failed", 
            "message"=> "Please fill in all the fields"
        )
    );
}

?>