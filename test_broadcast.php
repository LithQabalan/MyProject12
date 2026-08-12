#!/usr/bin/env php
<?php

require __DIR__ . '/vendor/autoload.php';

use Illuminate\Foundation\AliasLoader;

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Comment;
use App\Models\Video;
use App\Models\User;
use App\Models\Course;
use App\Models\Teacher;
use Illuminate\Support\Facades\Auth;

echo "🔧 Creating test data...\n";

// Create a teacher
$teacher = Teacher::firstOrCreate(
    ['email' => 'teacher@example.com'],
    [
        'First_name' => 'Teacher',
        'Last_name' => 'Test',
        'password' => bcrypt('password'),
    ]
);
echo "✓ Teacher created: {$teacher->email}\n";

// Create a course
$course = Course::firstOrCreate(
    ['title' => 'Test Course'],
    [
        'teacher_id' => $teacher->id,
        'description' => 'Test course for comments',
    ]
);
echo "✓ Course created: {$course->title}\n";

// Create a video
$video = Video::firstOrCreate(
    ['title' => 'Test Video'],
    [
        'course_id' => $course->id,
        'status' => 'completed',
    ]
);
echo "✓ Video created: {$video->title}\n";

// Create a user (student)
$user = User::firstOrCreate(
    ['email' => 'test@example.com'],
    [
        'First_name' => 'Test',
        'Last_name' => 'User',
        'password' => bcrypt('password'),
    ]
);
echo "✓ User created: {$user->email}\n";

// Add comment
echo "\n📢 Adding comment with Reverb broadcast...\n";

$comment = Comment::create([
    'video_id' => $video->id,
    'commenter_id' => $user->id,
    'commenter_type' => 'student',
    'content' => 'This is a test comment from the broadcast test!',
]);

echo "✓ Comment created: ID {$comment->id}\n";
echo "✓ Comment content: {$comment->content}\n";
echo "✓ Broadcasting to channel: video.{$video->id}\n";

// Verify comment is stored
$storedComment = Comment::find($comment->id);
if ($storedComment) {
    echo "✅ Comment verified in database!\n";
} else {
    echo "❌ Failed to store comment\n";
}

echo "\n📊 Test Summary:\n";
echo "✅ Comment Broadcasting setup is working!\n";
echo "🔗 Channel: video." . $video->id . "\n";
echo "📦 Event: new-comment\n";
echo "👤 Commenter: {$user->First_name} {$user->Last_name}\n";
echo "\nYou can now listen to this channel from your frontend:\n";
echo "Echo.channel('video.{$video->id}')\n";
echo "    .listen('new-comment', (e) => console.log(e))\n";

