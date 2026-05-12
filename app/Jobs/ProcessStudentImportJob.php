<?php

namespace App\Jobs;

use App\Imports\StudentsImport;
use App\Models\ImportLog;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class ProcessStudentImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of seconds the job can run before timing out.
     * Allow up to 10 minutes for large imports.
     */
    public $timeout = 600;

    public function __construct(
        public string $filePath,
        public string $fileName,
        public int $userId
    ) {}

    public function handle(): void
    {
        // 1. Run Excel import
        $import = new StudentsImport();
        Excel::import($import, $this->filePath);

        // 2. Count rows using a raw collection parsing to avoid re-hashing
        $collection = Excel::toCollection(new class implements \Maatwebsite\Excel\Concerns\WithHeadingRow {}, $this->filePath)->first();
        $totalProcessed = $collection ? $collection->count() : 0;

        // 3. Create ImportLog
        ImportLog::create([
            'user_id' => $this->userId,
            'file_name' => $this->fileName,
            'total_rows' => $totalProcessed,
            'success_count' => $totalProcessed,
            'failed_count' => 0,
            'status' => 'completed',
        ]);

        // 4. Send emails to NEW students only
        $createdIds = $import->getCreatedUserIds();
        if (!empty($createdIds)) {
            $newUsers = User::whereIn('id', $createdIds)->get();
            $emailService = new \App\Services\BulkEmailService();
            $emailService->sendCredentialsBulk($newUsers);
        }

        // 5. Delete file
        Storage::delete($this->filePath);
    }
}
