<?php

namespace App\Interfaces;

interface ReplyInterfaces
{
    public function createReply($data);
    public function getByCommentId($commentId);
}
