<?php

namespace App\Http\Middleware;

use App\Models\Lms\LmsNotification;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user()?->loadMissing(['role', 'trainee', 'instructor']);
        $unreadLmsNotifications = ($user && Schema::hasTable('lms_notifications'))
            ? LmsNotification::where('user_id', $user->id)->where('is_read', false)->count()
            : 0;

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'status' => $user->status,
                    'phone' => $user->phone,
                    'role' => $user->role?->slug,
                    'role_label' => $user->role?->name,
                    'trainee_id' => $user->trainee?->id,
                    'trainee_code' => $user->trainee?->trainee_code,
                    'instructor_id' => $user->instructor?->id,
                    'staff_code' => $user->instructor?->staff_code,
                ] : null,
            ],
            'lmsUnreadNotifications' => $unreadLmsNotifications,
            'appConfig' => [
                'institution_name' => SystemSetting::getValue('institution_name', 'Greg & Co. ICT Hub'),
                'application_title' => SystemSetting::getValue('application_title', 'GREG & CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR'),
                'default_competency_threshold' => (int) SystemSetting::getValue('default_competency_threshold', 75),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'status' => fn () => $request->session()->get('status'),
            ],
        ];
    }
}
