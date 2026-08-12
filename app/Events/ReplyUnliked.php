<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ReplyUnliked implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $reply;

    public function __construct($reply)
    {
        $this->reply = $reply;
    }

    public function broadcastOn(): array
    {
        return [new Channel('comment.' . $this->reply->comment_id)];
    }

    public function broadcastAs(): string
    {
        return 'reply-unliked';
    }

    public function broadcastWith(): array
    {
        return [
            'reply_id' => $this->reply->id,
            'likes_count' => $this->reply->likesCount(),
        ];
    }
}
