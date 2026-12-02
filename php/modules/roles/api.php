<?php
require_once __DIR__ . '/../../db_connect.php';
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../permissions.php';

use App\Services\RoleService;

session_start();
header('Content-Type: application/json');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!isset($_SESSION['userID'])) {
    echo json_encode(['status' => 'failed', 'message' => 'Unauthorized']);
    exit;
}
requirePermission('settings.roles');

$action = $_POST['action'] ?? '';
$service = new RoleService(
    $db,
    (int)$_SESSION['customer'],
    (int)$_SESSION['userID'],
    (string)($_SESSION['role'] ?? '')
);

try {
    switch ($action) {
        case 'list':
            echo json_encode(['status' => 'success', 'data' => $service->list()]);
            break;

        case 'permissions':
            echo json_encode(['status' => 'success', 'data' => $service->permissions()]);
            break;

        case 'get':
            echo json_encode(['status' => 'success', 'data' => $service->get((int)($_POST['id'] ?? 0))]);
            break;

        case 'save':
            $codes = json_decode($_POST['permissions'] ?? '[]', true);
            if (!is_array($codes)) {
                throw new InvalidArgumentException('Invalid permissions');
            }
            $service->save((int)($_POST['id'] ?? 0), (string)($_POST['name'] ?? ''), $codes);
            echo json_encode(['status' => 'success', 'message' => 'Saved']);
            break;

        case 'delete':
            $service->delete((int)($_POST['id'] ?? 0));
            echo json_encode(['status' => 'success', 'message' => 'Deleted']);
            break;

        default:
            echo json_encode(['status' => 'failed', 'message' => 'Invalid action']);
    }
} catch (InvalidArgumentException $e) {
    echo json_encode(['status' => 'failed', 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('roles api: ' . $e->getMessage());
    echo json_encode(['status' => 'failed', 'message' => 'Something went wrong']);
}
