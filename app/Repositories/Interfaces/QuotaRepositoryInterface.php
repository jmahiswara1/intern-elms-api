<?php

namespace App\Repositories\Interfaces;

use Illuminate\Database\Eloquent\Model;

interface QuotaRepositoryInterface extends BaseRepositoryInterface
{
    public function findByUserYear(int $userId, int $year): ?Model;
}
