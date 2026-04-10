<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = App\Models\User::where('email','probation@student.edusphere.com')->first();
$request = Illuminate\Http\Request::create('/api/v1/student/registration/courses', 'GET');
$request->setUserResolver(function() use ($user) { return $user; });

error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    $time = microtime(true);
    $response = app()->make(App\Http\Controllers\Student\CourseRegistrationController::class)->availableCourses($request);
    $data = json_decode($response->content(), true);
    
    $sections = $data['data']['sections'] ?? [];
    $lines = ["Returned " . count($sections) . " sections"];
    foreach($sections as $s) {
        $c = $s['course']['code'];
        $errs = implode(' + ', $s['validation_errors']);
        $lines[] = "$c: $errs";
    }
    
    file_put_contents(__DIR__.'/output.txt', implode("\n", $lines));
} catch (\Throwable $e) {
    echo $e->getMessage() . "\n" . $e->getTraceAsString();
}
