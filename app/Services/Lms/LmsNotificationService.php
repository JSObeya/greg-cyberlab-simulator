<?php

namespace App\Services\Lms;

use App\Models\Lms\LmsNotification;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Throwable;

class LmsNotificationService
{
    /**
     * Send an in-app notification (always works offline) and optionally dispatch email
     * if administrator-configured mail notifications are enabled.
     */
    public function notify(
        User|int $recipient,
        string $category,
        string $title,
        string $body,
        ?string $actionUrl = null
    ): LmsNotification {
        $user = $recipient instanceof User ? $recipient : User::findOrFail($recipient);

        $emailSent = false;
        $emailEnabled = SystemSetting::getValue('lms_email_notifications_enabled', '0') === '1';

        if ($emailEnabled && filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            try {
                Mail::raw("{$title}\n\n{$body}".($actionUrl ? "\n\nOpen: {$actionUrl}" : ''), function ($msg) use ($user, $title): void {
                    $msg->to($user->email)->subject("[Greg & Co. Cybersecurity LMS] {$title}");
                });
                $emailSent = true;
            } catch (Throwable) {
                // Offline LAN resilience: core LMS never fails when mail/internet is unavailable
                $emailSent = false;
            }
        }

        return LmsNotification::create([
            'user_id' => $user->id,
            'category' => $category,
            'title' => $title,
            'body' => $body,
            'action_url' => $actionUrl,
            'is_read' => false,
            'email_dispatched' => $emailSent,
        ]);
    }

    /**
     * Broadcast an in-app notification to multiple user IDs.
     *
     * @param  array<int, int>  $userIds
     */
    public function notifyMany(array $userIds, string $category, string $title, string $body, ?string $actionUrl = null): int
    {
        $count = 0;
        foreach (array_unique($userIds) as $uid) {
            if ($uid > 0) {
                $this->notify($uid, $category, $title, $body, $actionUrl);
                $count++;
            }
        }

        return $count;
    }
}
