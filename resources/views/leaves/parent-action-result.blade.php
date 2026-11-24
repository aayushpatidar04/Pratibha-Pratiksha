<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leave Approval Response</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 px-4 py-10 flex items-center justify-center">
    <main class="mx-auto max-w-md w-full">
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl text-center p-8">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full mb-4 @if($status === 'updated') @if($action === 'approve') bg-green-100 text-green-600 @else bg-red-100 text-red-600 @endif @else bg-blue-100 text-blue-600 @endif">
                @if($status === 'updated')
                    @if($action === 'approve')
                        <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    @else
                        <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    @endif
                @else
                    <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                @endif
            </div>

            <h1 class="text-2xl font-bold text-slate-900 mb-2">
                @if($status === 'updated')
                    @if($action === 'approve')
                        Leave Approved Successfully!
                    @else
                        Leave Request Rejected
                    @endif
                @elseif($status === 'already_reviewed')
                    Already Reviewed
                @else
                    Request Unavailable
                @endif
            </h1>

            <p class="text-sm text-slate-600 mb-6">
                @if($status === 'updated')
                    @if($action === 'approve')
                        You have successfully approved the leave request for <strong>{{ trim($leave->resident->first_name . ' ' . $leave->resident->last_name) }}</strong>. It is now forwarded for hostel admin review.
                    @else
                        You have rejected the leave request for <strong>{{ trim($leave->resident->first_name . ' ' . $leave->resident->last_name) }}</strong>.
                    @endif
                @elseif($status === 'already_reviewed')
                    This leave request has already been reviewed previously.
                @else
                    This leave request is no longer available.
                @endif
            </p>

            <div class="rounded-xl bg-slate-50 p-4 text-left text-xs text-slate-600 space-y-1 mb-6">
                <p><strong>Resident:</strong> {{ trim($leave->resident->first_name . ' ' . $leave->resident->last_name) }} ({{ $leave->resident->resident_code }})</p>
                <p><strong>Leave Type:</strong> {{ $leave->leave_type_label }}</p>
                <p><strong>Duration:</strong> {{ $leave->from_date->format('d-m-Y') }} to {{ $leave->to_date->format('d-m-Y') }} ({{ $leave->total_days }} days)</p>
                <p><strong>Destination:</strong> {{ $leave->destination ?: 'Not provided' }}</p>
            </div>

            <p class="text-xs text-slate-400">Pratibha Pratiksha Hostel Management System</p>
        </section>
    </main>
</body>
</html>
