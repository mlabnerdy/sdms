<?php
declare(strict_types=1);

/**
 * routes/web.php - the single map of "URL -> code that handles it".
 *
 * Every page the system has is listed here, together with WHO may open it.
 * (Before this file existed, most staff/teacher pages only hid the menu
 * link; a Teacher could still type the address. Now the server enforces it.)
 *
 *   'roles'  => [...]   only these roles; omit to allow any logged-in user
 *   'public' => true    no login needed
 *   'legacy' => true    page script not refactored yet (forms get CSRF tokens
 *                       injected automatically)
 */

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\FileController;
use App\Controllers\SessionController;
use App\Controllers\ThemeController;
use App\Core\Role;
use App\Core\Router;

$router = new Router();

$admin       = [Role::ADMINISTRATOR];
$adminStaff  = [Role::ADMINISTRATOR, Role::STAFF];

// ---------------------------------------------------------------- Auth / session
$router->add('login.php',          [AuthController::class, 'login'],      ['public' => true]);
$router->add('logout.php',         [AuthController::class, 'logout'],     ['public' => true]);
$router->add('session_status.php', [SessionController::class, 'status'],  ['public' => true]);
$router->add('session_close.php',  [SessionController::class, 'close'],   ['public' => true]);

// ---------------------------------------------------------------- Dashboard
$router->add('index.php', [DashboardController::class, 'index']);

// ---------------------------------------------------------------- People
// Students: everyone may view/edit; only Administrator + Staff may delete.
$router->add('students.php',       'Students/index.php',  ['legacy' => true]);
$router->add('student_form.php',   'Students/form.php',   ['legacy' => true]);
$router->add('student_view.php',   'Students/view.php',   ['legacy' => true]);
$router->add('delete_student.php', 'Students/delete.php', ['legacy' => true, 'roles' => $adminStaff, 'limit' => true]);

// Teachers: Administrator + Staff (matches the menu).
$router->add('teachers.php',       'Teachers/index.php',  ['legacy' => true, 'roles' => $adminStaff]);
$router->add('teacher_form.php',   'Teachers/form.php',   ['legacy' => true, 'roles' => $adminStaff]);
$router->add('teacher_view.php',   'Teachers/view.php',   ['legacy' => true, 'roles' => $adminStaff]);
$router->add('delete_teacher.php', 'Teachers/delete.php', ['legacy' => true, 'roles' => $adminStaff, 'limit' => true]);

// Staff: Administrator only (matches the menu).
$router->add('staff.php',          'Staff/index.php',     ['legacy' => true, 'roles' => $admin]);
$router->add('staff_form.php',     'Staff/form.php',      ['legacy' => true, 'roles' => $admin]);
$router->add('staff_view.php',     'Staff/view.php',      ['legacy' => true, 'roles' => $admin]);
$router->add('delete_staff.php',   'Staff/delete.php',    ['legacy' => true, 'roles' => $admin, 'limit' => true]);

// Documents attached to students/teachers/staff
$router->add('delete_document.php', 'Documents/delete.php', ['legacy' => true, 'roles' => $adminStaff]);

// ---------------------------------------------------------------- Boards (all roles read; edit rules live inside)
$router->add('information.php',        'Information/index.php',  ['legacy' => true]);
$router->add('information_form.php',   'Information/form.php',   ['legacy' => true]);
$router->add('information_view.php',   'Information/view.php',   ['legacy' => true]);
$router->add('delete_information.php', 'Information/delete.php', ['legacy' => true, 'limit' => true]);

$router->add('transparency.php',        'Transparency/index.php',  ['legacy' => true]);
$router->add('transparency_form.php',   'Transparency/form.php',   ['legacy' => true]);
$router->add('transparency_view.php',   'Transparency/view.php',   ['legacy' => true]);
$router->add('delete_transparency.php', 'Transparency/delete.php', ['legacy' => true, 'limit' => true]);

$router->add('bulletin_board.php',  'Bulletin/index.php',  ['legacy' => true]);
$router->add('bulletin_view.php',   'Bulletin/view.php',   ['legacy' => true]);
$router->add('bulletin_manage.php', 'Bulletin/manage.php', ['legacy' => true, 'roles' => $admin]);
$router->add('bulletin_form.php',   'Bulletin/form.php',   ['legacy' => true, 'roles' => $admin]);
$router->add('bulletin_delete.php', 'Bulletin/delete.php', ['legacy' => true, 'roles' => $admin]);
$router->add('calendar.php',        'Calendar/index.php',  ['legacy' => true]);

// ---------------------------------------------------------------- Administration
$router->add('school_years.php', 'SchoolYears/index.php', ['legacy' => true, 'roles' => $admin]);
$router->add('theme_editor.php', [ThemeController::class, 'editor'], ['roles' => $admin]);
$router->add('account.php',      'Account/index.php',     ['legacy' => true]);
$router->add('account_edit.php', 'Account/edit.php',      ['legacy' => true, 'limit' => true]);

// ---------------------------------------------------------------- Reports (extra checks inside each script)
$router->add('export_excel.php', 'Reports/export_excel.php', ['legacy' => false, 'limit' => true]);
$router->add('backup_sql.php',   'Reports/backup_sql.php',   ['legacy' => false, 'roles' => $admin, 'limit' => true]);

// ---------------------------------------------------------------- Uploaded files (login required)
$router->pattern(
    '~^uploads/(student|teacher|staff|documents|information|transparency|bulletins)/([A-Za-z0-9._\-]+)$~',
    [FileController::class, 'show']
);

return $router;
