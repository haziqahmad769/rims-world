<?php

namespace App\Services;

use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\RimRepositoryInterface;

class FrontService
{
    protected $categoryRepository;
    protected $rimRepository;

    public function __construct(CategoryRepositoryInterface $categoryRepository, RimRepositoryInterface $rimRepository)
    {
        $this->categoryRepository = $categoryRepository;
        $this->rimRepository = $rimRepository;
    }

    public function searchRims(string $keyword)
    {
        return $this->rimRepository->searchByName($keyword);
    }

    public function getFrontPageData()
    {
        $categories = $this->categoryRepository->getAllCategories();
        $newRims = $this->rimRepository->getAllNewRims();

        return compact('categories', 'newRims');
    }
}
