<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Role;
use App\Core\View;
use App\Repositories\DashboardRepository;

/**
 * DashboardController - home page (index.php).
 *
 * What each role may see (same rules as the original dashboard):
 *   Students ........ everyone
 *   Teachers ........ Administrator, Staff
 *   Staff/Documents . Administrator
 *   Boards .......... everyone
 */
final class DashboardController
{
    public function index(): void
    {
        $repo = new DashboardRepository();

        $canSeeTeachers = Auth::is(Role::ADMINISTRATOR, Role::STAFF);
        $canSeeStaff    = Auth::is(Role::ADMINISTRATOR);
        $canSeeBoards   = Auth::is(...Role::ALL);

        $totals = $repo->totals();

        View::render('dashboard/index', [
            'pageTitle'       => 'Dashboard',
            'pageStylesheets' => ['assets/dashboard.css'],
            'totals'          => $totals,
            'canSeeTeachers'  => $canSeeTeachers,
            'canSeeStaff'     => $canSeeStaff,
            'canSeeBoards'    => $canSeeBoards,
            'recentStudents'  => $repo->recentPeople('students'),
            'recentTeachers'  => $canSeeTeachers ? $repo->recentPeople('teachers') : [],
            'recentStaff'     => $canSeeStaff ? $repo->recentPeople('staff') : [],
            'information'     => $canSeeBoards ? $repo->boardCounts('information') : [],
            'transparency'    => $canSeeBoards ? $repo->boardCounts('transparency') : [],
            'recentInformation'  => $canSeeBoards ? $repo->recentPosts('information') : [],
            'recentTransparency' => $canSeeBoards ? $repo->recentPosts('transparency') : [],
        ]);
    }
}
