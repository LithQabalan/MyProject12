<?php

namespace App\Interfaces;

interface CommentInterfaces
{
    public function createComment($data);
    public function getbyVideoId($videoId);
}
