<?php

namespace App\Http\Controllers\Lms\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

trait RespondsWithAjaxForm
{
    /** @param  array<string, mixed>  $extra */
    protected function ajaxOrRedirect(Request $request, RedirectResponse $redirect, string $message, array $extra = []): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(array_merge([
                'status' => 'ok',
                'message' => $message,
            ], $extra));
        }

        return $redirect->with('status', $message);
    }
}
