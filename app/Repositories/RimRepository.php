<?php

namespace App\Repositories;

use App\Models\Rim;
use App\Repositories\Contracts\RimRepositoryInterface;

class RimRepository implements RimRepositoryInterface
{
    public function searchByName(string $keyword)
    {
        return Rim::where('name', 'LIKE', '%' . $keyword . '%')->get();
    }

    // all this is method? signsend use model why no repositories folder?
    public function getAllNewRims()
    {
        return Rim::latest()->get();
    }

    public function find($id)
    {
        return Rim::find($id);
    }

    public function getPrice($rimId)
    {
        $rim = $this->find($rimId);
        return $rim ? $rim->price : 0;
    }
}
