<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireKosRole
{
    public static function role(User $user): string
    {
        $data = $user->getAttributes();
        if (array_key_exists('aktif', $data) && ! in_array($data['aktif'], [true, 1, '1'], true)) {
            return '';
        }
        if (! array_key_exists('role', $data)) {
            return 'pending';
        }

        return match ($data['role']) {
            'pemilik','owner' => 'pemilik',
            'admin' => 'admin',
            'penyewa','penghuni' => empty($data['penghuni_id']) ? 'pending' : 'penyewa',
            default => '',
        };
    }

    public function handle(Request $request, Closure $next, ?string $required = null): Response
    {
        $role = self::role($request->user());
        abort_unless($role !== '' && ($required === null || $required === $role), 403);

        return $next($request);
    }
}
