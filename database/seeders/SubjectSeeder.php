<?php

namespace Database\Seeders;

use App\Models\Subject;
use Illuminate\Database\Seeder;

class SubjectSeeder extends Seeder
{
    public function run(): void
    {
        $subjects = [
            'Pra Calistung' => 90,
            'Bahasa Inggris' => 90,
            'Semapel' => 90,
            'Calistung' => 90,
            'Mengaji' => 60,
        ];

        foreach ($subjects as $name => $durationMinutes) {
            Subject::updateOrCreate(
                ['name' => $name],
                ['duration_minutes' => $durationMinutes],
            );
        }
    }
}