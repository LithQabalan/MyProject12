<?php

namespace App\Interfaces;

interface SectionInterface
{
    public function create(array $data);
    public function updateStatusToActive(int $sectionId);
    public function update(int $sectionId, array $data);
    public function delete(int $sectionId);
    public function find(int $sectionId);
  
    public function getActiveSections();
    public function getInactiveSections();
    public function getCoursesBySection(int $sectionId);
    public function suggestSections($data);
}
