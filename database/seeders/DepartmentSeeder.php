<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        foreach ([
            'College of Computer Studies',
            'College of Teacher Education',
            'College of Agriculture & Forestry',
        ] as $departmentName) {
            Department::query()->firstOrCreate([
                'department_name' => $departmentName,
            ]);
        }
    }
}
