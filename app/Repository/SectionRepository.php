<?php

namespace App\Repository;

use App\Models\Section;


class SectionRepository implements \App\Interfaces\SectionInterface
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }
     public function create(array $data)
    {
        return Section::create($data);
    }
    public function updateStatusToActive(int $sectionId)
    {
        $section = Section::find($sectionId);
        if (!$section) {            
            return false;
        }                                                       
        $section->update(['status' => 'active']);
        return "updated";                    


}
    public function update(int $sectionId, array $data)
    {
        $section = Section::find($sectionId);
        if (!$section) {
            return false;
        }
        $section->update($data);
        return "updated";
    }
    public function delete(int $sectionId)
    {
        $section = Section::find($sectionId);
        if (!$section) {
            return false;
        }
        $section->delete();
        return "deleted";
    }
    public function find(int $sectionId)
    {
        return Section::find($sectionId);
    }
  
    public function getActiveSections()
    {
       
            return Section::where('status', 'active')->paginate(10);
        
    }
    public function getInactiveSections()
    {
         
            return Section::where('status', 'inactive')->paginate(10);
        
    }
  



public function getCoursesBySection(int $sectionId)
{
    $section = Section::find($sectionId);
    if (!$section) {
        return null;
    }

    $page = request()->get('page', 1);
    $cacheKey = "section_{$sectionId}_courses_page_{$page}";

    // هنا نستخدم tags لربط كاش هذا السكشن

        return $section->courses()
            ->with('teacher')
            ->withAvg('evaluations', 'rating')
            ->withCount('videos')
            ->where('status', 'publish')
            ->paginate(10);
    
}
    public function suggestSections($data)
    {
       $data['status'] = 'inactive';
         return Section::create($data);
    }
}
