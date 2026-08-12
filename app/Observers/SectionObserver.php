<?php

namespace App\Observers;

use App\Models\Section;


class SectionObserver
{
    /**
     * Handle the Section "created" event.
     */
  

    /**
     * Handle the Section "force deleted" event.
     */
    public function saved(Section $section): void
    {
  
    }
    public function deleted(Section $section): void
    {
    
    }
}
