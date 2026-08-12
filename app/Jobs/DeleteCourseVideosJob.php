<?php

namespace App\Jobs;

use App\Models\Course;
use App\Services\MuxService;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class DeleteCourseVideosJob implements ShouldQueue
{
    use Queueable;

    protected $courseId;

    public function __construct($courseId)
    {
        $this->courseId = $courseId;
    }

    public function handle(MuxService $mux)
    {
        try {
            // تحميل الـ Course من قاعدة البيانات مع الفيديوهات
            $course = Course::with('videos')->find($this->courseId);
            
            if (!$course) {
                Log::warning("Course {$this->courseId} not found - may have been deleted already");
                return;
            }
            
            

            $videoCount = $course->videos->count();
            Log::info("Starting to delete {$videoCount} videos for course {$course->id}");

            // نسخ قائمة الـ asset_ids قبل الحذف
            $assetsToDelete = [];
            foreach ($course->videos as $video) {
                if ($video->asset_id) {
                    $assetsToDelete[] = [
                        'id' => $video->id,
                        'asset_id' => $video->asset_id
                    ];
                }
            }

            // حذف جميع الفيديوهات من قاعدة البيانات أولاً
            Log::info("Deleting {$videoCount} videos from database...");
            $deletedFromDB = $course->videos()->delete();
            Log::info("✅ Deleted {$deletedFromDB} videos from database");

            // الآن حذف الـ Assets من Mux (بعد نسخ بيانات الـ asset_ids)
            $deletedFromMux = 0;
            foreach ($assetsToDelete as $asset) {
                try {
                    Log::info("Deleting video {$asset['id']} with asset_id: {$asset['asset_id']}");
                    $result = $mux->deleteAssetFromMux($asset['asset_id']);
                    
                    if ($result) {
                        $deletedFromMux++;
                        Log::info("✅ Successfully deleted asset {$asset['asset_id']} from Mux");
                    } else {
                        Log::warning("Failed to delete asset {$asset['asset_id']} from Mux, but continuing...");
                    }
                } 
                catch (\Exception $e) {
                    Log::error("❌ Exception while deleting asset {$asset['asset_id']}: " . $e->getMessage());
                }
            }
            
            Log::info("Deleted {$deletedFromMux}/" . count($assetsToDelete) . " assets from Mux");
            
            // حذف الكورس نفسه من قاعدة البيانات
               Storage::disk('public')->delete(str_replace('storage/', '', $course->image));
            $course->delete();
            Log::info("✅ Course {$this->courseId} and all its videos have been deleted successfully");
            
        } catch (\Exception $e) {
            Log::error("Fatal error in DeleteCourseVideosJob: " . $e->getMessage(), [
                'course_id' => $this->courseId,
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }


}
