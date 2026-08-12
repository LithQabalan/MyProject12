<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSection;
use App\Services\SectionService;
use Illuminate\Http\Request;
use App\Http\Requests\SectionRequest;


class SectionController extends Controller
{
    protected $sectionService;

    public function __construct(SectionService $sectionService)
    {
        $this->sectionService = $sectionService;
    }   
    public function create(SectionRequest $request)
    {
        return $this->sectionService->create($request->validated());
    }
   
    public function update(int $sectionId, UpdateSection $request)
    {
        return $this->sectionService->update($sectionId, $request->validated());         
    }
     public function updateStatusToActive(int $sectionId)
    {
        return $this->sectionService->updateStatusToActive($sectionId);         
    }

    public function delete(int $sectionId)
    {
        return $this->sectionService->delete($sectionId);         
    }
   
  public function getActiveSections()
    {
        // استخدام الوسوم (Tags) للتنظيم
        return $this->sectionService->getActiveSections();
    }
    public function getInactiveSections()
    {
        return $this->sectionService->getInactiveSections();
       
    }
    public function getCoursesBySection(int $sectionId)
    {
        return $this->sectionService->getCoursesBySection($sectionId);         
    }
    public function suggestSections(Request $request)
    {
        return $this->sectionService->suggestSections($request->all());         
    }
}

