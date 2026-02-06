<?php

namespace App\Repositories\Eloquent;

use App\Models\LeaveRequest;
use App\Repositories\Interfaces\LeaveRepositoryInterface;
use Illuminate\Support\Collection;

class LeaveRepository extends BaseRepository implements LeaveRepositoryInterface
{
    public function __construct(LeaveRequest $model)
    {
        parent::__construct($model);
    }

    public function getByUser(int $userId): Collection
    {
        return $this->model->where('user_id', $userId)->get();
    }

    public function getPending(): Collection
    {
        return $this->model->where('status', 'pending')->with('user')->get();
    }
}
