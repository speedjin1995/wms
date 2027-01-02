<?php
require_once '../../db_connect.php';
require_once '../../services/stockManagementService.php';

session_start();

if(!isset($_SESSION['userID'])){
	echo '<script type="text/javascript">location.href = "../login.html";</script>'; 
}

if(isset($_POST['id'], $_POST['cancelReason'])){
	$id = filter_input(INPUT_POST, 'id', FILTER_SANITIZE_STRING);
	$deleteReason = filter_input(INPUT_POST, 'cancelReason', FILTER_SANITIZE_STRING);
	$del = "1";

	// Get the type before deleting
	$productType = 'Local';
	if ($typeStmt = $db->prepare("SELECT type FROM wholesales WHERE id = ?")) {
		$typeStmt->bind_param('s', $id);
		$typeStmt->execute();
		$typeResult = $typeStmt->get_result();
		if ($typeRow = $typeResult->fetch_assoc()) {
			$productType = $typeRow['type'] ?? 'Local';
		}
		$typeStmt->close();
	}

	if ($stmt2 = $db->prepare("UPDATE wholesales SET deleted=?, delete_reason=?, modified_by=? WHERE id=? AND deleted='0'")) {
		$stmt2->bind_param('ssss', $del, $deleteReason, $_SESSION['userID'], $id);

		if($stmt2->execute()){
			// Already deleted: nothing was updated, so a repeat request must not return the stock again
			$justDeleted = $stmt2->affected_rows > 0;
			$stmt2->close();

			if ($justDeleted && in_array('stocks', $_SESSION['products'])) {
				processDeleteRawStock($db, $id, 'wholesales', $_SESSION['customer'], $_SESSION['userID'], $productType);
			}

			$db->close();
			
			echo json_encode(
    	        array(
    	            "status"=> "success", 
    	            "message"=> "Deleted"
    	        )
    	    );
		} else{
		    echo json_encode(
    	        array(
    	            "status"=> "failed", 
    	            "message"=> $stmt2->error
    	        )
    	    );
		}
	} 
	else{
	    echo json_encode(
	        array(
	            "status"=> "failed", 
	            "message"=> "Somthings wrong"
	        )
	    );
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
