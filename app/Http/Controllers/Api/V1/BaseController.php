<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

abstract class BaseController extends Controller
{
    protected function authUser(): User
    {
        return Auth::guard('jwt')->user();
    }

    /**
     * Scope query ke data milik pengguna, kecuali admin (lihat semua).
     * Digunakan sehingga resource milik orang lain menghasilkan 404 bukan 403.
     */
    protected function scopeOwned($query)
    {
        $user = $this->authUser();
        if (! $user->isAdmin()) {
            return $query->where('user_id', $user->id);
        }

        return $query;
    }

    protected function authorizeOr404($ability, $model): void
    {
        $user = $this->authUser();
        if (! Gate::forUser($user)->allows($ability, $model) && ! $user->isAdmin()) {
            abort(404);
        }
    }

    protected function perPage(Request $request, int $default = 20, int $max = 50): int
    {
        $perPage = (int) $request->query('per_page', $default);

        return max(1, min($perPage, $max));
    }
}
