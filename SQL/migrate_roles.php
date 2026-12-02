<?php
/**
 * One-off: move users.allow_add/edit/delete/price into roles.
 *
 * Run AFTER the "Roles & permissions" block of deploy.sql.
 *   php sql/migrate_roles.php          dry run, prints what would change
 *   php sql/migrate_roles.php --apply  does it (take a DB backup first)
 *
 * Users whose flags match their role's default grants keep their role.
 * Others get a custom role of their company, e.g. "Operator (no delete)".
 * Safe to run twice: existing custom roles are reused.
 */
if (PHP_SAPI !== 'cli') {
    exit('CLI only');
}

require_once __DIR__ . '/../php/db_connect.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$apply = in_array('--apply', $argv, true);

// flag column => permission code
$flagPerms = [
    'allow_add' => 'record.add',
    'allow_edit' => 'record.edit',
    'allow_delete' => 'record.delete',
    'allow_price' => 'price.view',
];
$flagLabels = ['allow_add' => 'add', 'allow_edit' => 'edit', 'allow_delete' => 'delete', 'allow_price' => 'price'];

// Default grants of each base role, limited to the 4 flag permissions
$base = [];
$res = $db->query("SELECT role_code, permission_code FROM role_permissions WHERE permission_code IN ('" . implode("','", $flagPerms) . "')");
while ($r = $res->fetch_assoc()) {
    $base[$r['role_code']][$r['permission_code']] = true;
}
if (!$base) {
    exit("No role_permissions found. Run the deploy.sql roles block first.\n");
}

$roleNames = [];
$res = $db->query("SELECT role_code, role_name FROM roles WHERE company IS NULL");
while ($r = $res->fetch_assoc()) {
    $roleNames[$r['role_code']] = $r['role_name'];
}

$users = $db->query("SELECT id, customer, role_code, allow_add, allow_edit, allow_delete, allow_price FROM users WHERE deleted = 0 AND role_code IN ('ADMIN','MANAGER','NORMAL')");

$created = [];   // key => role_code
$moved = 0;
$kept = 0;

while ($u = $users->fetch_assoc()) {
    $wanted = [];
    foreach ($flagPerms as $col => $perm) {
        if ($u[$col] === 'Y') {
            $wanted[$perm] = true;
        }
    }
    $default = $base[$u['role_code']] ?? [];
    ksort($wanted);
    ksort($default);
    if ($wanted == $default) {
        $kept++;
        continue;
    }

    $key = $u['customer'] . '|' . $u['role_code'] . '|' . implode(',', array_keys($wanted));
    if (!isset($created[$key])) {
        // describe the difference from the base role
        $parts = [];
        foreach ($flagPerms as $col => $perm) {
            $has = isset($wanted[$perm]);
            $hadDefault = isset($default[$perm]);
            if ($has && !$hadDefault) {
                $parts[] = $flagLabels[$col];
            } elseif (!$has && $hadDefault) {
                $parts[] = 'no ' . $flagLabels[$col];
            }
        }
        $name = mb_substr(($roleNames[$u['role_code']] ?? $u['role_code']) . ' (' . implode(', ', $parts) . ')', 0, 50);

        $stmt = $db->prepare("SELECT role_code FROM roles WHERE company = ? AND role_name = ? AND deleted = 0");
        $stmt->bind_param('is', $u['customer'], $name);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($existing) {
            $created[$key] = $existing['role_code'];
        } elseif (!$apply) {
            $created[$key] = '(new)';
        } else {
            $temp = 'T' . substr(uniqid('', true), 0, 15);
            $stmt = $db->prepare("INSERT INTO roles (role_code, role_name, company) VALUES (?, ?, ?)");
            $stmt->bind_param('ssi', $temp, $name, $u['customer']);
            $stmt->execute();
            $newId = $stmt->insert_id;
            $stmt->close();

            $code = 'C' . $u['customer'] . '_' . $newId;
            $stmt = $db->prepare("UPDATE roles SET role_code = ? WHERE id = ?");
            $stmt->bind_param('si', $code, $newId);
            $stmt->execute();
            $stmt->close();

            // start from everything the base role has, then adjust the 4 flag perms
            $stmt = $db->prepare("INSERT IGNORE INTO role_permissions (role_code, permission_code) SELECT ?, permission_code FROM role_permissions WHERE role_code = ?");
            $stmt->bind_param('ss', $code, $u['role_code']);
            $stmt->execute();
            $stmt->close();

            $stmt = $db->prepare("DELETE FROM role_permissions WHERE role_code = ? AND permission_code = ?");
            $ins = $db->prepare("INSERT IGNORE INTO role_permissions (role_code, permission_code) VALUES (?, ?)");
            foreach ($flagPerms as $perm) {
                if (isset($wanted[$perm])) {
                    $ins->bind_param('ss', $code, $perm);
                    $ins->execute();
                } else {
                    $stmt->bind_param('ss', $code, $perm);
                    $stmt->execute();
                }
            }
            $stmt->close();
            $ins->close();

            $created[$key] = $code;
            echo "created role $code: $name (company {$u['customer']})\n";
        }
    }

    if ($apply) {
        $stmt = $db->prepare("UPDATE users SET role_code = ? WHERE id = ?");
        $stmt->bind_param('si', $created[$key], $u['id']);
        $stmt->execute();
        $stmt->close();
    }
    $moved++;
}

echo ($apply ? "APPLIED" : "DRY RUN") . ": $kept users unchanged, $moved users " . ($apply ? "moved" : "would move") . " to " . count($created) . " custom role(s).\n";
if (!$apply) {
    echo "Re-run with --apply after taking a DB backup.\n";
}
