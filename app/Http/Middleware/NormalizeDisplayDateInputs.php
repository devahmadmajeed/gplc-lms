<?php

namespace App\Http\Middleware;

use App\Support\LmsDate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Converts display dates (e.g. 02 July 2026) to Y-m-d before validation and controllers run.
 */
class NormalizeDisplayDateInputs
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['POST', 'PUT', 'PATCH'], true)) {
            $request->merge($this->normalizeDates($request->all()));
        }

        return $next($request);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeDates(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->normalizeDates($value);

                continue;
            }

            if (! is_string($value)) {
                continue;
            }

            $normalized = LmsDate::displayToStorage($value);
            if ($normalized !== null && $normalized !== $value) {
                $data[$key] = $normalized;
            }
        }

        return $data;
    }
}
