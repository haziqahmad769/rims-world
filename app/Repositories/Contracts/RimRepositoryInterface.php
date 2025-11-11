<?php

namespace App\Repositories\Contracts;

interface RimRepositoryInterface
{
    public function searchByName(string $keyword);

    public function getAllNewRims();

    public function find($id);

    public function getPrice($rimId);
}
