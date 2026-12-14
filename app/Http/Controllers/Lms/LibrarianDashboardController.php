<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\LibraryBook;
use App\Support\LibraryBrand;
use Illuminate\View\View;

class LibrarianDashboardController extends Controller
{
    use ResolvesDefaultInstitute;

    public function index(): View
    {
        $institute = $this->defaultInstitute();
        $instituteId = (int) $institute->id;

        $brandStats = [];
        foreach (LibraryBrand::all() as $brand) {
            $booksBase = LibraryBook::query()
                ->forInstitute($instituteId)
                ->forBrand($brand)
                ->active();

            $total = (clone $booksBase)->count();
            $shelf = (clone $booksBase)->where('location_type', LibraryBook::LOCATION_PHYSICAL)->count();
            $online = (clone $booksBase)->where('location_type', LibraryBook::LOCATION_ONLINE)->count();
            $files = (clone $booksBase)->where('location_type', LibraryBook::LOCATION_FILE)->count();

            $brandStats[$brand] = [
                'total' => $total,
                'shelf' => $shelf,
                'online' => $online,
                'files' => $files,
                'logoUrl' => LibraryBrand::logoUrl($institute, $brand),
                'label' => LibraryBrand::label($brand),
                'shortLabel' => LibraryBrand::shortLabel($brand),
            ];
        }

        return view('lms.library.dashboard', compact('institute', 'brandStats'));
    }
}
