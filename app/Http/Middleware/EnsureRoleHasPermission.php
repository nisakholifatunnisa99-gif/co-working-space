<?php

namespace App\Http\Middleware;

use App\Models\Pengguna;
use App\Services\RolePermissionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRoleHasPermission
{
    public function __construct(
        private readonly RolePermissionService $rolePermissionService,
    ) {}

    public function handle(
        Request $request,
        Closure $next,
        string $moduleCode,
        string $action,
        ?string $primaryRoles = null,
        ?string $crossRoleActions = null,
        ?string $mode = null,
    ): Response {
        $user = $request->user();

        if (! $user instanceof Pengguna) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Silakan masuk terlebih dahulu.',
                ], 401);
            }

            return redirect()->route('login');
        }

        $modules = array_values(array_filter(array_map('trim', explode('|', $moduleCode))));
        $actions = array_values(array_filter(array_map('trim', explode('|', $action))));
        $primaries = $primaryRoles !== null && trim($primaryRoles) !== ''
            ? array_values(array_filter(array_map('trim', explode('|', $primaryRoles))))
            : [];
        $crossActions = $crossRoleActions !== null && trim($crossRoleActions) !== ''
            ? array_values(array_filter(array_map('trim', explode('|', $crossRoleActions))))
            : null;
        $strictDefaultDiff = strtolower(trim((string) $mode)) === 'strict';

        if (! $this->rolePermissionService->hasRoutePermission((string) $user->peran, $modules, $actions, $primaries, $crossActions, $strictDefaultDiff)) {
            $message = 'Akses ditolak: peran Anda tidak memiliki hak akses pada modul ini.';

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'ok' => false,
                    'message' => $message,
                ], 403);
            }

            abort(403, $message);
        }

        return $next($request);
    }
}
