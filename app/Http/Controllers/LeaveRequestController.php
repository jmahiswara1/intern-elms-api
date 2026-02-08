<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Services\LeaveService;
use App\Repositories\Interfaces\LeaveRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class LeaveRequestController extends Controller
{
    protected $leaveService;
    protected $leaveRepository;

    public function __construct(
        LeaveService $leaveService,
        LeaveRepositoryInterface $leaveRepository
    ) {
        $this->leaveService = $leaveService;
        $this->leaveRepository = $leaveRepository;
    }

    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            // Admin sees all pending requests (or all requests with filters? Requirement: "Admin melihat daftar pengajuan status Pending")
            // Let's return pending by default, or all.
            // For now, let's just use the repository method for pending.
            // Or maybe all?
            // "Admin melihat daftar pengajuan status Pending"
            return response()->json($this->leaveRepository->getPending());
            // TODO: Implement full list with pagination/filtering if needed.
        } else {
            // Employee sees their own requests
            return response()->json($this->leaveRepository->getByUser($user->id));
        }
    }

    public function store(Request $request)
    {
        // Requirement: "Input Pengajuan: ... attachment (Bukti pendukung)" -> Mandatory?
        // Let's make it required as per "Employee wajib menyertakan"
        $request->validate([
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string',
            'attachment' => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048', // 2MB Max
        ]);

        $data = $request->only(['start_date', 'end_date', 'reason']);

        if ($request->hasFile('attachment')) {
            $path = $request->file('attachment')->store('attachments');
            $data['attachment_path'] = $path;
        }

        try {
            $leaveRequest = $this->leaveService->createRequest($request->user(), $data);
            return response()->json($leaveRequest, 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function show(LeaveRequest $leaf)
    {
        // Authorization check: User owns it or Admin
        Gate::authorize('view', $leaf);
        return response()->json($leaf);
    }

    public function update(Request $request, LeaveRequest $leaf)
    {
        $user = $request->user();
        if (!$user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $data = $request->validate([
            'status' => 'required|in:approved,rejected',
            'admin_note' => 'nullable|string',
        ]);

        if ($data['status'] === 'approved') {
            $leaf = $this->leaveService->approveRequest($leaf);
        } else {
            $leaf = $this->leaveService->rejectRequest($leaf);
        }

        if (isset($data['admin_note'])) {
            $leaf->update(['admin_note' => $data['admin_note']]);
        }

        return response()->json($leaf);
    }

    public function destroy(Request $request, LeaveRequest $leaf)
    {
        // Authorization check: User can delete if they own it (and it's pending) or if they're admin
        Gate::authorize('delete', $leaf);

        $leaf->delete();
        return response()->json(['message' => 'Leave request deleted successfully'], 200);
    }
}
