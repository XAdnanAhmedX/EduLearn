<?php
declare(strict_types=1);

final class AdminController extends Controller
{
    public static function users(): void
    {
        self::requireRole('admin');
        $input = self::input();

        Response::success([
            'users' => User::listWithRoleFilter($input['role'] ?? null, $input['approval_status'] ?? null),
        ]);
    }

    public static function approveTeacher(): void
    {
        self::requireRole('admin');
        self::requireCsrf();
        $input = self::input();
        $errors = Validator::validate($input, ['user_id' => 'required|integer']);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        User::updateApprovalStatus((int) $input['user_id'], 'approved');
        Notification::createNotification([
            'user_id' => (int) $input['user_id'],
            'title' => 'Instructor approved',
            'message' => 'Your instructor account has been approved.',
            'notification_type' => 'approval',
            'related_type' => 'user',
            'related_id' => (int) $input['user_id'],
        ]);

        Response::success(['user_id' => (int) $input['user_id']], 'Instructor approved');
    }

    public static function rejectTeacher(): void
    {
        self::requireRole('admin');
        self::requireCsrf();
        $input = self::input();
        $errors = Validator::validate($input, ['user_id' => 'required|integer']);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        User::updateApprovalStatus((int) $input['user_id'], 'rejected');
        Notification::createNotification([
            'user_id' => (int) $input['user_id'],
            'title' => 'Instructor application rejected',
            'message' => 'Your instructor account was not approved.',
            'notification_type' => 'approval',
            'related_type' => 'user',
            'related_id' => (int) $input['user_id'],
        ]);

        Response::success(['user_id' => (int) $input['user_id']], 'Instructor rejected');
    }

    public static function pendingTeachers(): void
    {
        self::requireRole('admin');
        Response::success([
            'teachers' => User::listByRole('teacher', 'pending'),
        ]);
    }

    public static function categories(): void
    {
        self::requireRole('admin');
        Response::success([
            'categories' => Category::allWithCourseCounts(),
        ]);
    }

    public static function createCategory(): void
    {
        self::requireRole('admin');
        self::requireCsrf();
        $input = self::input();
        $errors = Validator::validate($input, [
            'name' => 'required|string|min:2|max:120',
            'description' => 'nullable|string|max:5000',
            'sort_order' => 'nullable|integer',
        ]);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        $categoryId = Category::createCategory([
            'name' => $input['name'],
            'slug' => $input['slug'] ?? StrHelper::slugify((string) $input['name']),
            'description' => $input['description'] ?? null,
            'is_active' => $input['is_active'] ?? 1,
            'sort_order' => $input['sort_order'] ?? 0,
        ]);

        Response::success(['category_id' => $categoryId], 'Category created', 201);
    }

    public static function updateCategory(): void
    {
        self::requireRole('admin');
        self::requireCsrf();
        $input = self::input();
        $errors = Validator::validate($input, [
            'category_id' => 'required|integer',
            'name' => 'required|string|min:2|max:120',
        ]);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        Category::updateCategory((int) $input['category_id'], [
            'name' => $input['name'],
            'slug' => $input['slug'] ?? StrHelper::slugify((string) $input['name']),
            'description' => $input['description'] ?? null,
            'is_active' => $input['is_active'] ?? 1,
            'sort_order' => $input['sort_order'] ?? 0,
        ]);

        Response::success(['category_id' => (int) $input['category_id']], 'Category updated');
    }

    public static function deleteCategory(): void
    {
        self::requireRole('admin');
        self::requireCsrf();
        $input = self::input();
        $errors = Validator::validate($input, ['category_id' => 'required|integer']);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        Category::deleteById((int) $input['category_id']);
        Response::success(['category_id' => (int) $input['category_id']], 'Category deleted');
    }

    public static function courses(): void
    {
        self::requireRole('admin');
        Response::success([
            'courses' => Course::adminCourses(),
        ]);
    }

    public static function createCourse(): void
    {
        self::requireRole('admin');
        self::requireCsrf();
        $user = self::currentUser();
        $input = self::input();

        $errors = Validator::validate($input, [
            'category_id' => 'required|integer',
            'title' => 'required|string|min:3|max:180',
            'slug' => 'nullable|string|max:200',
        ]);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        $thumbnailPath = null;
        if (!empty($_FILES['thumbnail']['name'])) {
            $stored = FileUpload::store($_FILES['thumbnail'], UPLOAD_PATH, ['image/jpeg', 'image/png', 'image/webp']);
            if (!$stored['ok']) {
                Response::error($stored['error'], 422);
            }
            $thumbnailPath = $stored['path'];
        }

        $courseId = Course::createCourse([
            'category_id' => (int) $input['category_id'],
            'created_by_user_id' => (int) $user['id'],
            'instructor_id' => $input['instructor_id'] ?? null,
            'title' => $input['title'],
            'slug' => $input['slug'] ?? StrHelper::slugify((string) $input['title']),
            'short_description' => $input['short_description'] ?? null,
            'description' => $input['description'] ?? null,
            'thumbnail_path' => $thumbnailPath,
            'level' => $input['level'] ?? 'beginner',
            'price' => $input['price'] ?? 0,
            'duration_minutes' => $input['duration_minutes'] ?? 0,
            'is_published' => $input['is_published'] ?? 0,
            'status' => $input['status'] ?? 'draft',
            'approved_by_admin_id' => (int) $user['id'],
        ]);

        Response::success(['course_id' => $courseId], 'Course created', 201);
    }

    public static function updateCourse(): void
    {
        self::requireRole('admin');
        self::requireCsrf();
        $input = self::input();
        $errors = Validator::validate($input, [
            'course_id' => 'required|integer',
            'category_id' => 'required|integer',
            'title' => 'required|string|min:3|max:180',
        ]);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        $course = Course::find((int) $input['course_id']);
        if (!$course) {
            Response::error('Course not found', 404);
        }

        Course::updateCourse((int) $input['course_id'], [
            'category_id' => (int) $input['category_id'],
            'instructor_id' => $input['instructor_id'] ?? null,
            'title' => $input['title'],
            'slug' => $input['slug'] ?? StrHelper::slugify((string) $input['title']),
            'short_description' => $input['short_description'] ?? null,
            'description' => $input['description'] ?? null,
            'thumbnail_path' => $input['thumbnail_path'] ?? $course['thumbnail_path'],
            'level' => $input['level'] ?? $course['level'],
            'price' => $input['price'] ?? $course['price'],
            'duration_minutes' => $input['duration_minutes'] ?? $course['duration_minutes'],
            'is_published' => $input['is_published'] ?? $course['is_published'],
            'status' => $input['status'] ?? $course['status'],
            'approved_by_admin_id' => $input['approved_by_admin_id'] ?? $course['approved_by_admin_id'],
            'published_at' => $input['published_at'] ?? $course['published_at'],
        ]);

        Response::success(['course_id' => (int) $input['course_id']], 'Course updated');
    }

    public static function deleteCourse(): void
    {
        self::requireRole('admin');
        self::requireCsrf();
        $input = self::input();
        $errors = Validator::validate($input, ['course_id' => 'required|integer']);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        Course::deleteCourse((int) $input['course_id']);
        Response::success(['course_id' => (int) $input['course_id']], 'Course deleted');
    }

    public static function publishCourse(): void
    {
        self::requireRole('admin');
        self::requireCsrf();
        $user = self::currentUser();
        $input = self::input();
        $errors = Validator::validate($input, ['course_id' => 'required|integer']);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        Course::publish((int) $input['course_id'], true, (int) $user['id']);
        Response::success(['course_id' => (int) $input['course_id']], 'Course published');
    }

    public static function certificatesPending(): void
    {
        self::requireRole('admin');
        Response::success([
            'certificates' => Certificate::pendingIssuance(),
        ]);
    }
}
