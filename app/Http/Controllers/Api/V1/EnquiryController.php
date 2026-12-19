<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreExternalEnquiryRequest;
use App\Models\Enquiry;
use App\Models\Institute;
use Illuminate\Http\JsonResponse;

class EnquiryController extends Controller
{
    public function store(StoreExternalEnquiryRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $institute = Institute::query()->firstOrFail();

        $enquiry = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => trim($validated['name']),
            'father_name' => trim($validated['father_name']),
            'date_of_birth' => $validated['date_of_birth'],
            'email' => trim($validated['email']),
            'mobile' => trim($validated['phone']),
            'status' => Enquiry::STATUS_NEW,
            'notes' => 'Submitted via college website admission form',
        ]);

        return response()->json([
            'id' => $enquiry->id,
            'application_number' => $enquiry->application_number,
            'message' => 'Enquiry created.',
        ], 201);
    }
}
