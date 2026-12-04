<?php

namespace App\Services;

use App\Events\NotificationCreated;
use App\Models\DeviceToken;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    public function __construct(protected FcmService $fcm)
    {
    }

    /**
     * Create a notification, attach recipients, and broadcast to each.
     *
     * @param array $data  ['title','body','type','payload','action_url','action_label','created_by']
     * @param array|int $recipients User ID or array of user IDs
     * @param Model|null $actionable Optional related model (polymorphic)
     */
    public function send(array $data, $recipients, $actionable = null): Notification
    {
        $userIds = is_array($recipients) ? $recipients : [$recipients];

        $notification = DB::transaction(function () use ($data, $userIds, $actionable) {
            if ($actionable) {
                $data['actionable_type'] = get_class($actionable);
                $data['actionable_id'] = $actionable->id;
            }

            $notification = Notification::create($data);
            $notification->addRecipients($userIds);

            return $notification;
        });

        foreach ($userIds as $userId) {
            broadcast(new NotificationCreated($notification, $userId));
        }

        $notification->markAsSent();

        // Deliver a native/web push to every recipient's registered devices.
        $this->pushToDevices($notification, $userIds);

        return $notification;
    }

    /**
     * Fan the notification out to FCM device tokens. `action_url` is included
     * so tapping the push deep-links to the correct page in the app/WebView.
     */
    protected function pushToDevices(Notification $notification, array $userIds): void
    {
        try {
            $tokens = DeviceToken::query()
                ->whereIn('user_id', $userIds)
                ->pluck('token')
                ->all();

            if (empty($tokens)) {
                return;
            }

            $this->fcm->send(
                $tokens,
                [
                    'title' => $notification->title,
                    'body' => $notification->body,
                ],
                [
                    'action_url' => $notification->action_url ?? '',
                    'notification_id' => (string) $notification->id,
                    'type' => $notification->type ?? 'general',
                ]
            );
        } catch (\Throwable $e) {
            Log::warning('[NotificationService] FCM push skipped: ' . $e->getMessage());
        }
    }

    public function recipientsForModule(string $module): array
    {
        return User::query()
            ->where('role', 'super_admin')
            ->orWhereJsonContains("permissions->{$module}", 'view')
            ->pluck('id')
            ->all();
    }
}