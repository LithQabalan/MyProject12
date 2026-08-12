<?php

namespace App\Services;

use App\Jobs\SendNotificationJob;

class NotificationService
{
    /**
     * $targets: array of ['commenter_id'=>int,'commenter_type'=>'student'|'teacher']
     */
    public function notifyUsers(array $targets, string $type, array $data, string $title = null, string $body = null)
    {
        foreach ($targets as $t) {
            $userId = $t['commenter_id'] ?? ($t['user_id'] ?? null);
            $userType = $t['commenter_type'] ?? ($t['user_type'] ?? null);
            if (!$userId || !$userType) continue;

            SendNotificationJob::dispatch($t, $type, $data, $title, $body);
        }
    }
}
