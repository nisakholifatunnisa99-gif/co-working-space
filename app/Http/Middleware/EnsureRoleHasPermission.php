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

    public function handle(Request $request, Closure $next, string $moduleCode, string $action): Response
    {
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

        if (! $this->rolePermissionService->hasPermission((string) $user->peran, $moduleCode, $action)) {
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
