<?php
declare(strict_types=1);

final class User extends Model
{
    protected static string $table = 'users';

    public static function findByEmail(string $email): ?array
    {
        return self::fetchOne(
            'SELECT u.*, r.code AS role_code, r.name AS role_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.email = :email
             LIMIT 1',
            ['email' => $email]
        );
    }

    public static function findIdentity(int $userId): ?array
    {
        return self::fetchOne(
            'SELECT u.id, u.full_name, u.email, r.code AS role, u.approval_status, u.account_status
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.id = :id
             LIMIT 1',
            ['id' => $userId]
        );
    }

    public static function authenticate(string $email, string $password): ?array
    {
        $user = self::findByEmail($email);
        if (!$user || !Security::verifyPassword($password, (string) $user['password_hash'])) {
            return null;
        }

        return $user;
    }

    public static function createAccount(array $data): int
    {
        $role = Role::findByCode((string) ($data['role'] ?? 'student'));
        if (!$role) {
            throw new RuntimeException('Invalid role.');
        }

        $payload = [
            'role_id' => (int) $role['id'],
            'full_name' => trim((string) $data['full_name']),
            'email' => strtolower(trim((string) $data['email'])),
            'password_hash' => Security::hashPassword((string) $data['password']),
            'phone' => $data['phone'] ?? null,
            'avatar_path' => $data['avatar_path'] ?? null,
            'bio' => $data['bio'] ?? null,
            'expertise' => $data['expertise'] ?? null,
            'experience_years' => isset($data['experience_years']) ? (int) $data['experience_years'] : null,
            'approval_status' => $role['code'] === 'teacher' ? 'pending' : 'approved',
            'account_status' => 'active',
            'email_verified_at' => null,
            'last_login_at' => null,
            'remember_token_hash' => null,
        ];

        return self::create($payload);
    }

    public static function listByRole(string $roleCode, ?string $approvalStatus = null): array
    {
        $sql = 'SELECT u.id, u.full_name, u.email, u.approval_status, u.account_status, u.created_at, r.code AS role
                FROM users u
                INNER JOIN roles r ON r.id = u.role_id
                WHERE r.code = :role_code';
        $params = ['role_code' => $roleCode];

        if ($approvalStatus !== null) {
            $sql .= ' AND u.approval_status = :approval_status';
            $params['approval_status'] = $approvalStatus;
        }

        $sql .= ' ORDER BY u.created_at DESC';
        return self::fetchAll($sql, $params);
    }

    public static function listWithRoleFilter(?string $roleCode = null, ?string $approvalStatus = null): array
    {
        $sql = 'SELECT u.id, u.full_name, u.email, u.approval_status, u.account_status, u.created_at, r.code AS role, r.name AS role_name
                FROM users u
                INNER JOIN roles r ON r.id = u.role_id
                WHERE 1 = 1';
        $params = [];

        if ($roleCode !== null) {
            $sql .= ' AND r.code = :role_code';
            $params['role_code'] = $roleCode;
        }

        if ($approvalStatus !== null) {
            $sql .= ' AND u.approval_status = :approval_status';
            $params['approval_status'] = $approvalStatus;
        }

        $sql .= ' ORDER BY u.created_at DESC';

        return self::fetchAll($sql, $params);
    }

    public static function updateApprovalStatus(int $id, string $approvalStatus): bool
    {
        return self::run(
            'UPDATE users SET approval_status = :approval_status WHERE id = :id',
            ['approval_status' => $approvalStatus, 'id' => $id]
        );
    }

    public static function updateLastLogin(int $id): bool
    {
        return self::run('UPDATE users SET last_login_at = NOW() WHERE id = :id', ['id' => $id]);
    }

    public static function updateAccountStatus(int $id, string $status): bool
    {
        return self::run('UPDATE users SET account_status = :status WHERE id = :id', ['status' => $status, 'id' => $id]);
    }
}
