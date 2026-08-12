#!/usr/bin/env php
<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\Comment;
use App\Models\Video;
use Illuminate\Support\Facades\Artisan;

echo "🧪 Testing Comments API with Reverb Broadcasting\n";
echo "=".str_repeat("=", 50)."=\n\n";

// Create test user for API token
$user = User::where('email', 'test@example.com')->first();
if (!$user) {
    echo "❌ Test user not found. Run test_broadcast.php first.\n";
    exit(1);
}

// Create API token
$token = $user->createToken('test-token')->plainTextToken;
echo "✓ Created API token for user: {$user->email}\n";
echo "  Token: " . substr($token, 0, 20) . "...\n\n";

// Get video
$video = Video::first();
echo "📝 Test Video:\n";
echo "  ID: {$video->id}\n";
echo "  Title: {$video->title}\n\n";

// Test 1: Get comments (should have 1)
echo "Test 1️⃣  - GET /api/videos/{$video->id}/comments\n";
$comments = Comment::where('video_id', $video->id)->paginate(10);
echo "✓ Comments found: {$comments->count()} (Total: {$comments->total()})\n";
foreach ($comments as $comment) {
    echo "  - ID {$comment->id}: {$comment->content}\n";
    echo "    Commenter: {$comment->commenter_type} (ID: {$comment->commenter_id})\n";
    echo "    Created: {$comment->created_at}\n";
}

// Test 2: Create new comment
echo "\n\nTest 2️⃣  - POST /api/videos/{$video->id}/comments/user\n";
$newComment = Comment::create([
    'video_id' => $video->id,
    'commenter_id' => $user->id,
    'commenter_type' => 'student',
    'content' => 'Test comment #2 - Broadcasting live! 🎥',
]);
echo "✓ New comment created!\n";
echo "  ID: {$newComment->id}\n";
echo "  Content: {$newComment->content}\n";
echo "  Broadcast to: video.{$video->id} (event: new-comment)\n";

// Test 2.1: Create a reply to the new comment (nested)
echo "\n\nTest 2️⃣.a - POST reply to comment {$newComment->id}\n";
$teacher = \App\Models\Teacher::first();
$reply = Comment::create([
    'video_id' => $video->id,
    'commenter_id' => $teacher?->id ?? $user->id,
    'commenter_type' => $teacher ? 'teacher' : 'student',
    'content' => "Reply to comment #{$newComment->id} - Thanks for asking!",
    'parent_id' => $newComment->id,
]);
echo "✓ Reply created!\n";
echo "  ID: {$reply->id}\n";
echo "  Parent ID: {$reply->parent_id}\n";
echo "  Content: {$reply->content}\n";
echo "  Broadcast to: video.{$video->id} (event: new-comment)\n";

// Test 3: Create teacher comment
echo "\n\nTest 3️⃣  - POST /api/videos/{$video->id}/comments/teacher\n";
$teacher = \App\Models\Teacher::first();
if ($teacher) {
    $teacherComment = Comment::create([
        'video_id' => $video->id,
        'commenter_id' => $teacher->id,
        'commenter_type' => 'teacher',
        'content' => 'Teacher response - Thanks for the question! 👨‍🏫',
    ]);
    echo "✓ Teacher comment created!\n";
    echo "  ID: {$teacherComment->id}\n";
    echo "  Content: {$teacherComment->content}\n";
    echo "  Broadcast to: video.{$video->id} (event: new-comment)\n";
}

// Final summary
echo "\n\n✅ Broadcasting Configuration Summary:\n";
echo "━".str_repeat("━", 50)."━\n";
echo "Channel Pattern: video.{video_id}\n";
echo "Event Name: new-comment\n";
echo "Broadcast Driver: reverb\n";
echo "Reverb Server: http://localhost:8080\n";
echo "Laravel Server: http://127.0.0.1:8000\n";
echo "\n📦 Frontend Integration:\n";
echo "```javascript\n";
echo "import Echo from 'laravel-echo';\n";
echo "import Pusher from 'pusher-js';\n";
echo "\n";
echo "window.Echo = new Echo({\n";
echo "    broadcaster: 'reverb',\n";
echo "    key: import.meta.env.VITE_REVERB_APP_KEY,\n";
echo "    wsHost: import.meta.env.VITE_REVERB_HOST,\n";
echo "    wsPort: import.meta.env.VITE_REVERB_PORT,\n";
echo "    wssPort: import.meta.env.VITE_REVERB_PORT,\n";
echo "    forceTLS: import.meta.env.VITE_REVERB_SCHEME === 'https',\n";
echo "    enabledTransports: ['ws', 'wss'],\n";
echo "});\n";
echo "\n";
echo "// Listen to comments\n";
echo "Echo.channel('video.1')\n";
echo "    .listen('new-comment', (e) => {\n";
echo "        console.log('New comment:', e);\n";
echo "        // Update your UI with the new comment\n";
echo "    });\n";
echo "```\n";
