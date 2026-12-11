<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\DemoLead;
use App\Models\HomeworkAssignment;
use App\Models\Institute;
use App\Models\PracticeLog;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class InstituteDemoSeeder extends Seeder
{
    public function run(): void
    {
        $institute = Institute::updateOrCreate(
            ['slug' => 'learmy-demo-academy'],
            [
                'name' => 'Learmy Demo Academy',
                'email' => 'demo@learmy.test',
                'phone' => '+91 90000 00000',
                'tagline' => 'Music classes for kids & adults',
                'primary_color' => '#d97706',
                'plan' => 'starter',
            ],
        );

        User::updateOrCreate(
            ['email' => 'demo@learmy.test'],
            [
                'name' => 'Demo Admin',
                'password' => Hash::make('password123'),
                'institute_id' => $institute->id,
                'role' => 'institute_admin',
            ],
        );

        $pianoBatch = Batch::updateOrCreate(
            ['institute_id' => $institute->id, 'name' => 'Weekday Piano Beginners'],
            ['teacher_name' => 'Demo Teacher', 'schedule_note' => 'Mon–Fri 5pm', 'capacity' => 12],
        );
        $guitarBatch = Batch::updateOrCreate(
            ['institute_id' => $institute->id, 'name' => 'Weekend Guitar'],
            ['teacher_name' => 'Demo Teacher', 'schedule_note' => 'Sat–Sun 11am', 'capacity' => 10],
        );

        $student = Student::updateOrCreate(
            ['institute_id' => $institute->id, 'email' => 'aarav@example.com'],
            [
                'name' => 'Aarav Sharma',
                'phone' => '+91 90000 00001',
                'parent_name' => 'Priya Sharma',
                'parent_phone' => '+91 90000 00002',
                'batch_id' => $pianoBatch->id,
                'instrument' => 'Piano',
                'level' => 'beginner',
                'status' => 'active',
                'enrolled_on' => Carbon::today()->subDays(20)->toDateString(),
                'practice_token' => 'demo-student-token',
            ],
        );

        // Demo student + parent logins linked to Aarav's record.
        $studentUser = User::updateOrCreate(
            ['email' => 'student@learmy.test'],
            [
                'name' => 'Aarav Sharma',
                'password' => Hash::make('password123'),
                'institute_id' => $institute->id,
                'role' => 'student',
            ],
        );
        $student->update(['user_id' => $studentUser->id]);

        $parentUser = User::updateOrCreate(
            ['email' => 'parent@learmy.test'],
            [
                'name' => 'Priya Sharma',
                'password' => Hash::make('password123'),
                'institute_id' => $institute->id,
                'role' => 'parent',
            ],
        );
        $student->parents()->syncWithoutDetaching([$parentUser->id]);

        Student::updateOrCreate(
            ['institute_id' => $institute->id, 'email' => 'meera@example.com'],
            [
                'name' => 'Meera Iyer',
                'parent_name' => 'Kiran Iyer',
                'parent_phone' => '+91 90000 00003',
                'batch_id' => $guitarBatch->id,
                'instrument' => 'Guitar',
                'level' => 'beginner',
                'status' => 'active',
                'enrolled_on' => Carbon::today()->subDays(10)->toDateString(),
            ],
        );

        // Demo practice history for Aarav's parent report.
        if (! PracticeLog::where('visitor_token', 'demo-student-token')->exists()) {
            foreach ([0, 1] as $daysAgo) {
                PracticeLog::create([
                    'visitor_token' => 'demo-student-token',
                    'activity_type' => 'lesson',
                    'accuracy' => 88,
                    'rhythm_score' => 76,
                    'duration_seconds' => 600,
                    'practiced_on' => Carbon::today()->subDays($daysAgo)->toDateString(),
                ]);
            }
        }

        DemoLead::updateOrCreate(
            ['institute_id' => $institute->id, 'email' => 'rohan@example.com'],
            [
                'name' => 'Rohan Patel',
                'phone' => '+91 90000 00004',
                'instrument' => 'Guitar',
                'lesson' => 'Pop Chord Loop (C–G–Am–F)',
                'preferred_time' => 'Weekend',
                'source' => 'studio-demo-form',
                'status' => 'demo_booked',
            ],
        );
        DemoLead::updateOrCreate(
            ['institute_id' => $institute->id, 'email' => 'sana@example.com'],
            [
                'name' => 'Sana Khan',
                'instrument' => 'Piano',
                'lesson' => 'Sargam Practice · Sa Re Ga Ma Pa Dha Ni Sa',
                'preferred_time' => 'Weekday evening',
                'source' => 'studio-demo-form',
                'status' => 'new',
            ],
        );

        HomeworkAssignment::updateOrCreate(
            ['institute_id' => $institute->id, 'student_id' => $student->id, 'title' => 'Ode to Joy — first 8 notes'],
            [
                'instructions' => 'Slow practice, metronome 80 BPM.',
                'due_date' => Carbon::today()->addDays(3)->toDateString(),
                'status' => 'assigned',
            ],
        );
    }
}
