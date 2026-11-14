<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\StoreConfigRequest;
use App\Http\Requests\Api\V1\UpdateConfigRequest;
use App\Http\Resources\Api\V1\ConfigResource;
use App\Models\Config;
use App\Services\AuditService;
use App\Services\ConfigService;
use Illuminate\Http\Request;

class ConfigController extends BaseController
{
    public function index(Request $request, ConfigService $configService)
    {
        $filters = $request->only(['search']);
        $perPage = $this->perPage($request);

        return $configService->index($this->authUser(), $filters)
            ->cursorPaginate($perPage)
            ->through(fn ($c) => new ConfigResource($c));
    }

    public function store(StoreConfigRequest $request, ConfigService $configService, AuditService $auditService)
    {
        $this->authorizeOr404('create', Config::class);

        $config = $configService->store($this->authUser(), $request->validated());

        $auditService->write($this->authUser(), 'config.created', Config::class, $config->id, $request);

        return response()->json(new ConfigResource($config), 201);
    }

    public function show(Request $request, Config $config, ConfigService $configService, AuditService $auditService)
    {
        $this->authorizeOr404('view', $config);

        $auditService->write($this->authUser(), 'config.viewed', Config::class, $config->id, $request);

        return new ConfigResource($configService->show($this->authUser(), $config));
    }

    public function update(UpdateConfigRequest $request, Config $config, ConfigService $configService, AuditService $auditService)
    {
        $this->authorizeOr404('update', $config);

        $config = $configService->update($config, $request->validated());

        $auditService->write($this->authUser(), 'config.updated', Config::class, $config->id, $request);

        return new ConfigResource($config);
    }

    public function destroy(Config $config, ConfigService $configService, AuditService $auditService, Request $request)
    {
        $this->authorizeOr404('delete', $config);

        $configService->destroy($config);

        $auditService->write($this->authUser(), 'config.deleted', Config::class, $config->id, $request);

        return response()->json(null, 204);
    }

    protected function perPage(Request $request): int
    {
        $perPage = (int) ($request->query('per_page', 20));
        if ($perPage < 1) {
            $perPage = 20;
        }
        if ($perPage > 50) {
            $perPage = 50;
        }

        return $perPage;
    }
}
