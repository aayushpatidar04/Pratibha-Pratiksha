<?php

namespace App\Services;

use App\Models\LeaveRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Throwable;

class LeaveParentApprovalService
{
    public function send(LeaveRequest $leave): bool
    {
        $leave->loadMissing('resident');

        if (!$leave->resident) {
            Log::warning('Leave approval has no resident.', [
                'leave_id' => $leave->id,
            ]);

            return false;
        }

        $parentPhone = $leave->resident->father_phone
            ?: $leave->resident->mother_phone;

        if (!$parentPhone) {
            Log::warning('No parent phone found for leave approval.', [
                'leave_id' => $leave->id,
                'resident_id' => $leave->resident_id,
            ]);

            return false;
        }

        $provider = config('services.meta_whatsapp.provider', 'meta');

        if ($provider === 'meta') {
            return $this->sendUsingMeta($leave, $parentPhone);
        }

        Log::error('Unsupported WhatsApp provider.', [
            'provider' => $provider,
            'leave_id' => $leave->id,
        ]);

        return false;
    }

    private function sendUsingMeta(
        LeaveRequest $leave,
        string $parentPhone
    ): bool {
        $templateKey = 'leave_parent_approval';

        $template = $this->getTemplateConfig($templateKey);

        if (!$template) {
            Log::error('Meta WhatsApp template not configured.', [
                'template_key' => $templateKey,
                'leave_id' => $leave->id,
            ]);

            return false;
        }

        $graphUrl = rtrim(
            (string) config('services.meta_whatsapp.graph_url'),
            '/'
        );

        $version = config(
            'services.meta_whatsapp.graph_api_version'
        );

        $phoneNumberId = config(
            'services.meta_whatsapp.phone_number_id'
        );

        $accessToken = config(
            'services.meta_whatsapp.access_token'
        );

        $templateName = $template['name'];
        $language = $template['language'];

        if (
            !$version ||
            !$phoneNumberId ||
            !$accessToken ||
            !$templateName
        ) {
            Log::error('Meta WhatsApp configuration is incomplete.', [
                'template_key' => $templateKey,
                'leave_id' => $leave->id,
                'missing' => array_filter([
                    'graph_api_version' => $version,
                    'phone_number_id' => $phoneNumberId,
                    'access_token' => filled($accessToken) ? true : false,
                    'template_name' => $templateName,
                ]),
            ]);

            return false;
        }

        $token = $leave->parent_approval_token;

        if (!$token) {
            Log::error('Leave request has no parent approval token.', [
                'leave_id' => $leave->id,
            ]);

            return false;
        }

        $approveUrl = URL::signedRoute(
            'leave.parent.direct-approve',
            ['token' => $token],
            now()->addDays(7)
        );

        $rejectUrl = URL::signedRoute(
            'leave.parent.direct-reject',
            ['token' => $token],
            now()->addDays(7)
        );

        // Meta URL buttons append a dynamic suffix to a fixed base URL
        // (e.g. https://pratibha-pratiksha.intouchsoftwaresolution.in/{{1}}).
        // Send path + query only so the base URL is not duplicated.
        $approveSuffix = $this->pathOnly($approveUrl);
        $rejectSuffix = $this->pathOnly($rejectUrl);

        \Log::info($approveSuffix);
        \Log::info($rejectSuffix);
        $resident = $leave->resident;

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->normalisePhone($parentPhone),
            'type' => 'template',

            'template' => [
                'name' => $templateName,

                'language' => [
                    'code' => $language,
                ],

                'components' => [
                    [
                        'type' => 'body',

                        'parameters' => [
                            [
                                'type' => 'text',
                                'text' => (string) $resident->full_name,
                            ],
                            [
                                'type' => 'text',
                                'text' => (string) $leave->leave_type_label,
                            ],
                            [
                                'type' => 'text',
                                'text' => $leave->from_date->format('d-m-Y'),
                            ],
                            [
                                'type' => 'text',
                                'text' => $leave->to_date->format('d-m-Y'),
                            ],
                            [
                                'type' => 'text',
                                'text' => $leave->destination ?: '-',
                            ],
                            [
                                'type' => 'text',
                                'text' => $leave->reason,
                            ],
                        ],
                    ],

                    [
                        'type' => 'button',
                        'sub_type' => 'url',
                        'index' => '0',

                        'parameters' => [
                            [
                                'type' => 'text',
                                'text' => $approveSuffix,
                            ],
                        ],
                    ],

                    [
                        'type' => 'button',
                        'sub_type' => 'url',
                        'index' => '1',

                        'parameters' => [
                            [
                                'type' => 'text',
                                'text' => $rejectSuffix,
                            ],
                        ],
                    ],
                ],
            ],
        ];

        try {
            $response = Http::withToken($accessToken)
                ->acceptJson()
                ->asJson()
                ->timeout(20)
                ->post(
                    "{$graphUrl}/{$version}/{$phoneNumberId}/messages",
                    $payload
                );

            if (
                !$response->successful() ||
                !data_get($response->json(), 'messages.0.id')
            ) {
                Log::error('Meta leave approval message failed.', [
                    'leave_id' => $leave->id,
                    'template_key' => $templateKey,
                    'template_name' => $templateName,
                    'http_status' => $response->status(),
                    'meta_error' => $response->json('error'),
                ]);

                return false;
            }

            $leave->forceFill([
                'parent_approval_sent_at' => now(),
            ])->save();

            Log::info('Meta leave approval template accepted.', [
                'leave_id' => $leave->id,
                'template_key' => $templateKey,
                'template_name' => $templateName,
                'message_id' => data_get(
                    $response->json(),
                    'messages.0.id'
                ),
            ]);

            return true;
        } catch (Throwable $e) {
            report($e);

            Log::error('Exception sending Meta leave approval.', [
                'leave_id' => $leave->id,
                'template_key' => $templateKey,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Retrieve a WhatsApp message template definition from config by logical key.
     *
     * Templates are defined in config/services.php under
     * services.meta_whatsapp.templates so they can be managed without editing .env.
     */
    private function getTemplateConfig(string $key): ?array
    {
        $templates = config('services.meta_whatsapp.templates', []);

        return $templates[$key] ?? null;
    }

    private function normalisePhone(string $phone): string
    {
        $phone = preg_replace('/\D+/', '', $phone) ?? '';

        // Assumes Indian mobile numbers when the stored number is 10 digits.
        if (strlen($phone) === 10) {
            $phone = '91' . $phone;
        }

        return $phone;
    }

    /**
     * Return only the path + query of a URL (no scheme/host) so Meta can
     * append it to the template's fixed base URL, e.g.
     * https://pratibha-pratiksha.intouchsoftwaresolution.in/{{1}}.
     */
    private function pathOnly(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH) ?: '/';
        $query = parse_url($url, PHP_URL_QUERY);

        return $query ? $path . '?' . $query : $path;
    }

    /*
    private function sendUsingBaileys(
        LeaveRequest $leave,
        string $parentPhone
    ): bool {
        // Implement only after your Baileys gateway endpoint and
        // request/response format are available.
        return false;
    }
    */
}