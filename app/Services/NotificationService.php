<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\NotificationPreference;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    public function send(
        User $user,
        string $type,
        string $title,
        string $body,
        $notifiable = null,
        ?string $actionUrl = null,
        array $data = []
    ): ?Notification {
        // Create notification record
        $notification = Notification::create([
            'user_id' => $user->id,
            'notifiable_id' => $notifiable?->id,
            'notifiable_type' => $notifiable ? get_class($notifiable) : null,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'action_url' => $actionUrl,
            'data' => $data,
        ]);

        // Get user's notification preferences
        $preference = NotificationPreference::where('user_id', $user->id)
            ->where('notification_type', $type)
            ->first();

        // Send via enabled channels
        if (!$preference || $preference->isEnabledFor('push')) {
            $this->sendPushNotification($user, $notification);
        }

        if (!$preference || $preference->isEnabledFor('email')) {
            $this->sendEmailNotification($user, $notification);
        }

        if (!$preference || $preference->isEnabledFor('sms')) {
            $this->sendSmsNotification($user, $notification);
        }

        $notification->update(['sent_at' => now()]);

        return $notification;
    }

    private function sendPushNotification(User $user, Notification $notification): void
    {
        try {
            // Get all active user sessions (multi-device support)
            $sessions = $user->sessions()->scopeActive()->get();

            foreach ($sessions as $session) {
                if (!$session->fcm_token) {
                    continue;
                }

                $this->sendFcmMessage($session->fcm_token, $notification);
            }

        } catch (\Exception $e) {
            Log::error('Push notification failed', [
                'user_id' => $user->id,
                'notification_id' => $notification->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function sendFcmMessage(string $fcmToken, Notification $notification): void
    {
        $serverKey = config('services.firebase.server_key');

        Http::withHeaders([
            'Authorization' => 'key=' . $serverKey,
            'Content-Type' => 'application/json',
        ])->post('https://fcm.googleapis.com/fcm/send', [
            'to' => $fcmToken,
            'notification' => [
                'title' => $notification->title,
                'body' => $notification->body,
                'sound' => 'default',
                'click_action' => $notification->action_url,
            ],
            'data' => array_merge($notification->data ?? [], [
                'notification_id' => $notification->id,
                'type' => $notification->type,
            ]),
        ]);
    }

    private function sendEmailNotification(User $user, Notification $notification): void
    {
        try {
            Mail::to($user->email)->send(
                new \App\Mail\NotificationMail($notification)
            );

        } catch (\Exception $e) {
            Log::error('Email notification failed', [
                'user_id' => $user->id,
                'notification_id' => $notification->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function sendSmsNotification(User $user, Notification $notification): void
    {
        try {
            // SMS gateway integration (Dialog, Mobitel, etc.)
            $smsGatewayUrl = config('services.sms.gateway_url');
            $apiKey = config('services.sms.api_key');

            Http::post($smsGatewayUrl, [
                'api_key' => $apiKey,
                'to' => $user->phone,
                'message' => "{$notification->title}\n{$notification->body}",
            ]);

        } catch (\Exception $e) {
            Log::error('SMS notification failed', [
                'user_id' => $user->id,
                'notification_id' => $notification->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function sendBulk(array $userIds, string $type, string $title, string $body): void
    {
        $users = User::whereIn('id', $userIds)->get();

        foreach ($users as $user) {
            $this->send($user, $type, $title, $body);
        }
    }
}
