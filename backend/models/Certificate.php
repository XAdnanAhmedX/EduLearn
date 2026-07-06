<?php
declare(strict_types=1);

final class Certificate extends Model
{
    protected static string $table = 'certificates';

    public static function listForStudent(int $studentId): array
    {
        return self::fetchAll(
            'SELECT c.*, co.title AS course_title, u.full_name AS student_name
             FROM certificates c
             INNER JOIN courses co ON co.id = c.course_id
             INNER JOIN users u ON u.id = c.student_id
             WHERE c.student_id = :student_id
             ORDER BY c.issued_at DESC, c.created_at DESC',
            ['student_id' => $studentId]
        );
    }

    public static function pendingIssuance(): array
    {
        return self::fetchAll(
            'SELECT c.*, co.title AS course_title, u.full_name AS student_name, u.email AS student_email
             FROM certificates c
             INNER JOIN courses co ON co.id = c.course_id
             INNER JOIN users u ON u.id = c.student_id
             WHERE c.status = "pending"
             ORDER BY c.created_at ASC'
        );
    }

    public static function verify(string $certificateCode): ?array
    {
        return self::fetchOne(
            'SELECT c.*, co.title AS course_title, u.full_name AS student_name
             FROM certificates c
             INNER JOIN courses co ON co.id = c.course_id
             INNER JOIN users u ON u.id = c.student_id
             WHERE c.certificate_code = :certificate_code
             LIMIT 1',
            ['certificate_code' => $certificateCode]
        );
    }

    public static function issue(array $data): int
    {
        $certificateCode = $data['certificate_code'] ?? 'EDU-' . strtoupper(bin2hex(random_bytes(5)));
        $verificationHash = hash('sha256', $certificateCode . '|' . (string) $data['student_id'] . '|' . (string) $data['course_id']);

        return self::create([
            'course_id' => (int) $data['course_id'],
            'student_id' => (int) $data['student_id'],
            'issued_by_user_id' => isset($data['issued_by_user_id']) ? (int) $data['issued_by_user_id'] : null,
            'certificate_code' => $certificateCode,
            'verification_hash' => $verificationHash,
            'pdf_path' => $data['pdf_path'] ?? null,
            'template_snapshot_json' => isset($data['template_snapshot_json']) ? json_encode($data['template_snapshot_json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'issued_at' => $data['issued_at'] ?? date('Y-m-d H:i:s'),
            'revoked_at' => $data['revoked_at'] ?? null,
            'status' => $data['status'] ?? 'issued',
        ]);
    }

    public static function revoke(int $certificateId): bool
    {
        return self::run('UPDATE certificates SET status = "revoked", revoked_at = NOW() WHERE id = :id', ['id' => $certificateId]);
    }
}
