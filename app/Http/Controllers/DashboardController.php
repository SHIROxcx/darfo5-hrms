<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardService $dashboard)
    {
        $user = $request->user()->load('roles');

        if ($user->hasRole('superadmin')) {
            return Inertia::render('Dashboards/SuperAdminDashboard', [
                'user' => $user,
            ]);
        }

        if ($user->hasRole('admin')) {
            // Closures, so a live update can reload just the part that changed.
            return Inertia::render('Dashboards/AdminDashboard', [
                'user' => $user,
                'waiting' => fn () => $dashboard->waiting(),
                'onLeaveToday' => fn () => $dashboard->onLeaveToday(),
                'workforce' => fn () => $dashboard->workforce(),
                'posts' => fn () => $dashboard->posts($user),
            ]);
        }

        // An applicant's first page is the job board.
        if ($user->hasRole('applicant')) {
            return redirect()->route('applicant.jobs.index');
        }

        return Inertia::render('Dashboards/EmployeeDashboard', [
            'user' => $user,
            ...$dashboard->employee($user),
        ]);
    }
}
