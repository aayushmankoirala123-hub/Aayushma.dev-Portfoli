<?php

namespace App\Http\Middleware;

use App\Support\PrintOwner;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePrintOwner
{
    public function __construct(private PrintOwner $owner) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->owner->authenticated($request->session())) {
            return to_route('lab-prints.login');
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
