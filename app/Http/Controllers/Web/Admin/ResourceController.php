<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Analysis;
use App\Models\Report;
use App\Models\Share;
use App\Models\Source;
use App\Services\ShareService;
use App\Services\SourceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ResourceController extends Controller
{
    public function index(Request $request): Response
    {
        $tab = (string) $request->query('tab', 'sources');
        if (! in_array($tab, ['sources', 'analyses', 'reports', 'shares'], true)) {
            $tab = 'sources';
        }

        $items = match ($tab) {
            'sources' => Source::with('user:id,email')->latest()->paginate(12)->withQueryString()->through(fn (Source $s) => [
                'id' => $s->id,
                'owner' => $s->user?->email ?? '-',
                'title' => $s->name,
                'meta' => $s->type.' · '.number_format($s->row_count).' baris',
                'status' => $s->status,
                'can_revoke' => false,
                'created_at' => $s->created_at?->toIso8601String(),
            ]),
            'analyses' => Analysis::with('user:id,email')->latest()->paginate(12)->withQueryString()->through(fn (Analysis $a) => [
                'id' => $a->id,
                'owner' => $a->user?->email ?? '-',
                'title' => $a->label,
                'meta' => 'Source #'.($a->source_id ?? '-').' · Config #'.($a->config_id ?? '-'),
                'status' => $a->status,
                'can_revoke' => false,
                'created_at' => $a->created_at?->toIso8601String(),
            ]),
            'reports' => Report::with('user:id,email')->latest()->paginate(12)->withQueryString()->through(fn (Report $r) => [
                'id' => $r->id,
                'owner' => $r->user?->email ?? '-',
                'title' => $r->title,
                'meta' => number_format($r->duplicate_group_count).' grup · '.number_format($r->affected_row_count).' baris',
                'status' => $r->ai_model ?: 'tanpa ai',
                'can_revoke' => false,
                'created_at' => $r->created_at?->toIso8601String(),
            ]),
            'shares' => Share::with(['user:id,email', 'report:id,title'])->latest()->paginate(12)->withQueryString()->through(fn (Share $sh) => [
                'id' => $sh->id,
                'owner' => $sh->user?->email ?? '-',
                'title' => $sh->report?->title ?? 'Report #'.$sh->report_id,
                'meta' => 'Kedaluwarsa '.($sh->expires_at?->format('d M Y H:i') ?? '-'),
                'status' => $sh->isRevoked() ? 'revoked' : ($sh->isExpired() ? 'expired' : 'active'),
                'can_revoke' => $sh->isActive(),
                'created_at' => $sh->created_at?->toIso8601String(),
            ]),
        };

        return Inertia::render('Admin/Resources', [
            'tab' => $tab,
            'items' => $items,
        ]);
    }

    public function revokeShare(Share $share, ShareService $shareService): RedirectResponse
    {
        $shareService->revoke($share);

        return back()->with('success', 'Tautan berbagi dicabut.');
    }

    public function destroy(string $tab, int $id, SourceService $sourceService): RedirectResponse
    {
        try {
            match ($tab) {
                'sources' => $sourceService->destroy(Source::findOrFail($id)),
                'analyses' => Analysis::findOrFail($id)->delete(),
                'reports' => Report::findOrFail($id)->delete(),
                'shares' => Share::findOrFail($id)->delete(),
                default => abort(404),
            };
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Item berhasil dihapus.');
    }
}
