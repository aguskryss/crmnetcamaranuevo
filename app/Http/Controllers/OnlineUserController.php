<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class OnlineUserController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->isAdmin(), 403);

        return view('components.layouts._online-users', [
            'onlineUsers' => $this->onlineUsers($request->user()),
        ]);
    }

    public function offline(Request $request)
    {
        $user = $request->user();

        if ($user && Schema::hasColumn('users', 'last_seen_at')) {
            $user->forceFill(['last_seen_at' => null])->save();
        }

        return response()->noContent();
    }

    public static function onlineUsers(?User $currentUser)
    {
        if (! $currentUser?->isAdmin() || ! Schema::hasColumn('users', 'last_seen_at')) {
            return collect();
        }

        return User::query()
            ->where('is_active', true)
            ->whereNotNull('last_seen_at')
            ->where('last_seen_at', '>=', now()->subMinutes(2))
            ->orderByRaw('id = ? DESC', [$currentUser->id])
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'last_seen_at']);
    }
}
