<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Config;
use App\Models\Source;
use App\Services\ConfigService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ConfigController extends Controller
{
    public function index(Request $request): Response
    {
        $user = Auth::user();
        $userId = (int) $user->id;
        $isAdmin = $user->isAdmin();

        $search = (string) $request->query('search', '');

        $baseQuery = Config::query()->when(! $isAdmin, fn ($q) => $q->where('user_id', $userId));
        $summaryStats = [
            'total' => (clone $baseQuery)->count(),
            'normalize_case_count' => (clone $baseQuery)->where('normalize_case', true)->count(),
            'normalize_trim_count' => (clone $baseQuery)->where('normalize_trim', true)->count(),
        ];

        $configs = (clone $baseQuery)
            ->when($isAdmin, fn ($q) => $q->with('user:id,name,email'))
            ->when($search !== '', function ($q) use ($search, $isAdmin) {
                $q->where(function ($nested) use ($search, $isAdmin) {
                    $nested->where('name', 'like', '%'.$search.'%');
                    if ($isAdmin) {
                        $nested->orWhereHas('user', fn ($uq) => $uq->where('email', 'like', '%'.$search.'%'));
                    }
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Config $c) => [
                'id' => $c->id,
                'user_id' => $c->user_id,
                'name' => $c->name,
                'key_columns' => $c->key_columns ?? [],
                'normalize_case' => (bool) $c->normalize_case,
                'normalize_trim' => (bool) $c->normalize_trim,
                'created_at' => $c->created_at?->toIso8601String(),
                'user' => $isAdmin && $c->user ? [
                    'id' => $c->user->id,
                    'name' => $c->user->name,
                    'email' => $c->user->email,
                ] : null,
            ]);

        $sources = Source::query()
            ->when(! $isAdmin, fn ($q) => $q->where('user_id', $userId))
            ->when($isAdmin, fn ($q) => $q->with('user:id,name,email'))
            ->latest()
            ->get(['id', 'user_id', 'name', 'columns'])
            ->map(fn (Source $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'columns' => $s->columns ?? [],
                'user' => $isAdmin && $s->user ? [
                    'id' => $s->user->id,
                    'name' => $s->user->name,
                    'email' => $s->user->email,
                ] : null,
            ]);

        return Inertia::render('Configs/Index', [
            'configs' => $configs,
            'sources' => $sources,
            'filters' => [
                'search' => $search,
            ],
            'summaryStats' => $summaryStats,
        ]);
    }

    public function store(Request $request, ConfigService $configService): RedirectResponse
    {
        $payload = $this->validatePayload($request);

        $configService->store(Auth::user(), $payload);

        return back()->with('success', 'Konfigurasi berhasil dibuat.');
    }

    public function update(Request $request, Config $config, ConfigService $configService): RedirectResponse
    {
        $this->ensureOwnerOrAdmin($config->user_id);

        $payload = $this->validatePayload($request);

        $configService->update($config, $payload);

        return back()->with('success', 'Konfigurasi diperbarui.');
    }

    public function destroy(Config $config, ConfigService $configService): RedirectResponse
    {
        $this->ensureOwnerOrAdmin($config->user_id);

        $configService->destroy($config);

        return back()->with('success', 'Konfigurasi dihapus.');
    }

    /**
     * @return array{name: string, key_columns: array<int, string>, normalize_case: bool, normalize_trim: bool}
     */
    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'key_columns_input' => ['required', 'string'],
            'normalize_case' => ['boolean'],
            'normalize_trim' => ['boolean'],
        ]);

        $columns = array_values(array_unique(array_filter(
            array_map('trim', explode(',', $validated['key_columns_input'])),
        )));

        if (count($columns) === 0) {
            throw ValidationException::withMessages([
                'key_columns_input' => 'Minimal satu kolom kunci harus diisi.',
            ]);
        }

        return [
            'name' => $validated['name'],
            'key_columns' => $columns,
            'normalize_case' => (bool) ($validated['normalize_case'] ?? true),
            'normalize_trim' => (bool) ($validated['normalize_trim'] ?? true),
        ];
    }

    private function ensureOwnerOrAdmin(int $ownerId): void
    {
        $user = Auth::user();
        if ($ownerId !== $user->id && ! $user->isAdmin()) {
            abort(404);
        }
    }
}
