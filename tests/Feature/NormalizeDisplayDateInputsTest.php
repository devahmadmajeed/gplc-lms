<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class NormalizeDisplayDateInputsTest extends TestCase
{
    public function test_middleware_converts_dd_mm_yyyy_post_values_to_ymd(): void
    {
        Route::post('/_test-date-normalize', function () {
            return response()->json([
                'effective_on' => request('effective_on'),
            ]);
        })->middleware('web');

        $response = $this->post('/_test-date-normalize', [
            'effective_on' => '23/05/2026',
        ]);

        $response->assertOk();
        $response->assertJson(['effective_on' => '2026-05-23']);
    }
}
