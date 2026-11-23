<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Services\LeaveWorkflowNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class MetaWhatsAppWebhookController extends Controller
{
    public function verify(Request $request)
    {
        $mode = $request->query('hub.mode');
        $token = $request->query('hub.verify_token');
        $challenge = $request->query('hub.challenge');

        $expectedToken = (string) config(
            'services.meta_whatsapp.verify_token'
        );

        if (
            $mode === 'subscribe' &&
            $expectedToken !== '' &&
            is_string($token) &&
            hash_equals($expectedToken, $token) &&
            is_string($challenge)
        ) {
            return response($challenge, 200)
                ->header('Content-Type', 'text/plain');
        }

        return response('Webhook verification failed.', 403);
    }

    public function handle(Request $request): JsonResponse
    {
        if (!$this->hasValidMetaSignature($request)) {
            Log::warning('Rejected Meta WhatsApp webhook: invalid signature.');

            return response()->json([
                'message' => 'Invalid webhook signature.',
            ], 403);
        }

        try {
            $entries = $request->input('entry', []);

            foreach ($entries as $entry) {
                foreach (($entry['changes'] ?? []) as $change) {
                    if (($change['field'] ?? null) !== 'messages') {
                        continue;
                    }

                    $value = $change['value'] ?? [];

                    foreach (($value['messages'] ?? []) as $message) {
                        $this->processIncomingMessage($message);
                    }
                }
            }

            // Meta expects a successful response after processing the event.
            return response()->json(['status' => 'ok']);
        } catch (Throwable $e) {
            report($e);

            Log::error('Meta WhatsApp webhook processing failed.', [
                'error' => $e->getMessage(),
            ]);

            // A non-2xx response allows Meta to retry the webhook.
            return response()->json([
                'message' => 'Webhook processing failed.',
            ], 500);
        }
    }

    private function hasValidMetaSignature(Request $request): bool
    {
        $appSecret = (string) config(
            'services.meta_whatsapp.app_secret'
        );

        $signature = (string) $request->header(
            'X-Hub-Signature-256',
            ''
        );

        if ($appSecret === '' || $signature === '') {
            return false;
        }

        $expected = 'sha256=' . hash_hmac(
            'sha256',
            $request->getContent(),
            $appSecret
        );

        return hash_equals($expected, $signature);
    }

    private function processIncomingMessage(array $message): void
    {
        // Quick-reply buttons on a template arrive as message type "button".
        if (($message['type'] ?? null) !== 'button') {
            return;
        }

        $payload = data_get($message, 'button.payload');
        $sender = $message['from'] ?? null;

        if (!is_string($payload) || !is_string($sender)) {
            return;
        }

        $parts = explode('|', $payload, 2);

        if (count($parts) !== 2) {
            return;
        }

        [$action, $token] = $parts;

        $decision = match ($action) {
            'LEAVE_APPROVE' => 'approve',
            'LEAVE_REJECT' => 'reject',
            default => null,
        };

        if (!$decision || $token === '') {
            return;
        }

        $result = DB::transaction(function () use (
            $token,
            $sender,
            $decision
        ) {
            $leave = LeaveRequest::query()
                ->with('resident')
                ->where('parent_approval_token', $token)
                ->lockForUpdate()
                ->first();

            if (!$leave || !$leave->resident) {
                return ['status' => 'not_found'];
            }

            // Accept a response only from the registered parent phone.
            $parentPhones = array_filter([
                $leave->resident->father_phone,
                $leave->resident->mother_phone,
            ]);

            $allowedPhones = array_map(
                fn ($phone) => $this->normalisePhone((string) $phone),
                $parentPhones
            );

            if (!in_array($sender, $allowedPhones, true)) {
                Log::warning('Parent leave response from an unregistered number.', [
                    'leave_id' => $leave->id,
                ]);

                return ['status' => 'invalid_sender'];
            }

            // Reject responses after the seven-day approval window.
            if (
                !$leave->parent_approval_sent_at ||
                now()->greaterThan(
                    $leave->parent_approval_sent_at->copy()->addDays(7)
                )
            ) {
                return ['status' => 'expired'];
            }

            // Prevent duplicate clicks and stale responses.
            if (
                $leave->parent_approval_status !== 'pending' ||
                $leave->final_status !== 'parent_approval_pending'
            ) {
                return ['status' => 'already_reviewed'];
            }

            if (in_array($leave->final_status, [
                'cancelled',
                'expired',
            ], true)) {
                return ['status' => 'unavailable'];
            }

            if ($decision === 'approve') {
                $leave->markParentApproved();
            } else {
                $leave->markParentRejected();
            }

            return [
                'status' => 'updated',
                'leave_id' => $leave->id,
                'decision' => $decision,
            ];
        });

        if (($result['status'] ?? null) !== 'updated') {
            Log::info('Parent leave response not applied.', [
                'status' => $result['status'] ?? 'unknown',
            ]);

            return;
        }

        $leave = LeaveRequest::with('resident')->find(
            $result['leave_id']
        );

        if ($leave) {
            app(LeaveWorkflowNotificationService::class)
                ->notifyStaffOfParentDecision($leave);
        }

        Log::info('Parent leave response processed.', [
            'leave_id' => $result['leave_id'],
            'decision' => $result['decision'],
        ]);
    }

    private function normalisePhone(string $phone): string
    {
        $phone = preg_replace('/\D+/', '', $phone) ?? '';

        if (strlen($phone) === 10) {
            $phone = '91' . $phone;
        }

        return $phone;
    }
}