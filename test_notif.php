<?php
$user = \App\Models\User::find(91);
if ($user) {
    app(\App\Services\NotificationService::class)->send(
        user: $user,
        type: 'course_enrolled',
        title: 'Course Enrolled 🎓',
        body: 'You have been successfully enrolled in Advanced Web Development (CS401).',
        data: ['course_code' => 'CS401']
    );
    echo "Notification sent successfully to User 91.\n";
} else {
    echo "User 91 does not exist in the database.\n";
}
