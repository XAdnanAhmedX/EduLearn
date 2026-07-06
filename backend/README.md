# EduLearn Backend

PHP + MySQL backend for the EduLearn LMS frontend.

## Structure

- `config/` - app and database configuration
- `helpers/` - response, validation, security, upload, PDF utilities
- `middleware/` - auth and role guards
- `models/` - database access layer
- `controllers/` - feature controllers
- `api/index.php` - JSON front controller
- `uploads/` - stored media and generated certificates

## Entry Point

Use `backend/api/index.php?route=...` for all JSON API calls.

## Core Routes

- `GET auth/csrf`
- `POST auth/register`
- `POST auth/login`
- `POST auth/logout`
- `GET auth/me`
- `GET dashboard/admin`
- `GET dashboard/teacher`
- `GET dashboard/student`
- `GET courses/catalog`
- `GET courses/show`
- `POST student/enroll`
- `POST student/progress`
- `POST student/quiz/start`
- `POST student/quiz/submit`
- `POST student/assignment/submit`
- `POST teacher/upload-content`
- `POST teacher/quizzes/create`
- `POST teacher/assignments/create`
- `POST teacher/grade-submission`
- `POST admin/teachers/approve`
- `POST admin/teachers/reject`
- `POST admin/categories/create`
- `POST admin/categories/update`
- `POST admin/categories/delete`
- `POST admin/courses/create`
- `POST admin/courses/update`
- `POST admin/courses/delete`
- `POST admin/courses/publish`
- `POST admin/certificates/issue`
- `GET certificates/my`
- `GET certificates/verify`

## Security

- Sessions are enabled in `bootstrap.php`
- Passwords use `password_hash()` and `password_verify()`
- State-changing requests require CSRF tokens through `X-CSRF-Token`
- SQL uses prepared statements only
- Uploads are restricted to whitelisted MIME types
