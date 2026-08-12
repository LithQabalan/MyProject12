<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NewComment implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $comment;

    public function __construct($comment)
    {
        $this->comment = $comment;
    }

    public function broadcastOn(): array
    {
        return [new Channel('video.' . $this->comment->video_id)];
    }

    public function broadcastAs(): string
    {
        return 'new-comment';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->comment->id,
            'content' => $this->comment->content,
            'commenter_id' => $this->comment->commenter_id,
            'commenter_type' => $this->comment->commenter_type,
            'video_id' => $this->comment->video_id,
            'created_at' => $this->comment->created_at,
        ];
    }
}
