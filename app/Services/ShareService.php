<?php

namespace App\Services;

use App\Http\Support\ApiProblem;
use App\Models\Report;
use App\Models\Share;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ShareService
{
    public function index(User $user, array $filters): Builder
    {
        $query = Share::query()->with('report');
        if (! $user->isAdmin()) {
            $query->where('user_id', $user->id);
        }

        if (! empty($filters['search'])) {
            $query->whereHas('report', fn ($q) => $q->where('title', 'like', '%'.$filters['search'].'%'));
        }
        if (! empty($filters['status'])) {
            $query->where(function ($q) use ($filters) {
                $now = now();
                foreach (explode(',', $filters['status']) as $status) {
                    $status = trim($status);
                    if ($status === 'active') {
                        $q->orWhere(function ($q2) use ($now) {
                            $q2->whereNull('revoked_at')->where('expires_at', '>', $now);
                        });
                    } elseif ($status === 'expired') {
                        $q->orWhere('expires_at', '<=', $now);
                    } elseif ($status === 'revoked') {
                        $q->orWhereNotNull('revoked_at');
                    }
                }
            });
        }

        return $query->latest();
    }

    public function store(User $user, array $data): array
    {
        Gate::authorize('create', Share::class);

        $report = Report::where('user_id', $user->id)->findOrFail($data['report_id']);

        $token = (string) Str::random(64);
        $tokenHash = hash('sha256', $token);
        $expiresAt = now()->addDays((int) $data['expires_in_days']);

        $share = DB::transaction(function () use ($user, $report, $tokenHash, $expiresAt) {
            return Share::create([
                'user_id' => $user->id,
                'report_id' => $report->id,
                'token_hash' => $tokenHash,
                'expires_at' => $expiresAt,
                'revoked_at' => null,
            ]);
        });

        $url = config('app.url').'/api/v1/public/shares/'.$token;

        return [
            'share' => $share->fresh(),
            'token' => $token, // dikembalikan SEKALI, plain
            'url' => $url,
        ];
    }

    public function show(User $user, Share $share): Share
    {
        return $share->load('report');
    }

    public function update(Share $share, array $data): Share
    {
        $share->update([
            'expires_at' => now()->addDays((int) $data['expires_in_days']),
        ]);

        return $share->fresh();
    }

    public function revoke(Share $share): Share
    {
        $share->update(['revoked_at' => now()]);

        return $share->fresh();
    }

    /**
     * Publik: ambil data berbagi berdasarkan token (plain).
     * Jika tidak ada / kedaluwarsa / dicabut → 404 SHARE_NOT_AVAILABLE yang identik.
     *
     * @throws HttpResponseException
     */
    public function publicShow(string $token): array
    {
        $share = $this->resolveActivePublicShare($token);
        $report = $share->report;
        $groups = $report->groups()->orderBy('id')->limit((int) config('adoublee.max_share_groups', 500))->get();

        return [
            'title' => $report->title,
            'summary' => $report->summary,
            'ai_generated' => $report->summary !== null && $report->summary !== '',
            'duplicate_group_count' => $report->duplicate_group_count,
            'affected_row_count' => $report->affected_row_count,
            'groups' => $groups->map(fn ($g) => [
                'key_value' => $g->key_value,
                'row_numbers' => $g->row_numbers,
                'row_count' => $g->row_count,
                'match_type' => $g->match_type ?? 'exact',
                'reason' => $g->reason,
            ])->values(),
            'notes' => $report->notes,
        ];
    }

    /**
     * Publik: pagination kelompok duplikat (maks 50 item/halaman sesuai SRS REQ-TMU-04).
     *
     * @throws HttpResponseException
     */
    public function publicGroups(string $token, int $perPage): CursorPaginator
    {
        $share = $this->resolveActivePublicShare($token);

        return $share->report->groups()->orderBy('id')->cursorPaginate($perPage);
    }

    protected function resolveActivePublicShare(string $token): Share
    {
        $tokenHash = hash('sha256', $token);
        $share = Share::where('token_hash', $tokenHash)->with('report')->first();

        if (! $share || ! $share->isActive()) {
            throw new HttpResponseException(
                ApiProblem::respond(
                    404,
                    'Not found',
                    'Tautan tidak tersedia.',
                    'https://adoublee.api/problems/share-not-available',
                    code: 'SHARE_NOT_AVAILABLE',
                )
            );
        }

        return $share;
    }
}
