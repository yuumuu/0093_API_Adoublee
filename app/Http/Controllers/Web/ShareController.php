<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Models\Share;
use App\Services\ShareService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ShareController extends Controller
{
    public function index(Request $request): Response
    {
        $user = Auth::user();
        $userId = (int) $user->id;
        $isAdmin = $user->isAdmin();

        $statusFilter = (string) $request->query('status', '');
        $search = (string) $request->query('search', '');
        $now = now();

        $baseQuery = Share::query()->when(! $isAdmin, fn ($q) => $q->where('user_id', $userId));
        $summaryStats = [
            'total' => (clone $baseQuery)->count(),
            'active' => (clone $baseQuery)->whereNull('revoked_at')->where('expires_at', '>', $now)->count(),
            'expired' => (clone $baseQuery)->whereNull('revoked_at')->where('expires_at', '<=', $now)->count(),
            'revoked' => (clone $baseQuery)->whereNotNull('revoked_at')->count(),
        ];

        // Dropdown form buat baru tetap dibatasi milik user yang login agar sesuai kontrak ShareService::store()
        $reports = Report::where('user_id', $userId)
            ->latest()
            ->get(['id', 'title'])
            ->map(fn (Report $r) => [
                'id' => $r->id,
                'title' => $r->title,
            ]);

        $shares = (clone $baseQuery)
            ->with('report:id,title')
            ->when($isAdmin, fn ($q) => $q->with('user:id,name,email'))
            ->when($search !== '', function ($q) use ($search, $isAdmin) {
                $q->where(function ($nested) use ($search, $isAdmin) {
                    $nested->whereHas('report', fn ($rq) => $rq->where('title', 'like', '%'.$search.'%'));
                    if ($isAdmin) {
                        $nested->orWhereHas('user', fn ($uq) => $uq->where('email', 'like', '%'.$search.'%'));
                    }
                });
            })
            ->when($statusFilter === 'active', fn ($q) => $q->whereNull('revoked_at')->where('expires_at', '>', $now))
            ->when($statusFilter === 'expired', fn ($q) => $q->whereNull('revoked_at')->where('expires_at', '<=', $now))
            ->when($statusFilter === 'revoked', fn ($q) => $q->whereNotNull('revoked_at'))
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Share $s) => [
                'id' => $s->id,
                'user_id' => $s->user_id,
                'report_id' => $s->report_id,
                'expires_at' => $s->expires_at?->toIso8601String(),
                'revoked_at' => $s->revoked_at?->toIso8601String(),
                'is_active' => $s->isActive(),
                'is_revoked' => $s->isRevoked(),
                'is_expired' => $s->isExpired(),
                'created_at' => $s->created_at?->toIso8601String(),
                'user' => $isAdmin && $s->user ? [
                    'id' => $s->user->id,
                    'name' => $s->user->name,
                    'email' => $s->user->email,
                ] : null,
                'report' => $s->report ? ['id' => $s->report->id, 'title' => $s->report->title] : null,
            ]);

        return Inertia::render('Shares/Index', [
            'reports' => $reports,
            'shares' => $shares,
            'summaryStats' => $summaryStats,
            'filters' => [
                'status' => $statusFilter,
                'search' => $search,
            ],
        ]);
    }

    public function store(Request $request, ShareService $shareService): RedirectResponse
    {
        $validated = $request->validate([
            'report_id' => ['required', 'integer'],
            'expires_in_days' => ['required', 'integer', 'in:1,7,30'],
        ]);

        $result = $shareService->store(Auth::user(), [
            'report_id' => $validated['report_id'],
            'expires_in_days' => $validated['expires_in_days'],
        ]);

        $shareUrl = route('public.share', ['token' => $result['token']]);

        return back()
            ->with('createdShareUrl', $shareUrl)
            ->with('success', 'Tautan berbagi dibuat. Salin URL sebelum menutup.');
    }

    public function update(Request $request, Share $share, ShareService $shareService): RedirectResponse
    {
        $user = Auth::user();
        if ($share->user_id !== $user->id && ! $user->isAdmin()) {
            abort(404);
        }

        if ($share->isRevoked()) {
            return back()->with('error', 'Tautan yang sudah dicabut tidak dapat diperpanjang.');
        }

        $validated = $request->validate([
            'expires_in_days' => ['required', 'integer', 'in:1,7,30'],
        ]);

        $shareService->update($share, [
            'expires_in_days' => $validated['expires_in_days'],
        ]);

        return back()->with('success', 'Masa berlaku tautan diperbarui.');
    }

    public function revoke(Share $share, ShareService $shareService): RedirectResponse
    {
        $user = Auth::user();
        if ($share->user_id !== $user->id && ! $user->isAdmin()) {
            abort(404);
        }

        $shareService->revoke($share);

        return back()->with('success', 'Tautan berbagi dicabut.');
    }
}
