<?php
declare(strict_types=1);

final class CertificateController extends Controller
{
    public static function my(): void
    {
        $user = self::requireRole('student');
        Response::success([
            'certificates' => Certificate::listForStudent((int) $user['id']),
        ]);
    }

    public static function verify(): void
    {
        $input = self::input();
        $errors = Validator::validate($input, ['certificate_code' => 'required|string|min:5|max:80']);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        $certificate = Certificate::verify((string) $input['certificate_code']);
        if (!$certificate) {
            Response::error('Certificate not found', 404);
        }

        Response::success(['certificate' => $certificate]);
    }

    public static function pending(): void
    {
        self::requireRole('admin');
        Response::success([
            'certificates' => Certificate::pendingIssuance(),
        ]);
    }

    public static function issue(): void
    {
        self::requireRole('admin');
        self::requireCsrf();
        $user = self::currentUser();
        $input = self::input();

        $errors = Validator::validate($input, [
            'student_id' => 'required|integer',
            'course_id' => 'required|integer',
        ]);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        $certificateId = self::issueCertificate((int) $input['student_id'], (int) $input['course_id'], (int) $user['id']);
        Response::success(['certificate_id' => $certificateId], 'Certificate issued', 201);
    }

    public static function download(): void
    {
        $input = self::input();
        $errors = Validator::validate($input, ['certificate_code' => 'required|string|min:5|max:80']);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        $certificate = Certificate::verify((string) $input['certificate_code']);
        if (!$certificate) {
            Response::error('Certificate not found', 404);
        }

        Response::success([
            'download_url' => $certificate['pdf_path'] ? self::publicFileUrl((string) $certificate['pdf_path']) : null,
            'certificate' => $certificate,
        ]);
    }

    public static function autoIssueForCompletion(int $studentId, int $courseId): ?int
    {
        $existing = Certificate::verify(self::certificateCodeFor($studentId, $courseId));
        if ($existing) {
            return (int) $existing['id'];
        }

        return self::issueCertificate($studentId, $courseId, null, true);
    }

    public static function issueCertificate(int $studentId, int $courseId, ?int $issuedByUserId = null, bool $auto = false): int
    {
        $student = User::findIdentity($studentId);
        $course = Course::findDetailed($courseId);
        if (!$student || !$course) {
            throw new RuntimeException('Student or course not found.');
        }

        $certificateCode = self::certificateCodeFor($studentId, $courseId);
        $certificateId = Certificate::issue([
            'course_id' => $courseId,
            'student_id' => $studentId,
            'issued_by_user_id' => $issuedByUserId,
            'certificate_code' => $certificateCode,
            'status' => 'issued',
            'issued_at' => date('Y-m-d H:i:s'),
        ]);

        $certificate = Certificate::verify($certificateCode);
        $pdfPath = UPLOAD_CERTIFICATES_PATH . DIRECTORY_SEPARATOR . $certificateCode . '.pdf';
        PdfGenerator::createCertificate([
            'student_name' => $student['full_name'],
            'course_title' => $course['title'],
            'certificate_code' => $certificateCode,
            'issued_at' => date('Y-m-d H:i:s'),
        ], $pdfPath);

        Database::connection()->prepare('UPDATE certificates SET pdf_path = :pdf_path, template_snapshot_json = :template_snapshot_json WHERE id = :id')->execute([
            'pdf_path' => $pdfPath,
            'template_snapshot_json' => json_encode([
                'app_name' => APP_NAME,
                'student_name' => $student['full_name'],
                'course_title' => $course['title'],
                'certificate_code' => $certificateCode,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'id' => $certificateId,
        ]);

        if (!$auto) {
            Notification::createNotification([
                'user_id' => $studentId,
                'title' => 'Certificate issued',
                'message' => 'Your certificate for ' . $course['title'] . ' is now available.',
                'notification_type' => 'certificate',
                'related_type' => 'certificate',
                'related_id' => $certificateId,
            ]);
        }

        return $certificateId;
    }

    private static function certificateCodeFor(int $studentId, int $courseId): string
    {
        return 'EDU-' . strtoupper(substr(hash('sha256', $studentId . '|' . $courseId), 0, 12));
    }

    private static function publicFileUrl(string $path): string
    {
        $normalized = str_replace(BASE_PATH . DIRECTORY_SEPARATOR, '', $path);
        return str_replace(DIRECTORY_SEPARATOR, '/', $normalized);
    }
}
