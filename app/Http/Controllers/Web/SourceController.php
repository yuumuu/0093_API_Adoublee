<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Source;
use App\Services\SourceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class SourceController extends Controller
{
    public function index(Request $request): Response
    {
        $user = Auth::user();
        $userId = (int) $user->id;
        $isAdmin = $user->isAdmin();

        $search = (string) $request->query('search', '');
        $type = (string) $request->query('type', '');

        $baseQuery = Source::query()->when(! $isAdmin, fn ($q) => $q->where('user_id', $userId));

        $sources = (clone $baseQuery)
            ->when($isAdmin, fn ($q) => $q->with('user:id,name,email'))
            ->when($search !== '', function ($q) use ($search, $isAdmin) {
                $q->where(function ($nested) use ($search, $isAdmin) {
                    $nested->where('name', 'like', '%'.$search.'%');
                    if ($isAdmin) {
                        $nested->orWhereHas('user', fn ($uq) => $uq->where('email', 'like', '%'.$search.'%'));
                    }
                });
            })
            ->when(in_array($type, ['file', 'link'], true), fn ($q) => $q->where('type', $type))
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Source $s) => [
                'id' => $s->id,
                'user_id' => $s->user_id,
                'type' => $s->type,
                'name' => $s->name,
                'original_name' => $s->original_name,
                'source_url' => $s->source_url,
                'columns' => $s->columns ?? [],
                'row_count' => (int) $s->row_count,
                'status' => $s->status,
                'created_at' => $s->created_at?->toIso8601String(),
                'user' => $isAdmin && $s->user ? [
                    'id' => $s->user->id,
                    'name' => $s->user->name,
                    'email' => $s->user->email,
                ] : null,
            ]);

        $summaryStats = [
            'total' => (clone $baseQuery)->count(),
            'file_count' => (clone $baseQuery)->where('type', 'file')->count(),
            'link_count' => (clone $baseQuery)->where('type', 'link')->count(),
            'total_rows' => (int) (clone $baseQuery)->sum('row_count'),
        ];

        return Inertia::render('Sources/Index', [
            'sources' => $sources,
            'filters' => [
                'search' => $search,
                'type' => $type,
            ],
            'summaryStats' => $summaryStats,
            'maxUploadKb' => (int) config('adoublee.max_upload_size_kb', 5120),
            'maxRows' => (int) config('adoublee.max_rows', 5000),
            'maxColumns' => (int) config('adoublee.max_columns', 30),
            'maxXlsxUncompressedMb' => (int) config('adoublee.max_xlsx_uncompressed_mb', 100),
        ]);
    }

    public function store(Request $request, SourceService $sourceService): RedirectResponse
    {
        $mode = (string) $request->input('mode', 'file');

        if ($mode === 'file') {
            $request->validate([
                'file' => ['required', 'file', 'max:'.(int) config('adoublee.max_upload_size_kb', 5120)],
            ]);
        } else {
            $request->validate([
                'source_url' => ['required', 'url'],
            ]);
        }

        try {
            $sourceService->store(
                Auth::user(),
                ['source_url' => $mode === 'link' ? $request->input('source_url') : null],
                $mode === 'file' ? $request->file('file') : null,
            );
        } catch (\Throwable $e) {
            return back()->withErrors([
                $mode === 'file' ? 'file' : 'source_url' => $e->getMessage(),
            ])->withInput();
        }

        return back()->with('success', 'Sumber data berhasil ditambahkan.');
    }

    public function update(Request $request, Source $source, SourceService $sourceService): RedirectResponse
    {
        $this->ensureOwnerOrAdmin($source->user_id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $sourceService->rename($source, $validated['name']);

        return back()->with('success', 'Nama sumber diperbarui.');
    }

    public function destroy(Source $source, SourceService $sourceService): RedirectResponse
    {
        $this->ensureOwnerOrAdmin($source->user_id);

        try {
            $sourceService->destroy($source);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Sumber berhasil dihapus.');
    }

    private function ensureOwnerOrAdmin(int $ownerId): void
    {
        $user = Auth::user();
        if ($ownerId !== $user->id && ! $user->isAdmin()) {
            abort(404);
        }
    }
}
