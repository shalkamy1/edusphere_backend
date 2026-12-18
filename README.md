# EduSphere API

REST API and real-time backend for EduSphere, a university management system that covers academic life from course registration to the final transcript, with an AI academic advisor built on Google Gemini.

EduSphere was built as a graduation project for the Faculty of Management, Economics and Business Technology at the Egyptian Russian University (ERU). This repository is the Laravel backend. The admin panel lives in a separate repository (see [Related repository](#related-repository)), and the user portal was built by another developer.

---

## Table of contents

- [Overview](#overview)
- [User roles](#user-roles)
- [Key features](#key-features)
- [AI Academic Advisor](#ai-academic-advisor)
- [Architecture](#architecture)
- [Tech stack](#tech-stack)
- [Project structure](#project-structure)
- [Getting started](#getting-started)
- [API overview](#api-overview)
- [Testing](#testing)
- [Known limitations](#known-limitations)
- [Related repository](#related-repository)
- [Author](#author)

---

## Overview

Many faculties still run registration, grading, attendance and student requests through spreadsheets, paper forms and manual checks. That approach is slow, and it is easy to get wrong: a student registers for a course without its prerequisite, two sections overlap in the timetable, or a GPA is calculated by hand.

EduSphere puts these workflows behind one API:

- Registration rules (prerequisites, capacity, schedule conflicts, credit limits) are checked on the server at the moment a student registers.
- Grades are entered per weighted component, converted to letter grades, and rolled up into semester GPA, CGPA and a transcript automatically.
- Attendance is taken by scanning a short-lived QR token instead of a paper sheet.
- Notifications are stored in the database and pushed to the user over WebSockets.
- An AI advisor reads the student's real record and recommends courses for the next semester.

## User roles

Roles are managed with `spatie/laravel-permission`. The system roles are `admin`, `student`, `faculty_member` and `student_affair` (see `config/roles.php`).

| Role | What the API supports for them |
| --- | --- |
| **Student** | Browse courses they are eligible for and register for a section. View their timetable and today's classes. Scan attendance QR codes and view their attendance history. Submit service requests with an optional attachment. View warnings, grades, GPA/CGPA, transcript, curriculum progress and honor status. Get AI course recommendations. |
| **Faculty member** | See the sections they teach and the students enrolled in them. Open QR attendance sessions and rotate their tokens. Define weighted grade components, enter scores one by one or in bulk, and finalize grades per student or per section. |
| **Student Affairs** | Process student requests: review them and move them between `pending`, `in_progress`, `approved` and `rejected`, with a comment. Maintain student records. |
| **Admin** | Manage users, students, faculty, courses, sections, semesters and programs. Manage roles and permissions, and assign roles to users. Upload profile pictures for users. Send academic, attendance or at-risk warnings to a student. View the enrollment and academic-performance reports. |

The `/api/v1/student/*` routes require the `student` role, and the `/api/v1/admin/*` routes require the `admin` role. Shared resource routes require a valid Sanctum token. Some controllers also filter results by role; for example, a faculty member listing sections only sees the sections they teach.

## Key features

**Course registration with live prerequisite enforcement**
`StudentCourseRegistrationService` runs every check inside one database transaction before it creates an enrollment:

- the semester is active and its registration window is open
- the student is not already enrolled in, and has not already passed, the course
- every prerequisite course has been completed
- the section still has free seats
- the section's day and time do not overlap with another section the student is enrolled in
- the semester credit limit is respected (12 credit hours for students with a CGPA under 2.0, otherwise 18)

Each failed check throws its own exception with a clear message. A student who failed a course can register for it again, and the old attempt is cleared. The available-courses endpoints run the same checks in advance, so the client can show which sections are open and which prerequisites are missing.

**Grading, GPA, CGPA and transcript**
- Faculty define weighted grade components per section, such as midterm, lab and final, and an endpoint checks that the weights add up.
- `GradingService` turns a total score into a letter grade and grade points (A+ at 93 to 100 down to F under 50) and marks the enrollment `completed` or `failed`.
- `GpaService` calculates semester GPA, CGPA, the transcript grouped by semester, and the graduation percentage. The transcript is returned as JSON for the client to render.
- When grades are finalized, the student's academic level (1 to 4) and completed credit hours are updated.
- `HonorService` tracks whether a student is eligible for honors.

**QR-code attendance**
A faculty member opens an attendance session for a section, and the API returns a unique token (a UUID) with an expiry time (two hours by default, configurable up to eight). The client shows the token as a QR code. The token can be rotated at any time. When a student scans it, the API checks that the token is valid and not expired, that the student is enrolled in the section, and that they have not already checked in.

**Real-time notifications over WebSockets**
Notifications are saved to a `notifications` table and broadcast as a `NewNotification` event on the private channel `notifications.{userId}` through Laravel Reverb, which speaks the Pusher protocol. A channel authorization rule makes sure users can only subscribe to their own channel. Notifications are sent today when an admin enrolls a student in a section and when an admin sends a warning. REST endpoints cover listing notifications, the unread count, marking one or all as read, and deleting.

**Digital student requests**
Students submit service requests with a type, details and an optional attachment (JPEG, PNG or PDF, up to 5 MB, stored with Spatie Media Library). Student Affairs staff process them through the student-requests resource.

**Role and permission management**
Admins can create roles and permissions, sync permissions to a role, and assign or revoke roles for a user. The built-in system roles are protected from changes.

**Reports**
Student counts per program, plus academic performance per program (passed and failed enrollments, and honor-eligible students).

**API documentation**
The API docs are generated with [Scribe](https://scribe.knuckles.wtf/) and served at `/docs`.

## AI Academic Advisor

`POST /api/v1/advisor/recommend/{student}` returns personalised course recommendations for the next semester.

**How it works**

1. `AcademicAdvisorController` creates an `AcademicAdvisorAgent` for the student ID. The request can include an optional `message` (up to 1000 characters); if it is left out, a default "analyse my record and recommend courses" prompt is used.
2. The agent is built on the `laravel/ai` SDK and set to the `gemini` provider with the `gemini-2.0-flash` model and a 120-second timeout.
3. Its system instructions describe ERU's rules: the four Business Technology concentrations (BA, MIS, MI, DBF), the grading scale, academic standing bands, credit-hour load rules, prerequisite rules, graduation requirements and honors criteria.
4. Gemini uses native tool calling to fetch the student's real data before it answers. The agent is told not to answer from guesses.
5. The final text is returned as `data.recommendation`. It covers recommended courses with reasons, course-load advice, priority courses, academic warnings and tips for improving GPA.

**Tools registered on the agent** (`app/Agents/Tools`)

| Tool | Input | Returns |
| --- | --- | --- |
| `GetStudentAdvisingDashboardTool` | `student_id` | In one call: the student's profile (program, level, completed credits, honor eligibility, CGPA), full transcript, and the sections they can register for in the active semester, using the same eligibility checks as registration. |
| `GetCoursePrerequisitesTool` | `course_code` | A course's details, its prerequisites, and the courses it unlocks. |

The folder also holds `GetStudentInfoTool`, `GetStudentTranscriptTool` and `GetAvailableCoursesTool`. These are earlier, finer-grained tools. They are not registered on the agent; the dashboard tool replaced them.

## Architecture

```mermaid
flowchart LR
    Client["Web / mobile client"]

    subgraph Backend["EduSphere backend (Laravel 12)"]
        API["REST API /api/v1<br/>Sanctum + Spatie roles"]
        Services["Services<br/>Registration, Grading, GPA,<br/>Honor, Notification"]
        Agent["AcademicAdvisorAgent<br/>(laravel/ai)"]
        Reverb["Laravel Reverb<br/>WebSocket server"]
    end

    DB[("MySQL")]
    Gemini["Google Gemini<br/>gemini-2.0-flash"]

    Client -- "HTTPS + Bearer token" --> API
    API --> Services
    Services --> DB
    API --> Agent
    Agent -- "prompt + tool calls" --> Gemini
    Agent -- "tool handlers" --> Services
    Services -- "NewNotification event" --> Reverb
    Reverb -- "private-notifications.{userId}" --> Client
```

## Tech stack

| Area | Technology |
| --- | --- |
| Language / framework | PHP 8.2+, Laravel 12 |
| Authentication | Laravel Sanctum (personal access tokens) |
| Authorization | spatie/laravel-permission (roles and permissions) |
| Database | MySQL (one migration uses MySQL-only `ALTER TABLE ... MODIFY`) |
| Real-time | Laravel Reverb (Pusher protocol), Laravel broadcasting |
| AI | laravel/ai agents with tool calling, Google Gemini provider |
| File storage | spatie/laravel-medialibrary |
| API docs | Scribe |
| Testing | PHPUnit 11 |
| Tooling | Laravel Pint, Laravel Sail runtime images |

## Project structure

```
app/
  Agents/                  AcademicAdvisorAgent and its tools
  Events/                  NewNotification (broadcast event)
  Exceptions/Registration/ Registration rule exceptions
  Http/Controllers/        API controllers (Admin/, Auth/, Student/ sub-namespaces)
  Http/Requests/           Form request validation
  Models/                  Eloquent models (Student, Course, TeacherCourse, Grade, ...)
  Policies/                Course, Student and StudentCourse policies
  Services/                Registration, Grading, GPA, Honor, Notification, Course
config/
  ai.php                   AI provider configuration
  roles.php                System roles and default role
database/migrations/       Schema: users, semesters, programs, courses, sections,
                           enrollments, grades, attendance, notifications, ...
routes/
  api.php                  All REST endpoints
  channels.php             Private broadcast channel authorization
docker/                    Laravel Sail PHP runtime images (8.0 to 8.5)
tests/                     Feature and unit tests
```

## Getting started

### Prerequisites

- PHP 8.2 or newer, with the usual Laravel extensions (`pdo_mysql`, `mbstring`, `openssl`, `gd` for media conversions)
- Composer 2
- MySQL 8 (or a MySQL-compatible server such as MariaDB)
- A Google Gemini API key for the AI advisor

### Install

```bash
git clone https://github.com/shalkamy1/edusphere_backend.git
cd edusphere_backend
composer install
```

### Environment variables

The repository does not include an `.env.example` yet. Create a `.env` file in the project root with at least the variables below. The names come from the files in `config/`.

| Variable | Purpose |
| --- | --- |
| `APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_URL` | Basic application settings |
| `APP_KEY` | Encryption key; generate it with `php artisan key:generate` |
| `FRONTEND_URL` | Origin of the web client, used for CORS and Sanctum stateful domains |
| `SANCTUM_STATEFUL_DOMAINS` | Optional comma-separated list of first-party domains |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Database connection (`DB_CONNECTION=mysql`) |
| `QUEUE_CONNECTION`, `CACHE_STORE`, `SESSION_DRIVER` | Queue, cache and session drivers (`database` by default) |
| `FILESYSTEM_DISK`, `MEDIA_DISK` | Storage disks for uploads and media library files |
| `BROADCAST_CONNECTION` | Set to `reverb` to turn on real-time notifications |
| `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET` | Reverb application credentials, shared with the client |
| `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME` | Where the API reaches the Reverb server |
| `GEMINI_API_KEY` | Google Gemini API key used by the Academic Advisor |
| `MAIL_*` | Mailer settings for password-reset emails |

`config/ai.php` also reads keys for other providers (for example `OPENROUTER_API_KEY` and `GROQ_API_KEY`). The advisor agent is pinned to Gemini, so those keys are optional.

### Database

```bash
php artisan key:generate
php artisan migrate
php artisan storage:link
```

Seeders are kept out of version control (see `.gitignore`), so a fresh database starts empty. At minimum, create the system roles:

```bash
php artisan permission:create-role admin
php artisan permission:create-role student
php artisan permission:create-role faculty_member
php artisan permission:create-role student_affair
```

Then create users and assign roles through the admin endpoints or `php artisan tinker`.

### Run

Start the API, the WebSocket server, and a queue worker in separate terminals:

```bash
php artisan serve              # REST API on http://127.0.0.1:8000
php artisan reverb:start       # WebSocket server (Pusher protocol)
php artisan queue:listen       # background jobs, such as media conversions
```

The API docs are then available at `http://127.0.0.1:8000/docs`.

`composer run dev` starts the API server, a queue listener and the log viewer together. It also runs `npm run dev`, which needs a `package.json`, and this repository does not have one, so starting the processes above one by one is the simpler option.

### WebSocket client setup

Clients connect to Reverb with Laravel Echo or any Pusher-protocol client:

- Auth endpoint: `POST /broadcasting/auth`, sent with the Sanctum Bearer token
- Channel: `private-notifications.{userId}`
- Event: `NewNotification`. The payload contains `id`, `type`, `title`, `body`, `data`, `read_at` and `created_at`.

### Docker

The `docker/` folder holds the Laravel Sail PHP runtime images, and the `sail` script is included. The repository does not ship a `compose.yaml` yet, so Docker is not set up to run out of the box. To use Sail, run `php artisan sail:install` (choose MySQL) to generate the compose file, then run `./vendor/bin/sail up`.

## API overview

All endpoints return JSON. Protected endpoints expect `Authorization: Bearer <token>`. Every path below is relative to `/api`.

| Area | Endpoints |
| --- | --- |
| Auth | `POST /register`, `POST /login`, `POST /logout`, `POST /forgot-password`, `POST /reset-password` |
| Current user | `GET /v1/user`, `GET`/`PATCH /v1/profile`, `POST /v1/profile/change-password` |
| Core resources (CRUD) | `/v1/users`, `/v1/students`, `/v1/faculty-members`, `/v1/student-affairs`, `/v1/courses`, `/v1/course-materials`, `/v1/teacher-courses` (sections), `/v1/student-courses` (enrollments), `/v1/student-requests`, `/v1/student-phones`, `/v1/semesters`, `/v1/programs` |
| Registration (student) | `GET /v1/student/registration/courses`, `POST /v1/student/registration/register`, `GET /v1/students/{student}/available-courses` |
| Timetable (student) | `GET /v1/student/schedule`, `GET /v1/student/schedule/today` |
| Attendance | `GET`/`POST /v1/teacher-courses/{id}/attendance-sessions`, `GET /v1/attendance-sessions/{id}`, `POST /v1/attendance-sessions/{id}/refresh`, `POST /v1/attendance/scan`, `GET /v1/student/attendance` |
| Grade components | `GET`/`POST /v1/teacher-courses/{id}/grade-components`, `GET /v1/teacher-courses/{id}/grade-components/validate`, `PUT`/`DELETE /v1/grade-components/{id}` |
| Grading | `POST /v1/grades`, `POST /v1/grades/bulk`, `GET /v1/student-courses/{id}/grades`, `POST /v1/student-courses/{id}/finalize`, `POST /v1/teacher-courses/{id}/finalize-grades` |
| Academic record | `GET /v1/students/{id}/gpa/{semester}`, `/cgpa`, `/transcript`, `/curriculum`, `/graduation-percentage`, `/honor-status` (all under `/v1/students/{id}`), `GET /v1/gpa-overview` |
| AI advisor | `POST /v1/advisor/recommend/{student}` |
| Student services | `GET`/`POST /v1/student/requests`, `GET /v1/student/warnings` |
| Notifications | `GET /v1/notifications`, `GET /v1/notifications/unread-count`, `POST /v1/notifications/read-all`, `POST /v1/notifications/{id}/read`, `DELETE /v1/notifications/{id}` |
| Reports | `GET /v1/reports/enrollment-trends`, `GET /v1/reports/academic-performance` |
| Admin | `/v1/admin/roles`, `/v1/admin/permissions`, `GET`/`POST /v1/admin/roles/{role}/permissions`, `GET`/`POST /v1/admin/users/{user}/roles`, `DELETE /v1/admin/users/{user}/roles/{role}`, `POST /v1/admin/users/{user}/profile-picture`, `POST /v1/admin/students/{student}/send-warning` |
| Media | `GET /v1/media/{path}` |

The full reference, with request and response examples, is at `/docs`.

## Testing

```bash
php artisan test
```

The test suite uses an in-memory SQLite database (see `phpunit.xml`). It currently covers authentication (login, logout, registration, password reset, email verification) and the API's JSON error responses for unauthenticated and unauthorized requests. The registration, grading and advisor logic does not have automated tests yet.

## Known limitations

- There is no `.env.example`, seeders or `compose.yaml` in the repository yet, so setting up a fresh environment needs the manual steps above.
- Policy classes exist for courses, students and enrollments, but controllers do not call them yet. Most shared resource routes only require a valid token.
- Public `/register` creates a user without a role or student profile. In practice, accounts are provisioned by an admin.
- The "change" percentage in the enrollment-trends report is a placeholder value, not computed from historical data.
- The advisor's system prompt lists a grading scale and credit-load bands that differ slightly from the values used in `GradingService` and in the registration credit limit.

## Related repository

- Admin panel (React + TypeScript): [shalkamy1/app](https://github.com/shalkamy1/app)

## Author

**Ahmed Shalkamy**

- GitHub: [shalkamy1](https://github.com/shalkamy1)
- LinkedIn: [ahmed-shalkamy-a58885274](https://linkedin.com/in/ahmed-shalkamy-a58885274)
