<?php

namespace App\Services;

use Firebase\JWT\JWT;
use MuxPhp\Configuration;
use MuxPhp\Api\DirectUploadsApi;
use MuxPhp\Models\CreateAssetRequest;
use MuxPhp\Models\CreateUploadRequest;
use GuzzleHttp\Client;
use App\Models\Video; // تأكد من مطابقة اسم الموديل الخاص بك
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;


class MuxService
{
    protected $directUploadsApi;
    protected $videoApi;

   public function __construct()
    {
        $config = Configuration::getDefaultConfiguration()
            ->setUsername(config('services.mux.token_id'))
            ->setPassword(config('services.mux.token_secret'));

        $this->directUploadsApi = new DirectUploadsApi(new Client(), $config);
       
        
       
       
    }

    /**
     * 1. إنشاء رابط رفع فيديو
     */
    public function createUploadUrl()
    {
        $assetSettings = new CreateAssetRequest([
            "playback_policy" => ["signed"],
        ]);

        $request = new CreateUploadRequest([
            "new_asset_settings" => $assetSettings,
            "cors_origin" => "*",
        ]);

        $upload = $this->directUploadsApi->createDirectUpload($request);

        return $upload->getData();
    }

    /**
     * 2. توليد رابط تشغيل مؤقت (Signed URL)
     */
    public function generateMuxUrl($token, $playbackId)
    {
        $privateKey = file_get_contents(
            storage_path('app/mux_private_key.pem')
        );

        $keyId = config('services.mux.signing_key_id');

        $jwt = JWT::encode([
            'sub' => $playbackId,
            'aud' => 'v',
            'exp' => time() + 300, 
        ], $privateKey, 'RS256', $keyId);

        return "https://stream.mux.com/{$playbackId}.m3u8?token={$jwt}";
    }

  
 public function deleteAssetFromMux($assetId)
    {
        if (!$assetId) {
            Log::warning("No asset_id provided for deletion");
            return false;
        }

        try {
            Log::info("🔍 Attempting to delete asset {$assetId} from Mux");
            Log::info("Using Mux Token ID: " . substr(config('services.mux.token_id'), 0, 10) . "...");
            
            // إرسال طلب حذف مباشر إلى Mux
            $response = Http::withBasicAuth(
                config('services.mux.token_id'),
                config('services.mux.token_secret')
            )->timeout(30)
            ->delete("https://api.mux.com/video/v1/assets/{$assetId}");

            Log::info("📡 Mux Response Status: {$response->status()}");
            Log::info("📡 Mux Response Body: {$response->body()}");

            // الـ status 204 = No Content = تم الحذف بنجاح
            if ($response->status() == 204) {
                Log::info("✅ Successfully deleted asset {$assetId} from Mux (Status 204)");
                return true;
            }

            // الـ status 200 = OK = تم الحذف
            if ($response->status() == 200) {
                Log::info("✅ Successfully deleted asset {$assetId} from Mux (Status 200)");
                return true;
            }

            // الـ status 404 = لم تجد الـ Asset (ربما محذوفة بالفعل)
            if ($response->status() == 404) {
                Log::info("⚠️  Asset {$assetId} not found on Mux (already deleted?)");
                return true;
            }

            // أي status آخر = خطأ
            Log::error("❌ Failed to delete asset {$assetId} from Mux. Status: {$response->status()}, Body: {$response->body()}");
            return false;

        } catch (Exception $e) {
            Log::error("❌ Exception deleting asset {$assetId}: " . $e->getMessage());
            Log::error("Stack trace: " . $e->getTraceAsString());
            return false;
        }
    }

    public function deleteVideoById($id)
    {
        $video = Video::find($id);
        
        if (!$video) {
            Log::warning("Video {$id} not found in database");
            return false;
        }
        
        // إذا لم يكن هناك asset_id، لا تفعل شيء (فيديو محلي فقط)
        if ($video->asset_id === null) {
            Log::info("Video {$id} has no asset_id, skipping Mux deletion");
            return true;
        }

        // حذف من Mux باستخدام الـ asset_id
        return $this->deleteAssetFromMux($video->asset_id);
    }
 // تأكد من استيراد كربون في أعلى الملف

public function getWatchTimeForCurrentMonth(array $assetIds)
{
    try {
        // تحديد البداية (1 في الشهر الحالي الساعة 00:00) والنهاية (الآن)
        $start = Carbon::now()->startOfMonth()->toIso8601String();
        $end = Carbon::now()->toIso8601String();

        $url = "https://api.mux.com/data/v1/metrics/breakdown";

        $response = Http::withBasicAuth(
            config('services.mux.token_id'),
            config('services.mux.token_secret')
        )->get($url, [
            'metric'    => 'video_view_time',
            'group_by'  => 'asset_id',
            'start'     => $start, // إضافة تاريخ البداية
            'end'       => $end    // إضافة تاريخ النهاية
        ]);

        if ($response->successful()) {
            $data = $response->json()['data'];
            $totalMinutes = 0;

            // تجميع الدقائق للفيديوهات التي تنتمي لهذا الكورس فقط
            foreach ($data as $item) {
                if (in_array($item['value'], $assetIds)) {
                    $seconds = $item['metric_value'];
                    $totalMinutes += ($seconds / 60);
                }
            }

            return round($totalMinutes, 2);
        }

        Log::error("❌ Mux Data API Error: " . $response->body());
        return 0;

    } catch (Exception $e) {
        Log::error("❌ Exception in MuxData (Current Month): " . $e->getMessage());
        return 0;
    }
}
}