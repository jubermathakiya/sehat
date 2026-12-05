<?php

namespace App\Http\Middleware;

use App\Support\SehatDate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Accept dd-mm-yyyy from the UI and convert to Y-m-d for validation/storage.
 */
class NormalizeDateInputs
{
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true) === false
            || $request->query->count() > 0
        ) {
            $merged = SehatDate::normalizeRequestDates($request->all());
            $request->merge($merged);

            // Keep query string dates normalized for GET filters.
            if ($request->query->count() > 0) {
                $request->query->replace(
                    SehatDate::normalizeRequestDates($request->query->all())
                );
            }
        }

        return $next($request);
    }
}
