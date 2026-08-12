<?php

namespace App\Http\Controllers;

use App\Models\Video;
use App\Models\Order;
use App\Jobs\SendNotificationJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WeebhookController extends Controller
{
    public function handle(Request $request)
    {
        Log::info('MUX WEBHOOK RECEIVED', $request->all());

        $type = $request->input('type');
        $data = $request->input('data');

        // 🎯 1. عند إنشاء Asset
        if ($type === 'video.asset.created') {
            $uploadId = $data['upload_id'] ?? null;
            if ($uploadId) {
                $video = Video::where('upload_id', $uploadId)->first();
                if ($video) {
                    $video->update(['status' => 'processing']);
                }
            }
            return response()->json(['status' => true]);
        }

        // 🎯 2. عند جاهزية الفيديو
        if ($type === 'video.asset.ready') {
            $uploadId = $data['upload_id'] ?? null;
            if (!$uploadId) return response()->json(['status' => false], 400);

            $video = Video::where('upload_id', $uploadId)->first();

            // تحقق من وجود الفيديو وأن الحالة ليست ready مسبقاً (لمنع التكرار)
            if ($video && $video->status !== 'ready') {
                
                $playbackId = $data['playback_ids'][0]['id'] ?? null;
                $duration = $data['duration'] ?? 0;

                $video->update([
                    'asset_id'    => $data['id'],
                    'playback_id' => $playbackId,
                    'duration'    => $duration,
                    'status'      => 'ready',
                ]);
                

                // جلب الـ user_id للمشتركين (Status = paid)
                $orderUserIds = Order::with('items')
                                     ->where('status', 'paid')->whereHas('items', function ($query) use ($video) {
                                         $query->where('course_id', $video->course_id);
                                     })
                                     ->pluck('user_id');


                // تقسيم الإرسال لضمان عدم استهلاك الذاكرة
                $orderUserIds->chunk(100)->each(function ($chunk) use ($video) {
                    foreach ($chunk as $userId) {
                        SendNotificationJob::dispatch(
                            ['user_id' => $userId, 'user_type' => 'student'],
                            'video_ready',
                            [
                                'video_id' => $video->id,
                                'title' => $video->title,
                                'course_id' => $video->course_id,
                                'course_title' => $video->course->title ?? 'الدورة'
                            ],
                            'فيديو جاهز للمشاهدة',
                            'الفيديو "' . $video->title . '" أصبح جاهزًا للمشاهدة في كورس ' . ($video->course->title ?? '')
                        );
                    }
                });
            }
            return response()->json(['status' => true]);
        }

        return response()->json(['status' => true]);
    }
}