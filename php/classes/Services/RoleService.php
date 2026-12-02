<?php
namespace App\Services;

/**
 * Custom roles of the session company. Global roles are read-only here.
 * The permission list itself is fixed (permissions table).
 */
class RoleService extends BaseService
{
    public function permissions(): array
    {
        $res = $this->db->query("SELECT code, name, grp FROM permissions ORDER BY sort");
        $groups = [];
        while ($r = $res->fetch_assoc()) {
            $groups[$r['grp']][] = ['code' => $r['code'], 'name' => $r['name']];
        }
        return $groups;
    }

    public function list(): array
    {
        $stmt = $this->db->prepare(
            "SELECT r.id, r.role_code, r.role_name, r.company, r.is_system,
                (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_code = r.role_code) AS perm_count,
                (SELECT COUNT(*) FROM users u WHERE u.role_code = r.role_code AND u.deleted = 0 AND u.customer = ?) AS user_count
             FROM roles r
             WHERE r.deleted = 0 AND r.role_code != 'SADMIN' AND (r.company IS NULL OR r.company = ?)
             ORDER BY r.company IS NOT NULL, r.role_name"
        );
        if (!$stmt) {
            throw new \RuntimeException('Unable to load roles');
        }
        $stmt->bind_param('ii', $this->company, $this->company);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function get(int $id): array
    {
        $role = $this->findVisible($id);
        $stmt = $this->db->prepare("SELECT permission_code FROM role_permissions WHERE role_code = ?");
        $stmt->bind_param('s', $role['role_code']);
        $stmt->execute();
        $res = $stmt->get_result();
        $codes = [];
        while ($r = $res->fetch_assoc()) {
            $codes[] = $r['permission_code'];
        }
        $stmt->close();
        $role['permissions'] = $codes;
        $role['editable'] = $this->isEditable($role);
        return $role;
    }

    public function save(int $id, string $name, array $codes): void
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 50) {
            throw new \InvalidArgumentException('Role name is required (max 50 characters)');
        }

        $codes = $this->validateCodes($codes);
        $this->assertUniqueName($name, $id);

        $this->db->begin_transaction();
        try {
            if ($id > 0) {
                $role = $this->findVisible($id);
                if (!$this->isEditable($role)) {
                    throw new \InvalidArgumentException('This role cannot be edited');
                }
                $stmt = $this->db->prepare("UPDATE roles SET role_name = ? WHERE id = ? AND company = ?");
                $stmt->bind_param('sii', $name, $id, $this->company);
                $stmt->execute();
                $stmt->close();
                $roleCode = $role['role_code'];
            } else {
                $temp = 'T' . substr(uniqid('', true), 0, 15);
                $stmt = $this->db->prepare("INSERT INTO roles (role_code, role_name, company, created_by) VALUES (?, ?, ?, ?)");
                $stmt->bind_param('ssii', $temp, $name, $this->company, $this->user);
                $stmt->execute();
                $newId = $stmt->insert_id;
                $stmt->close();

                $roleCode = 'C' . $this->company . '_' . $newId;
                $stmt = $this->db->prepare("UPDATE roles SET role_code = ? WHERE id = ?");
                $stmt->bind_param('si', $roleCode, $newId);
                $stmt->execute();
                $stmt->close();
            }

            $stmt = $this->db->prepare("DELETE FROM role_permissions WHERE role_code = ?");
            $stmt->bind_param('s', $roleCode);
            $stmt->execute();
            $stmt->close();

            $stmt = $this->db->prepare("INSERT INTO role_permissions (role_code, permission_code) VALUES (?, ?)");
            foreach ($codes as $code) {
                $stmt->bind_param('ss', $roleCode, $code);
                $stmt->execute();
            }
            $stmt->close();

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function delete(int $id): void
    {
        $role = $this->findVisible($id);
        if (!$this->isEditable($role)) {
            throw new \InvalidArgumentException('This role cannot be deleted');
        }

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE role_code = ? AND deleted = 0");
        $stmt->bind_param('s', $role['role_code']);
        $stmt->execute();
        $stmt->bind_result($inUse);
        $stmt->fetch();
        $stmt->close();
        if ($inUse > 0) {
            throw new \InvalidArgumentException('Role is still assigned to ' . $inUse . ' user(s)');
        }

        $stmt = $this->db->prepare("UPDATE roles SET deleted = 1 WHERE id = ? AND company = ?");
        $stmt->bind_param('ii', $id, $this->company);
        $stmt->execute();
        $stmt->close();
    }

    private function findVisible(int $id): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, role_code, role_name, company, is_system FROM roles
             WHERE id = ? AND deleted = 0 AND role_code != 'SADMIN' AND (company IS NULL OR company = ?)"
        );
        $stmt->bind_param('ii', $id, $this->company);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$row) {
            throw new \InvalidArgumentException('Role not found');
        }
        return $row;
    }

    // Global and system roles are managed from wms_admin only
    private function isEditable(array $role): bool
    {
        return $role['company'] !== null && (int)$role['company'] === $this->company && (int)$role['is_system'] === 0;
    }

    private function validateCodes(array $codes): array
    {
        $valid = [];
        $res = $this->db->query("SELECT code FROM permissions");
        while ($r = $res->fetch_assoc()) {
            $valid[$r['code']] = true;
        }

        $out = [];
        foreach (array_unique($codes) as $code) {
            if (!is_string($code) || !isset($valid[$code])) {
                throw new \InvalidArgumentException('Unknown permission');
            }
            // Cannot hand out a permission you do not have yourself
            if (!can($code)) {
                throw new \InvalidArgumentException('You cannot grant a permission you do not have');
            }
            $out[] = $code;
        }
        return $out;
    }

    private function assertUniqueName(string $name, int $exceptId): void
    {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM roles WHERE deleted = 0 AND role_name = ? AND id != ? AND (company IS NULL OR company = ?) LIMIT 1"
        );
        $stmt->bind_param('sii', $name, $exceptId, $this->company);
        $stmt->execute();
        $exists = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        if ($exists) {
            throw new \InvalidArgumentException('A role with this name already exists');
        }
    }
}
