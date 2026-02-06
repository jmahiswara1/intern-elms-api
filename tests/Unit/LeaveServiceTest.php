<?php

namespace Tests\Unit;

use App\Models\LeaveQuota;
use App\Models\User;
use App\Services\LeaveService;
use App\Repositories\Interfaces\LeaveRepositoryInterface;
use App\Repositories\Interfaces\QuotaRepositoryInterface;
use Mockery;
use PHPUnit\Framework\TestCase;
use Carbon\Carbon;

class LeaveServiceTest extends TestCase
{
    protected $leaveService;
    protected $leaveRepository;
    protected $quotaRepository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->leaveRepository = Mockery::mock(LeaveRepositoryInterface::class);
        $this->quotaRepository = Mockery::mock(QuotaRepositoryInterface::class);
        $this->leaveService = new LeaveService($this->leaveRepository, $this->quotaRepository);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_calculate_total_days()
    {
        $days = $this->leaveService->calculateTotalDays('2026-01-01', '2026-01-03');
        $this->assertEquals(3, $days);

        $daysSame = $this->leaveService->calculateTotalDays('2026-01-01', '2026-01-01');
        $this->assertEquals(1, $daysSame);
    }

    public function test_create_request_throws_exception_if_insufficient_quota()
    {
        $user = Mockery::mock(User::class);
        $user->shouldReceive('getAttribute')->with('id')->andReturn(1);
        // $user->id = 1; // Removed causing setAttribute error

        $quota = new LeaveQuota();
        $quota->remaining_quota = 2;

        $this->quotaRepository->shouldReceive('findByUserYear')
            ->once()
            ->andReturn($quota); // Return quota object directly

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Insufficient leave quota');

        $this->leaveService->createRequest($user, [
            'start_date' => '2026-01-01',
            'end_date' => '2026-01-05', // 5 days
            'reason' => 'Test',
        ]);
    }
}
