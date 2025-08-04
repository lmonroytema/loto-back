<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Establecer el idioma español por defecto
        App::setLocale('es');

        // Si hay un header de idioma en la petición, usarlo
        if ($request->hasHeader('Accept-Language')) {
            $locale = $request->header('Accept-Language');
            if (in_array($locale, ['es', 'en'])) {
                App::setLocale($locale);
            }
        }

        // Si hay un parámetro de idioma en la petición, usarlo
        if ($request->has('lang')) {
            $locale = $request->get('lang');
            if (in_array($locale, ['es', 'en'])) {
                App::setLocale($locale);
            }
        }

        return $next($request);
    }
}