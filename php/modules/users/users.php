<?php
require_once '../../db_connect.php';
require_once '../../permissions.php';

session_start();

if(!isset($_SESSION['userID'])){
    echo '<script type="text/javascript">';
    echo 'window.location.href = "../login.html";</script>';
}
else{
    $userId = $_SESSION['userID'];
}

if(isset($_POST['username'], $_POST['name'], $_POST['userRole'], $_POST['customer'])){
    $username = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_STRING);
	$name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
    $roleCode = filter_input(INPUT_POST, 'userRole', FILTER_SANITIZE_STRING);
    $customer = filter_input(INPUT_POST, 'customer', FILTER_SANITIZE_STRING);
    $sessionRole = $_SESSION['role'] ?? '';
    if ($sessionRole != 'SADMIN') {
        // A company can only create users in its own company
        $customer = $_SESSION['customer'];
    }

    // Role must be a global role or a custom role of the target company
    $roleOk = false;
    if ($roleStmt = $db->prepare("SELECT 1 FROM roles WHERE role_code = ? AND deleted = 0 AND (company IS NULL OR company = ?)")) {
        $roleStmt->bind_param('si', $roleCode, $customer);
        $roleStmt->execute();
        $roleOk = $roleStmt->get_result()->num_rows > 0;
        $roleStmt->close();
    }
    if (!$roleOk || ($roleCode == 'SADMIN' && $sessionRole != 'SADMIN')) {
        echo json_encode(array("status" => "failed", "message" => "Invalid role"));
        exit;
    }
    requirePermission('settings.users');
    $location = null;
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $email = ($email === '' || $email === false) ? null : $email;

    if(isset($_POST['location']) && $_POST['location'] != null && $_POST['location'] != ''){
		$location = $_POST['location'];
	}

    if($_POST['id'] != null && $_POST['id'] != ''){
        if ($update_stmt = $db->prepare("UPDATE users SET username=?, name=?, role_code=?, customer=?, location=?, email=? WHERE id=?")) {
            $update_stmt->bind_param('ssssssi', $username, $name, $roleCode, $customer, $location, $email, $_POST['id']);
            
            // Execute the prepared query.
            if (! $update_stmt->execute()) {
                echo json_encode(
                    array(
                        "status"=> "failed", 
                        "message"=> $update_stmt->error
                    )
                );
            }
            else{
                $update_stmt->close();
                $db->close();
                
                echo json_encode(
                    array(
                        "status"=> "success", 
                        "message"=> "Updated Successfully"
                    )
                );
            }
        }
    }
    else{
        $random_salt = hash('sha512', uniqid(openssl_random_pseudo_bytes(16), TRUE));
        $password = '123456';
        $password = hash('sha512', $password . $random_salt);

        if ($insert_stmt = $db->prepare("INSERT INTO users (username, name, password, salt, created_by, role_code, customer, location, email) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)")) {
            $insert_stmt->bind_param('sssssssss', $username, $name, $password, $random_salt, $userId, $roleCode, $customer, $location, $email);
            
            // Execute the prepared query.
            if (! $insert_stmt->execute()) {
                echo json_encode(
                    array(
                        "status"=> "failed", 
                        "message"=> $insert_stmt->error
                    )
                );
            }
            else{
                $insert_stmt->close();
                $db->close();
                
                echo json_encode(
                    array(
                        "status"=> "success", 
                        "message"=> "Added Successfully!!" 
                    )
                );
            }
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