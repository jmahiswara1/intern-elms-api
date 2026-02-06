<?php

namespace App\Repositories\Eloquent;

use App\Models\LeaveQuota;
use App\Repositories\Interfaces\QuotaRepositoryInterface;
use Illuminate\Database\Eloquent\Model;

class QuotaRepository extends BaseRepository implements QuotaRepositoryInterface
{
    public function __construct(LeaveQuota $model)
    {
        parent::__construct($model);
    }

    public function findByUserYear(int $userId, int $year): ?Model
    {
        return $this->model->where('user_id', $userId)->where('year', $year)->first();
    }
}
