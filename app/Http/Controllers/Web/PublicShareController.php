<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\ShareService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicShareController extends Controller
{
    public function show(Request $request, string $token, ShareService $shareService): Response
    {
        $perPage = max(1, min(50, (int) $request->query('per_page', 20)));

        $payload = $shareService->publicShow($token);
        $groupsPaginator = $shareService->publicGroups($token, $perPage);

        return Inertia::render('Public/Share', [
            'share' => [
                'title' => $payload['title'] ?? 'Laporan Duplikasi',
                'summary' => $payload['summary'] ?? null,
                'ai_generated' => (bool) ($payload['ai_generated'] ?? false),
                'duplicate_group_count' => (int) ($payload['duplicate_group_count'] ?? 0),
                'affected_row_count' => (int) ($payload['affected_row_count'] ?? 0),
                'notes' => $payload['notes'] ?? null,
            ],
            'groups' => [
                'data' => collect($groupsPaginator->items())->map(fn ($g) => [
                    'id' => $g->id,
                    'key_value' => $g->key_value,
                    'row_numbers' => $g->row_numbers ?? [],
                    'row_count' => (int) $g->row_count,
                ])->values()->all(),
                'per_page' => $groupsPaginator->perPage(),
                'next_cursor' => $groupsPaginator->nextCursor()?->encode(),
                'prev_cursor' => $groupsPaginator->previousCursor()?->encode(),
                'has_more' => $groupsPaginator->hasMorePages(),
            ],
            'token' => $token,
        ]);
    }
}
