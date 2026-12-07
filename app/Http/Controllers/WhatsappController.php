<?php

namespace App\Http\Controllers;

use App\Models\Resident;
use App\Models\WhatsappMessage;
use App\Models\WhatsappSetting;
use App\Services\WhatsappService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class WhatsappController extends Controller
{
    public function __construct(
        private WhatsappService $whatsapp
    ) {}

    public function index(): Response
    {
        return Inertia::render('Whatsapp/Index', [
            'recentMessages' => WhatsappMessage::orderByDesc('sent_at')->limit(20)->get(),
            'setting' => WhatsappSetting::where('is_active', true)->first(),
            'metaTemplate' => $this->metaTemplateConfig(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'recipient_type' => 'required|in:individual,all_residents,all_parents',
            'recipient_phone' => 'nullable|string|max:20',
            'content' => 'required|string',
        ]);

        if ($validated['recipient_type'] === 'individual') {
            $phone = $validated['recipient_phone'] ?? '';

            $sent = $phone !== '' && $this->whatsapp->sendText($phone, $validated['content']);

            WhatsappMessage::create([
                'recipient_type' => 'resident',
                'recipient_phone' => $phone,
                'message_type' => 'text',
                'content' => $validated['content'],
                'status' => $sent ? 'sent' : 'failed',
                'failed_reason' => $sent ? null : 'Gateway send failed.',
                'sent_at' => $sent ? now() : null,
                'created_by' => $request->user()?->id,
            ]);

            return back()->with(
                $sent ? 'success' : 'error',
                $sent ? 'Message sent successfully.' : 'Message could not be sent. Please check the gateway configuration.'
            );
        }

        $isParents = $validated['recipient_type'] === 'all_parents';
        $residents = Resident::where('status', 'active')->get();

        $sentCount = 0;
        foreach ($residents as $resident) {
            $phone = $isParents
                ? ($resident->father_phone ?? $resident->mother_phone ?? '')
                : ($resident->whatsapp_number ?? '');

            if ($phone === '') {
                continue;
            }

            $sent = $this->whatsapp->sendText($phone, $validated['content']);

            WhatsappMessage::create([
                'recipient_type' => $isParents ? 'parent' : 'resident',
                'recipient_id' => $resident->id,
                'recipient_phone' => $phone,
                'message_type' => 'text',
                'content' => $validated['content'],
                'status' => $sent ? 'sent' : 'failed',
                'failed_reason' => $sent ? null : 'Gateway send failed.',
                'sent_at' => $sent ? now() : null,
                'created_by' => $request->user()?->id,
            ]);

            if ($sent) {
                $sentCount++;
            }
        }

        return back()->with(
            $sentCount > 0 ? 'success' : 'error',
            $sentCount > 0
                ? "Sent {$sentCount} of " . count($residents) . ' messages.'
                : 'No messages could be sent. Please check the gateway configuration.'
        );
    }

    /**
     * Meta WhatsApp template configuration surfaced to admins so they can
     * create the matching template in Meta WhatsApp Manager.
     *
     * Templates are defined in config/services.php under
     * services.meta_whatsapp.templates so they can be managed without editing .env.
     */
    private function metaTemplateConfig(): array
    {
        $baseUrl = rtrim(
            (string) config('services.meta_whatsapp.base_url', config('app.url')),
            '/'
        );

        $template = config(
            'services.meta_whatsapp.templates.leave_parent_approval',
            []
        );

        return [
            'provider' => config('services.meta_whatsapp.provider', 'meta'),
            'template_name' => $template['name'] ?? 'resident_leave_parent_approval',
            'template_language' => $template['language'] ?? 'hi',
            'category' => $template['category'] ?? 'Utility',
            'base_url' => $baseUrl,
            'button_url_input' => str_replace(
                '{{base_url}}',
                $baseUrl,
                $template['button_url_input'] ?? $baseUrl . '/{{1}}'
            ),
            'approve_route' => '/leave-approval/{token}/approve',
            'reject_route' => '/leave-approval/{token}/reject',
        ];
    }
}