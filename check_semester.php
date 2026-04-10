<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$s = App\Models\Semester::where('is_active', true)->first();
echo "Semester: {$s->name}\n";
echo "Reg Start: {$s->registration_start_date}\n";
echo "Reg End: {$s->registration_end_date}\n";
echo "Is Open: " . ($s->isRegistrationOpen() ? 'YES' : 'NO') . "\n";

// Check teacher_courses count for this semester
$count = App\Models\TeacherCourse::where('semester_id', $s->id)->count();
echo "Teacher courses for semester {$s->id}: {$count}\n";

// Check probation student
$user = App\Models\User::where('email', 'probation@student.edusphere.com')->first();
if ($user && $user->student) {
    echo "Probation student ID: {$user->student->id}, program_id: {$user->student->program_id}\n";
}
