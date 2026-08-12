<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NewReply implements ShouldBroadcast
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
        return 'new-reply';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->reply->id,
            'content' => $this->reply->content,
            'coommenter_id' => $this->reply->coommenter_id,
            'commenter_type' => $this->reply->commenter_type,
            'comment_id' => $this->reply->comment_id,
            'created_at' => $this->reply->created_at,
        ];
    }
}
