<?php

namespace App\Http\Controllers\Lms\Concerns;

use App\Support\LibraryBrand;
use Illuminate\Http\Request;

trait ResolvesLibraryBrand
{
    protected function libraryBrand(Request $request): string
    {
        return LibraryBrand::normalize(
            $request->query('library', $request->input('library'))
        );
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    protected function withLibraryQuery(string $brand, array $extra = []): array
    {
        return array_merge(['library' => LibraryBrand::normalize($brand)], $extra);
    }
}
