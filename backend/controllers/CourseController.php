<?php
declare(strict_types=1);

final class CourseController extends Controller
{
    public static function catalog(): void
    {
        $input = self::input();
        $search = isset($input['search']) ? trim((string) $input['search']) : null;
        $categoryId = isset($input['category_id']) && $input['category_id'] !== '' ? (int) $input['category_id'] : null;

        Response::success([
            'categories' => Category::allActive(),
            'courses' => Course::catalog($search, $categoryId),
        ]);
    }

    public static function show(): void
    {
        $input = self::input();
        $errors = Validator::validate($input, ['course_id' => 'required|integer']);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        $course = Course::findDetailed((int) $input['course_id']);
        if (!$course) {
            Response::error('Course not found', 404);
        }

        Response::success([
            'course' => $course,
            'lessons' => Lesson::listByCourse((int) $input['course_id']),
            'quiz_count' => count(Quiz::listByCourse((int) $input['course_id'])),
            'assignment_count' => count(Assignment::listByCourse((int) $input['course_id'])),
            'enrollment_count' => Enrollment::countByCourse((int) $input['course_id']),
        ]);
    }
}
