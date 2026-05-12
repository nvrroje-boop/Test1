<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AnalyticsIntelligenceService;
use Illuminate\Contracts\View\View;

class SystemIntelligenceController extends Controller
{
    public function index(AnalyticsIntelligenceService $analytics): View
    {
        return view('admin.intelligence.index', [
            'trend' => $analytics->semesterAttendanceTrend(),
            'departments' => $analytics->departmentComparison(),
            'riskStudents' => $analytics->absenteeRiskStudents(),
            'eventEffectiveness' => $analytics->eventEffectiveness(),
        ]);
    }
}

