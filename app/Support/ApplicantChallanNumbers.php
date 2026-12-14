<?php

namespace App\Support;

use App\Models\EnquiryChallan;
use App\Models\FeeChallan;

final class ApplicantChallanNumbers
{
    public static function normalizeChallanNo(?string $input): string
    {
        return trim((string) $input);
    }

    public static function isChallanNoTaken(string $challanNo, ?int $ignoreEnquiryChallanId = null): bool
    {
        $challanNo = self::normalizeChallanNo($challanNo);
        if ($challanNo === '') {
            return false;
        }

        $enquiryQuery = EnquiryChallan::query()->where('challan_no', $challanNo);
        if ($ignoreEnquiryChallanId !== null) {
            $enquiryQuery->whereKeyNot($ignoreEnquiryChallanId);
        }

        if ($enquiryQuery->exists()) {
            return true;
        }

        return FeeChallan::query()->where('challan_no', $challanNo)->exists();
    }

    public static function isProvisionalRollTaken(string $normalizedRoll, int $instituteId, ?int $ignoreEnquiryChallanId = null): bool
    {
        if ($normalizedRoll === '') {
            return false;
        }

        $query = EnquiryChallan::query()
            ->where('institute_id', $instituteId)
            ->where('provisional_roll_no', $normalizedRoll);

        if ($ignoreEnquiryChallanId !== null) {
            $query->whereKeyNot($ignoreEnquiryChallanId);
        }

        if ($query->exists()) {
            return true;
        }

        return StudentRoll::isActiveRollTakenInInstitute($normalizedRoll, $instituteId, null);
    }
}
