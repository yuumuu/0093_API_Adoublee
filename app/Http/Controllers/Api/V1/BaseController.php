<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

abstract class BaseController extends Controller
{
    protected function authUser(): \App\Models\User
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
}
