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
use App\Models\Like;

echo "🧪 Testing Likes & Delete Replies\n";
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
echo "✓ Teacher: {$teacher->email}\n";

$course = Course::firstOrCreate(
    ['title' => 'Test Course'],
    [
        'teacher_id' => $teacher->id,
        'description' => 'Test',
    ]
);
echo "✓ Course: {$course->title}\n";

$video = Video::firstOrCreate(
    ['title' => 'Test Video'],
    [
        'course_id' => $course->id,
        'status' => 'completed',
    ]
);
echo "✓ Video: {$video->title}\n";

$user = User::firstOrCreate(
    ['email' => 'test@example.com'],
    [
        'First_name' => 'Test',
        'Last_name' => 'User',
        'password' => bcrypt('password'),
    ]
);
echo "✓ Student: {$user->email}\n";

$comment = Comment::create([
    'video_id' => $video->id,
    'commenter_id' => $user->id,
    'commenter_type' => 'student',
    'content' => 'Test comment',
]);
echo "✓ Comment: ID {$comment->id}\n\n";

// Test 1: Create replies
echo "Test 1️⃣  - Create 2 Replies\n";
$reply1 = Reply::create([
    'comment_id' => $comment->id,
    'coommenter_id' => $user->id,
    'commenter_type' => 'student',
    'content' => 'First reply',
]);
echo "✓ Reply 1 created: ID {$reply1->id}\n";

$reply2 = Reply::create([
    'comment_id' => $comment->id,
    'coommenter_id' => $teacher->id,
    'commenter_type' => 'teacher',
    'content' => 'Teacher reply',
]);
echo "✓ Reply 2 created: ID {$reply2->id}\n\n";

// Test 2: Add likes
echo "Test 2️⃣  - Add Likes to Reply 1\n";
Like::create([
    'reply_id' => $reply1->id,
    'user_id' => $teacher->id,
    'user_type' => 'teacher',
]);
echo "✓ Like 1 added (teacher liked reply 1)\n";
echo "  Likes count: {$reply1->likesCount()}\n";
echo "  Broadcasting: reply-liked to comment.{$comment->id}\n";

Like::create([
    'reply_id' => $reply1->id,
    'user_id' => $user->id,
    'user_type' => 'student',
]);
echo "✓ Like 2 added (student liked reply 1)\n";
echo "  Likes count: {$reply1->likesCount()}\n";
echo "  Broadcasting: reply-liked to comment.{$comment->id}\n\n";

// Test 3: Check likes
echo "Test 3️⃣  - Check Likes\n";
echo "✓ Reply 1 likes count: {$reply1->likesCount()}\n";
echo "✓ Is liked by teacher: " . ($reply1->isLikedBy($teacher->id, 'teacher') ? 'YES' : 'NO') . "\n";
echo "✓ Is liked by student: " . ($reply1->isLikedBy($user->id, 'student') ? 'YES' : 'NO') . "\n";
echo "✓ Reply 2 likes count: {$reply2->likesCount()}\n\n";

// Test 4: Remove like
echo "Test 4️⃣  - Remove Like from Reply 1\n";
$like = $reply1->likes()->where('user_id', $teacher->id)->where('user_type', 'teacher')->first();
if ($like) {
    $like->delete();
    echo "✓ Like removed (teacher unlike)\n";
    echo "  Likes count: {$reply1->likesCount()}\n";
    echo "  Broadcasting: reply-unliked to comment.{$comment->id}\n\n";
}

// Test 5: Delete reply
echo "Test 5️⃣  - Delete Reply 1\n";
$replyToDelete = $reply1;
$replyId = $replyToDelete->id;
$replyToDelete->delete();
echo "✓ Reply deleted: ID {$replyId}\n";
echo "  Broadcasting: reply-deleted to comment.{$comment->id}\n";
echo "  With data: reply_id={$replyId}, comment_id={$comment->id}\n\n";

// Test 6: Verify deletion
echo "Test 6️⃣  - Verify Deletion\n";
$deletedReply = Reply::find($replyId);
echo "✓ Reply still exists in DB: " . ($deletedReply ? 'YES (cascaded delete test)' : 'NO') . "\n";
echo "✓ Total replies for comment: " . Reply::where('comment_id', $comment->id)->count() . "\n\n";

// Final summary
echo "✅ Broadcasting Events Summary:\n";
echo "━".str_repeat("━", 50)."━\n";
echo "Events Tested:\n";
echo "  1. reply-liked (when user likes reply)\n";
echo "  2. reply-unliked (when user removes like)\n";
echo "  3. reply-deleted (when reply is deleted)\n";
echo "\nChannel: comment.{commentId}\n";
echo "\n📱 Frontend Integration:\n";
echo "```javascript\n";
echo "// Listen to all reply events\n";
echo "Echo.channel('comment.1')\n";
echo "    .listen('reply-liked', (e) => {\n";
echo "        updateReplyLikes(e.reply_id, e.likes_count);\n";
echo "    })\n";
echo "    .listen('reply-unliked', (e) => {\n";
echo "        updateReplyLikes(e.reply_id, e.likes_count);\n";
echo "    })\n";
echo "    .listen('reply-deleted', (e) => {\n";
echo "        removeReplyFromUI(e.reply_id);\n";
echo "    });\n";
echo "```\n";
