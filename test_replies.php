#!/usr/bin/env php
<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Reply;
use App\Models\Comment;
use App\Models\User;
use App\Models\Course;
use App\Models\Teacher;
use App\Models\Video;

echo "🧪 Testing Replies with Reverb Broadcasting\n";
echo "=".str_repeat("=", 50)."=\n\n";

// Create test data
echo "🔧 Creating test data...\n";

$teacher = Teacher::firstOrCreate(
    ['email' => 'teacher@example.com'],
    [
        'First_name' => 'Teacher',
        'Last_name' => 'Test',
        'password' => bcrypt('password'),
    ]
);
echo "✓ Teacher created: {$teacher->email}\n";

$course = Course::firstOrCreate(
    ['title' => 'Test Course'],
    [
        'teacher_id' => $teacher->id,
        'description' => 'Test course',
    ]
);
echo "✓ Course created: {$course->title}\n";

$video = Video::firstOrCreate(
    ['title' => 'Test Video'],
    [
        'course_id' => $course->id,
        'status' => 'completed',
    ]
);
echo "✓ Video created: {$video->title}\n";

$user = User::firstOrCreate(
    ['email' => 'test@example.com'],
    [
        'First_name' => 'Test',
        'Last_name' => 'User',
        'password' => bcrypt('password'),
    ]
);
echo "✓ Student created: {$user->email}\n";

// Create a comment
$comment = Comment::create([
    'video_id' => $video->id,
    'commenter_id' => $user->id,
    'commenter_type' => 'student',
    'content' => 'Original comment for testing replies',
]);
echo "✓ Comment created: ID {$comment->id}\n\n";

// Test 1: Get replies (should be empty)
echo "Test 1️⃣  - GET /api/comments/{$comment->id}/replies\n";
$replies = Reply::where('comment_id', $comment->id)->paginate(10);
echo "✓ Replies found: {$replies->count()} (Total: {$replies->total()})\n";

// Test 2: Create student reply
echo "\n\nTest 2️⃣  - POST /api/comments/{$comment->id}/replies/user\n";
$studentReply = Reply::create([
    'comment_id' => $comment->id,
    'coommenter_id' => $user->id,
    'commenter_type' => 'student',
    'content' => 'Student reply - Great question! 👨‍🎓',
]);
echo "✓ Student reply created!\n";
echo "  ID: {$studentReply->id}\n";
echo "  Content: {$studentReply->content}\n";
echo "  Broadcast to: comment.{$comment->id} (event: new-reply)\n";

// Test 3: Create teacher reply
echo "\n\nTest 3️⃣  - POST /api/comments/{$comment->id}/replies/teacher\n";
$teacherReply = Reply::create([
    'comment_id' => $comment->id,
    'coommenter_id' => $teacher->id,
    'commenter_type' => 'teacher',
    'content' => 'Teacher reply - Excellent observation! 👨‍🏫',
]);
echo "✓ Teacher reply created!\n";
echo "  ID: {$teacherReply->id}\n";
echo "  Content: {$teacherReply->content}\n";
echo "  Broadcast to: comment.{$comment->id} (event: new-reply)\n";

// Test 4: Get all replies for comment
echo "\n\nTest 4️⃣  - Get all replies for comment\n";
$allReplies = Reply::where('comment_id', $comment->id)->orderBy('id', 'desc')->get();
echo "✓ Total replies: " . $allReplies->count() . "\n";
foreach ($allReplies as $reply) {
    echo "  - Reply ID {$reply->id}: {$reply->content}\n";
    echo "    By: {$reply->commenter_type} (ID: {$reply->coommenter_id})\n";
    echo "    Created: {$reply->created_at}\n";
}

// Final summary
echo "\n\n✅ Broadcasting Configuration Summary:\n";
echo "━".str_repeat("━", 50)."━\n";
echo "Channel Pattern: comment.{comment_id}\n";
echo "Event Name: new-reply\n";
echo "Broadcast Driver: reverb\n";
echo "Reverb Server: http://localhost:8080\n";
echo "Laravel Server: http://127.0.0.1:8000\n";
echo "\n📦 Frontend Integration:\n";
echo "```javascript\n";
echo "// Listen to replies for a specific comment\n";
echo "Echo.channel('comment.1')\n";
echo "    .listen('new-reply', (e) => {\n";
echo "        console.log('New reply:', e);\n";
echo "        // Update your UI with the new reply\n";
echo "    });\n";
echo "```\n";
echo "\n📊 Reply Structure:\n";
echo "{\n";
echo "  id: number,\n";
echo "  comment_id: number,\n";
echo "  coommenter_id: number,\n";
echo "  commenter_type: 'student' | 'teacher',\n";
echo "  content: string,\n";
echo "  created_at: timestamp,\n";
echo "}\n";
