<?php

namespace App\Repositories\Interfaces;

use Illuminate\Support\Collection;

interface LeaveRepositoryInterface extends BaseRepositoryInterface
{
    public function getByUser(int $userId): Collection;
    public function getPending(): Collection;
}
