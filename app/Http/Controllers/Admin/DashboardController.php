<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organizer;
use App\Models\Report;
use App\Models\Reseller;
use App\Models\User;
use App\Services\SystemCheck;
use App\Services\Updater;

class DashboardController extends Controller
{
    public function __invoke()
    {
        return view('admin.dashboard', [
            'resellerCount' => Reseller::count(),
            'organizerCount' => Organizer::count(),
            'userCount' => User::count(),
            'openReports' => Report::where('status', 'open')->count(),
            'update' => app(Updater::class)->cachedLatest(),
            'problems' => app(SystemCheck::class)->problems(),
            'latestOrganizers' => Organizer::with('reseller')->latest()->limit(8)->get(),
        ]);
    }
}
