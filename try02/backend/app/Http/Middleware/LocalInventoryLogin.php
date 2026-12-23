<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class LocalInventoryLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('local') && config('auth.local_inventory_login')
            && $request->routeIs('sakes.*', 'api.receipt.*', 'login')) {
            if (Auth::guest()) {
                $user = User::where('email', 'suzuki@example.com')->first();
                if ($user) {
                    // セッションにログイン状態を残さず、このリクエストだけに適用する。
                    Auth::setUser($user);
                    $request->attributes->set('inventory_auto_login', true);
                }
            }
            if ($request->routeIs('login') && Auth::check()) {
                return redirect()->to('/home');
            }
        }

        return $next($request);
    }
}
