<?php
/**
 * Role permissions. Needs session_start() and $db (mysqli) before use.
 * SADMIN bypasses every check (vendor superuser).
 */

function loadPermissions($db, $roleCode)
{
    $codes = [];
    if ($stmt = $db->prepare("SELECT permission_code FROM role_permissions WHERE role_code = ?")) {
        $stmt->bind_param('s', $roleCode);
        if ($stmt->execute()) {
            $res = $stmt->get_result();
            while ($r = $res->fetch_assoc()) {
                $codes[] = $r['permission_code'];
            }
        }
        $stmt->close();
    }
    $_SESSION['permissions'] = $codes;
    return $codes;
}

function can($code)
{
    if (($_SESSION['role'] ?? '') === 'SADMIN') {
        return true;
    }
    return in_array($code, $_SESSION['permissions'] ?? [], true);
}

// For AJAX handlers: stop with the standard failed JSON when not allowed.
function requirePermission($code)
{
    if (can($code)) {
        return;
    }
    echo json_encode([
        'status' => 'failed',
        'message' => 'You do not have permission to do this',
    ]);
    exit;
}

// For full pages: stop with a plain message.
function requirePagePermission($code)
{
    if (can($code)) {
        return;
    }
    http_response_code(403);
    echo 'Access denied';
    exit;
}
