<?php

namespace App\Jobs;

use App\Models\Notification as DbNotification;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification as FcmNotification;

class SendNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public array $target,
        public string $type,
        public array $data,
        public ?string $title = null,
        public ?string $body = null
    ) {
    }

    public function handle(): void
    {
        $userId = $this->target['commenter_id'] ?? $this->target['user_id'] ?? null;
        $userType = $this->target['commenter_type'] ?? $this->target['user_type'] ?? null;

        if (!$userId || !$userType) {
            return;
        }

        DbNotification::create([
            'user_id' => $userId,
            'user_type' => $userType,
            'type' => $this->type,
            'data' => $this->data,
        ]);

        $deviceToken = null;
        if ($userType === 'student') {
            $user = User::find($userId);
            $deviceToken = $user?->fcm_token;
        } else {
            $teacher = Teacher::find($userId);
            $deviceToken = $teacher?->fcm_token;
        }

        if (!$deviceToken) {
            return;
        }

        try {
            $factory = (new Factory)->withServiceAccount(storage_path('firebase/firebase.json'));
            $messaging = $factory->createMessaging();

            $notification = FcmNotification::create(
                $this->title ?? 'New notification',
                $this->body ?? ($this->data['content'] ?? null)
            );

            $message = CloudMessage::withTarget('token', $deviceToken)
                ->withNotification($notification)
                ->withData(array_map('strval', $this->data));

            $messaging->send($message);
        } catch (\Throwable $e) {
            Log::error('Failed to send notification: ' . $e->getMessage());
        }
    }
}
