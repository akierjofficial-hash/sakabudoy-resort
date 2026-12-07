<?php

namespace App\Http\Middleware;

use App\Support\PublicBooking;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireWebsiteBooking
{
    public function handle(Request $request, Closure $next): Response
    {
        if (PublicBooking::usesMessenger()) {
            return redirect()->to(route('contact').'#contact-reservations', 303);
        }

        return $next($request);
    }
}
