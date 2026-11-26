<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class PageExpiredHandler
{
    public static function handle(Response $response, Request $request): Response
    {
        if ($response->getStatusCode() !== 419 || $request->expectsJson()) {
            return $response;
        }

        if ($request->is('logout')) {
            Auth::logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return redirect()->route('login')->with('info', 'Anda sudah keluar.');
        }

        $routeMiddleware = $request->route()?->gatherMiddleware() ?? [];
        $routeNeedsLogin = in_array('auth', $routeMiddleware, true);

        // Halaman yang butuh login, tetapi sekarang session-nya sudah habis nanti dia balik ke halaman login.
        if ($routeNeedsLogin && ! Auth::check()) {
            return redirect()->route('login')
                ->with('info', 'Sesi Anda sudah berakhir. Silakan masuk kembali.');
        }

        // Selain itu (mis. form login/daftar yang terlalu lama dibiarkan, atau token basi
        // padahal masih login): kembali ke halaman asal dengan isian dipertahankan.
        return redirect()->back()
            ->withInput($request->except(['_token', 'password', 'password_confirmation']))
            ->with('error', 'Halaman sudah kedaluwarsa. Silakan coba kirim lagi.');
    }
}