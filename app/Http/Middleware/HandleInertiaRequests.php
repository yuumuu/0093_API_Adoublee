<?php

namespace App\Http\Middleware;

use App\Models\Analysis;
use Illuminate\Http\Request;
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
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name', 'Adoublee'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'is_active' => (bool) $user->is_active,
                    'is_admin' => $user->isAdmin(),
                    'initials' => $user->initials(),
                    'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                ] : null,
            ],
            'notifications' => fn () => $user ? $this->buildNotifications($user->id) : [
                'active_count' => 0,
                'recent' => [],
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'status' => fn () => $request->session()->get('status'),
                'createdShareUrl' => fn () => $request->session()->get('createdShareUrl'),
            ],
        ];
    }

    /**
     * @return array{active_count: int, recent: array<int, array<string, mixed>>}
     */
    private function buildNotifications(int $userId): array
    {
        $activeCount = Analysis::where('user_id', $userId)
            ->visible()
            ->where(function ($q) {
                $q->whereIn('status', ['queued', 'processing'])
                    ->orWhere(function ($q2) {
                        $q2->where('status', 'done')
                            ->where('ai_status', 'pending');
                    })
                    ->orWhere(function ($q2) {
                        $q2->where('status', 'done')
                            ->whereIn('ai_status', ['failed', 'quota_exceeded'])
                            ->where('updated_at', '>=', now()->subDay());
                    })
                    ->orWhere(function ($q2) {
                        $q2->where('status', 'failed')
                            ->where('updated_at', '>=', now()->subDay());
                    });
            })
            ->count();

        $recent = Analysis::where('user_id', $userId)
            ->visible()
            ->with(['source:id,name', 'report:id,analysis_id'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Analysis $a) => [
                'id' => $a->id,
                'label' => $a->label,
                'status' => $a->status,
                'ai_status' => $a->ai_status ?? 'pending',
                'source_name' => $a->source?->name,
                'report_id' => $a->report?->id,
                'created_at' => $a->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return [
            'active_count' => $activeCount,
            'recent' => $recent,
        ];
    }
}
