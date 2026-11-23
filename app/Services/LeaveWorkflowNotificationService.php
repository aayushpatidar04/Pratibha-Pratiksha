<?php

namespace App\Services;

use App\Models\LeaveRequest;
use Illuminate\Support\Facades\Log;
use Throwable;

class LeaveWorkflowNotificationService
{
    public function __construct(
        private NotificationService $notificationService
    ) {}

    public function notifyStaffOfParentDecision(
        LeaveRequest $leave
    ): void {
        $leave->loadMissing('resident');

        $approved = $leave->parent_approval_status === 'approved';

        $title = $approved
            ? 'Leave Approved by Parent'
            : 'Leave Rejected by Parent';

        $residentName = $leave->resident?->full_name
            ?? 'Unknown resident';

        $body = $approved
            ? "{$residentName}'s leave request was approved by the parent and is awaiting admin review."
            : "{$residentName}'s leave request was rejected by the parent.";

        $status = $leave->final_status;

        try {
            $this->notificationService->send(
                [
                    'title' => $title,
                    'body' => $body,
                    'type' => $approved
                        ? 'leave_parent_approved'
                        : 'leave_parent_rejected',

                    'payload' => [
                        'leave_id' => $leave->id,
                        'residentName' => $residentName,
                        'leaveType' => $leave->leave_type,
                        'reason' => $leave->reason,
                        'fromDate' => $leave->from_date?->toDateString(),
                        'toDate' => $leave->to_date?->toDateString(),
                        'status' => $status,
                    ],

                    'action_url' => '/support/leaves?final_status='
                        . urlencode($status),

                    'action_label' => 'View Leave',
                ],
                $this->notificationService->recipientsForModule('leaves'),
                $leave
            );
        } catch (Throwable $e) {
            report($e);

            Log::error('Could not notify staff about parent leave decision.', [
                'leave_id' => $leave->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}