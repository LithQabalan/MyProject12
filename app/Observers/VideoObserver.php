<?php

namespace App\Observers;

use App\Models\Video;


class VideoObserver
{
    public function saved(Video $video)
    {
        // Clear the cache for the section associated with the video
  
    }

    public function deleted(Video $video)
    {
  
    }
   
}
