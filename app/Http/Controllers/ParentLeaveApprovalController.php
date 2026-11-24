<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Services\LeaveWorkflowNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ParentLeaveApprovalController extends Controller
{
    public function show(
        Request $request,
        string $token
    ): View {
        abort_unless(
            $request->hasValidSignature(),
            403,
            'This approval link is invalid or expired.'
        );

        $leave = LeaveRequest::query()
            ->with('resident')
            ->where(
                'parent_approval_token',
                $token
            )
            ->firstOrFail();

        return view(
            'leaves.parent-approval',
            [
                'leave' => $leave,
                'token' => $token,
            ]
        );
    }

    public function respond(
        Request $request,
        string $token,
        LeaveWorkflowNotificationService $notifications
    ): RedirectResponse {
        abort_unless(
            $request->hasValidSignature(),
            403,
            'This approval link is invalid or expired.'
        );

        $validated = $request->validate([
            'action' => [
                'required',
                'in:approve,reject',
            ],
            'remarks' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $result = DB::transaction(function () use ($token, $validated) {
            $leave = LeaveRequest::query()
                ->where('parent_approval_token', $token)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $leave->parent_approval_status !== 'pending' ||
                $leave->final_status !== 'parent_approval_pending'
            ) {
                return ['status' => 'already_reviewed'];
            }

            if (
                in_array($leave->final_status, [
                    'cancelled',
                    'expired',
                ], true)
            ) {
                return ['status' => 'unavailable'];
            }

            if ($validated['action'] === 'approve') {
                $leave->markParentApproved(
                    $validated['remarks'] ?? null
                );
            } else {
                $leave->markParentRejected(
                    $validated['remarks'] ?? null
                );
            }

            return [
                'status' => 'updated',
                'leave_id' => $leave->id,
            ];
        });

        if ($result['status'] === 'already_reviewed') {
            return back()->with(
                'message',
                'This leave request has already been reviewed.'
            );
        }

        if ($result['status'] === 'unavailable') {
            return back()->with(
                'error',
                'This leave request is no longer available for approval.'
            );
        }

        $leave = LeaveRequest::with('resident')->findOrFail(
            $result['leave_id']
        );

        $notifications->notifyStaffOfParentDecision($leave);

        return back()->with(
            'success',
            $validated['action'] === 'approve'
            ? 'Leave request approved by parent. It is now awaiting admin review.'
            : 'Leave request rejected successfully.'
        );
    }

    public function directApprove(
        Request $request,
        string $token,
        LeaveWorkflowNotificationService $notifications
    ): View {
        abort_unless(
            $request->hasValidSignature(),
            403,
            'This approval link is invalid or expired.'
        );

        $result = DB::transaction(function () use ($token) {
            $leave = LeaveRequest::query()
                ->where('parent_approval_token', $token)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $leave->parent_approval_status !== 'pending' ||
                $leave->final_status !== 'parent_approval_pending'
            ) {
                return ['status' => 'already_reviewed', 'leave_id' => $leave->id];
            }

            if (
                in_array($leave->final_status, [
                    'cancelled',
                    'expired',
                ], true)
            ) {
                return ['status' => 'unavailable', 'leave_id' => $leave->id];
            }

            $leave->markParentApproved();

            return [
                'status' => 'updated',
                'leave_id' => $leave->id,
            ];
        });

        $leave = LeaveRequest::with('resident')->findOrFail(
            $result['leave_id']
        );

        if ($result['status'] === 'updated') {
            $notifications->notifyStaffOfParentDecision($leave);
        }

        return view('leaves.parent-action-result', [
            'leave' => $leave,
            'action' => 'approve',
            'status' => $result['status'],
        ]);
    }

    public function directReject(
        Request $request,
        string $token,
        LeaveWorkflowNotificationService $notifications
    ): View {
        abort_unless(
            $request->hasValidSignature(),
            403,
            'This approval link is invalid or expired.'
        );

        $result = DB::transaction(function () use ($token) {
            $leave = LeaveRequest::query()
                ->where('parent_approval_token', $token)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $leave->parent_approval_status !== 'pending' ||
                $leave->final_status !== 'parent_approval_pending'
            ) {
                return ['status' => 'already_reviewed', 'leave_id' => $leave->id];
            }

            if (
                in_array($leave->final_status, [
                    'cancelled',
                    'expired',
                ], true)
            ) {
                return ['status' => 'unavailable', 'leave_id' => $leave->id];
            }

            $leave->markParentRejected();

            return [
                'status' => 'updated',
                'leave_id' => $leave->id,
            ];
        });

        $leave = LeaveRequest::with('resident')->findOrFail(
            $result['leave_id']
        );

        if ($result['status'] === 'updated') {
            $notifications->notifyStaffOfParentDecision($leave);
        }

        return view('leaves.parent-action-result', [
            'leave' => $leave,
            'action' => 'reject',
            'status' => $result['status'],
        ]);
    }
}