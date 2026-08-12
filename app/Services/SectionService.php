<?php

namespace App\Services;

use App\Repository\SectionRepository;

   

class SectionService
{
    protected $sectionRepository;

    public function __construct(SectionRepository $sectionRepository)
    {
        $this->sectionRepository = $sectionRepository;
    }

    public function create(array $data)
    {
        return $this->sectionRepository->create($data);
    }               
    public function updateStatusToActive(int $sectionId)
    {
        return $this->sectionRepository->updateStatusToActive($sectionId);       
    }
    public function update(int $sectionId, array $data)
    {
        return $this->sectionRepository->update($sectionId, $data);         
    }
    public function delete(int $sectionId)
    {           
        return $this->sectionRepository->delete($sectionId);       
    }
    public function find(int $sectionId)
    {        
        return $this->sectionRepository->find($sectionId);       
    }           
    public function getActiveSections()
    {
        return $this->sectionRepository->getActiveSections();       
    }
    public function getInactiveSections()
    {        
        return $this->sectionRepository->getInactiveSections();       
    }
    public function getCoursesBySection(int $sectionId)
    {
        return $this->sectionRepository->getCoursesBySection($sectionId);       
    }
    public function suggestSections($data)
    {        
        return $this->sectionRepository->suggestSections($data);       
    }           
}