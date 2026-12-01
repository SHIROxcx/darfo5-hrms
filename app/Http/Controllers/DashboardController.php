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
                'announcements' => fn () => AnnouncementController::latest(30),
            ]);
        }

        return Inertia::render('Dashboards/EmployeeDashboard', [
            'user' => $user,
            'announcements' => AnnouncementController::latest(30),
            ...$dashboard->employee($user),
        ]);
    }
}
