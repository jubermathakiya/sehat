<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

trait HandlesAjax
{
    protected function wantsSehatAjax(Request $request): bool
    {
        return $request->ajax()
            || $request->wantsJson()
            || $request->header('X-Requested-With') === 'XMLHttpRequest';
    }

    protected function ajaxSuccess(string $message, array $extra = [], int $status = 200): JsonResponse
    {
        return response()->json(array_merge([
            'success' => true,
            'message' => $message,
        ], $extra), $status);
    }

    protected function ajaxError(string $message, array $extra = [], int $status = 422): JsonResponse
    {
        return response()->json(array_merge([
            'success' => false,
            'message' => $message,
        ], $extra), $status);
    }

    /**
     * Return a full page view on normal requests, or a table/list fragment for AJAX.
     *
     * @param  array<string, mixed>  $data
     */
    protected function indexResponse(
        Request $request,
        string $fullView,
        string $partialView,
        array $data = []
    ): View|Response {
        if ($this->wantsSehatAjax($request)) {
            return response()
                ->view($partialView, $data)
                ->header('Cache-Control', 'no-store');
        }

        return view($fullView, $data);
    }
}
