<?php

namespace App\Auth;

use App\Models\User;
use App\Services\JwtService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Http\Request;

class JwtGuard implements Guard
{
    protected UserProvider $userProvider;

    protected JwtService $jwt;

    protected Request $request;

    protected ?Authenticatable $user = null;

    protected ?bool $checked = null;

    public function __construct(UserProvider $userProvider, JwtService $jwt, Request $request)
    {
        $this->userProvider = $userProvider;
        $this->jwt = $jwt;
        $this->request = $request;
    }

    public function user(): ?Authenticatable
    {
        $currentRequest = app('request');
        if ($this->request !== $currentRequest) {
            $this->request = $currentRequest;
            $this->checked = false;
            $this->user = null;
        }

        if ($this->checked) {
            return $this->user;
        }

        $this->checked = true;

        $token = $this->bearerToken();
        if (! $token) {
            return $this->user = null;
        }

        $payload = $this->jwt->validate($token);
        if (! is_array($payload) || empty($payload['sub'])) {
            return $this->user = null;
        }

        $user = $this->userProvider->retrieveById((int) $payload['sub']);
        if (! $user instanceof User || ! $user->isActive()) {
            return $this->user = null;
        }

        return $this->user = $user;
    }

    public function getUser(): ?User
    {
        return $this->user();
    }

    public function id(): ?int
    {
        $user = $this->user();

        return $user ? $user->id : null;
    }

    public function validate(array $credentials = []): bool
    {
        return false;
    }

    public function hasUser(): bool
    {
        return $this->user !== null;
    }

    public function setUser(Authenticatable $user): static
    {
        $this->user = $user;
        $this->checked = true;

        return $this;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function guest(): bool
    {
        return ! $this->check();
    }

    protected function bearerToken(): ?string
    {
        $header = $this->request->header('Authorization');
        if (! $header || ! preg_match('/^Bearer\s+(\S+)$/i', $header, $matches)) {
            return null;
        }

        return $matches[1];
    }
}
