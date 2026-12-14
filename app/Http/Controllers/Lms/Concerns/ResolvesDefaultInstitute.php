<?php

namespace App\Http\Controllers\Lms\Concerns;

use App\Models\Institute;
use App\Support\InstituteBranding;
use Illuminate\Database\Eloquent\ModelNotFoundException;

trait ResolvesDefaultInstitute
{
    protected function defaultInstitute(): Institute
    {
        $institute = InstituteBranding::institute();
        if ($institute === null) {
            throw (new ModelNotFoundException)->setModel(Institute::class);
        }

        return $institute;
    }
}
