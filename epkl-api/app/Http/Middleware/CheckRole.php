<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     * Usage: ->middleware('role:admin,guru')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Silakan login terlebih dahulu.',
            ], 401);
        }

        // Parse roles just in case Laravel passes 'admin,guru' as a single string in the array
        $parsedRoles = [];
        foreach ($roles as $r) {
            $parsedRoles = array_merge($parsedRoles, explode(',', $r));
        }
        $parsedRoles = array_map('trim', $parsedRoles);

        if (!in_array($user->role, $parsedRoles)) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Akses ditolak. Role Anda: ' . $user->role . '. Dibutuhkan: ' . implode(',', $parsedRoles),
            ], 403);
        }

        if (!$user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda tidak aktif. Hubungi admin.',
            ], 403);
        }

        return $next($request);
    }
}
