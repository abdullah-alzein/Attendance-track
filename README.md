# AttendanceTrack

A Laravel 12 university administration application with one username login, five department workspaces and a read-only student portal. The local demo uses XAMPP MariaDB and the database `ATTENDANCE_DB`.

## Sign in

All seeded demo accounts use the password `CampusDemo2026`.

| Workspace | Manager | Clerk |
| --- | --- | --- |
| Users and permissions | users.manager | users.clerk |
| Courses and curricula | courses.manager | courses.clerk |
| Students and sections | students.manager | students.clerk |
| Lectures and attendance | lectures.manager | lectures.clerk |
| Exams and grades | exams.manager | exams.clerk |

Use `admin` for all five workspaces and `student.demo` for Lina Hassan’s student portal. Grade sheets show marks after an exam manager releases the results. Each manager and clerk lands on the register for their department.

## Run the configured copy

Start MySQL in XAMPP. From PowerShell:

```powershell
cd C:\Users\User\Desktop\Wp2
php artisan serve --host=127.0.0.1 --port=8085
```

Open [AttendanceTrack](http://127.0.0.1:8085). The compiled browser assets are in `public/build`.

## Set up another local copy

Install PHP 8.2 or newer with PDO MySQL, Composer, Node.js and MySQL or MariaDB. Create an empty database named `ATTENDANCE_DB` and grant the local application account access, including migration and trigger creation. Run the following in the project directory, filling in database credentials in the new `.env` before migrating.

Do not commit `.env`; it contains machine-specific keys and database credentials. Each clone should create it from `.env.example`. The `vendor` and `node_modules` directories are restored from their lock files by Composer and npm, so they are not included in the repository. The built frontend assets are included in `public/build`.

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
npm.cmd ci
npm.cmd run build
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

The seeded SQL export is in `database/ATTENDANCE_DB.sql`. It can also initialize an empty database. It includes the migration history, sample data and database triggers. The original demonstration database on this computer is `attendance_track`. Its sample attendance rows used temporary student and section IDs, so the integrated demo starts with a separate dataset.

## Walk through the connected workflow

1. Open a course to see its sections and lectures. Course managers can maintain departments and semesters.
2. Open a student to enroll them in a section. Duplicate enrollment, suspended students, inactive courses and full sections are checked before saving.
3. Open a lecture to mark each enrolled student. Each attendance entry has its own 24-hour editing period, measured from initial recording. The manager’s absence report divides recorded absences by recorded attendance entries and flags rates above 25%.
4. Open an exam to enter grades. Assigned instructors can also enter grades for their own sections from the lectures workspace. An exam manager can release a completed roster and print each student's grade sheet. Release locks the exam and its grades.
5. Sign in as the linked student to see sections, lectures, attendance and released grades.

## Code map

| Location | Responsibility |
| --- | --- |
| `routes/web.php` | Shared login, protected register pages, student portal and academic actions |
| `config/registers.php` | Resource fields, search filters, relationships used by forms and validation rules |
| `app/Http/Controllers/RegisterController.php` | Register search, forms, details, record changes and deletion checks |
| `app/Http/Controllers/AcademicController.php` | Enrollment, attendance, grades, release, student sheets and reports |
| `app/Http/Middleware` | Session identity, active account and department access |
| `app/Http/Requests` | Login and register input validation |
| `app/Models` | Eloquent models for the 15 university tables |
| `database/migrations` and `database/seeders` | Relational schema, database constraints and repeatable demo data |
| `resources/views/auth/login.blade.php` | Original Wp2 login design with username credentials |
| `resources/views/register` | Responsive forms, grids, rosters, reports and portal |
| `tests/Feature/UniversityWorkflowTest.php` | Department access, CRUD, search, login throttling, enrollment, attendance and release regression tests |

## Verification

Run `php artisan test` for the isolated SQLite tests and `npm.cmd run build` to rebuild production assets. The tests use a fresh database. To run them with MariaDB, point the test process at a **disposable** database.

The login and live searches across all five modules were also exercised using Chrome at 1366 pixels, Edge at 820 pixels and Firefox at 390 pixels. The SQL export was imported into a fresh MariaDB database and checked for demo accounts, grades and empty session data.
