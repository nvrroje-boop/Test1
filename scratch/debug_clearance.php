<?php
use App\Models\ClearancePeriod;
use App\Models\Semester;
use App\Services\AcademicTimelineService;
use Carbon\Carbon;

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->handle(Illuminate\Http\Request::capture());

$service = app(AcademicTimelineService::class);
$active = $service->getActiveSemester();

echo "Active Semester: " . ($active ? $active->name : 'NONE') . " (ID: " . ($active ? $active->id : 'N/A') . ")\n";
echo "Today: " . now()->toDateString() . " (" . now()->toIso8601String() . ")\n";

if ($active) {
    $isClearance = $service->isClearanceMode($active);
    echo "Clearance Mode: " . ($isClearance ? 'ACTIVE' : 'INACTIVE') . "\n";
    
    $cp = ClearancePeriod::where('semester_id', $active->id)->first();
    if ($cp) {
        echo "CP ID: " . $cp->id . "\n";
        echo "CP Start: " . $cp->start_date->toDateString() . " (" . $cp->start_date->toIso8601String() . ")\n";
        echo "CP End: " . $cp->end_date->toDateString() . "\n";
        
        $match = ClearancePeriod::query()
            ->where('semester_id', $active->id)
            ->whereDate('start_date', '<=', now()->toDateString())
            ->whereDate('end_date', '>=', now()->toDateString())
            ->exists();
        echo "Query Match: " . ($match ? 'YES' : 'NO') . "\n";
    } else {
        echo "No CP found for active semester.\n";
    }
}
