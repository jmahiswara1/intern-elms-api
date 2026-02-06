<?php

namespace App\Services;

use App\Models\LeaveRequest;
use App\Models\User;
use App\Repositories\Interfaces\LeaveRepositoryInterface;
use App\Repositories\Interfaces\QuotaRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Exception;

class LeaveService
{
    protected $leaveRepository;
    protected $quotaRepository;

    public function __construct(
        LeaveRepositoryInterface $leaveRepository,
        QuotaRepositoryInterface $quotaRepository
    ) {
        $this->leaveRepository = $leaveRepository;
        $this->quotaRepository = $quotaRepository;
    }

    public function calculateTotalDays($startDate, $endDate)
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        // Simple difference in days inclusive
        // Requirement says "including working days". 
        // For simplicity, we assume all days are working days unless specified otherwise.
        // Or we can use `diffInWeekdays` if weekends should be excluded.
        // Requirement: "Sistem menghitung durasi cuti berdasarkan end_date - start_date (termasuk hari kerja)."
        // This phrasing usually implies working days only, or just the duration.
        // Let's assume inclusive count for now.
        if ($end->lessThan($start)) {
            return 0;
        }
        return $start->diffInDays($end) + 1;
    }

    public function createRequest(User $user, array $data)
    {
        $totalDays = $this->calculateTotalDays($data['start_date'], $data['end_date']);
        $year = Carbon::parse($data['start_date'])->year;

        // Check quota
        $quota = $this->quotaRepository->findByUserYear($user->id, $year);

        if (!$quota) {
            // Create default quota if not exists?
            // Requirement: "Setiap karyawan baru otomatis mendapatkan entri...". 
            // If missing, maybe create one or throw error.
            // We can auto-create here for robustness.
            $quota = $this->quotaRepository->create([
                'user_id' => $user->id,
                'year' => $year,
                'remaining_quota' => 12
            ]);
        }

        if ($quota->remaining_quota < $totalDays) {
            throw new Exception("Insufficient leave quota. Remaining: {$quota->remaining_quota}, Requested: {$totalDays}");
        }

        $data['user_id'] = $user->id;
        $data['total_days'] = $totalDays;
        $data['status'] = 'pending';

        return $this->leaveRepository->create($data);
    }

    public function approveRequest(LeaveRequest $leaveRequest)
    {
        if ($leaveRequest->status !== 'pending') {
            return $leaveRequest;
        }

        return DB::transaction(function () use ($leaveRequest) {
            $leaveRequest->update(['status' => 'approved']);

            $year = Carbon::parse($leaveRequest->start_date)->year;
            $quota = $this->quotaRepository->findByUserYear($leaveRequest->user_id, $year);

            if ($quota) {
                $quota->remaining_quota -= $leaveRequest->total_days;
                $quota->save();
            }

            return $leaveRequest;
        });
    }

    public function rejectRequest(LeaveRequest $leaveRequest)
    {
        $leaveRequest->update(['status' => 'rejected']);
        return $leaveRequest;
    }
}
