<?php

namespace App\Support;

use App\Models\Enquiry;
use App\Models\User;
use Illuminate\Support\Carbon;

final class AdmissionOfferLetter
{
    public const PROGRAMME_BUSINESS = 'ba_hons_business_management';

    public const PROGRAMME_LAW = 'llb_hons_law';

    /**
     * @return array<string, array{label: string, name: string, heading: string}>
     */
    public static function programmes(): array
    {
        return [
            self::PROGRAMME_BUSINESS => [
                'label' => 'BA (Hons) Business Management Top up',
                'name' => 'BA (Hons) Business Management (Top-Up)',
                'heading' => 'BA (HONS) BUSINESS MANAGEMENT (TOP-UP)',
            ],
            self::PROGRAMME_LAW => [
                'label' => 'LLB (Hons) Law',
                'name' => 'LLB (Hons) Law',
                'heading' => 'LLB (HONS) LAW',
            ],
        ];
    }

    /**
     * @param  array{applicant_id: string, cnic: string, offered_on: string, payment_due_on: string, programme: string, salutation: string}  $input
     * @return array<string, mixed>
     */
    public static function forEnquiry(Enquiry $enquiry, array $input, ?User $user): array
    {
        $programme = self::programmes()[$input['programme']];
        $offeredOn = Carbon::parse($input['offered_on']);
        $paymentDueOn = Carbon::parse($input['payment_due_on']);
        $applicantName = trim((string) $enquiry->child_name);
        $fatherName = trim((string) $enquiry->father_name);
        $collegeName = trim((string) ($enquiry->institute?->name ?? ''));
        if ($collegeName === '') {
            $collegeName = 'Global Premier College, Gujranwala';
        }

        $applicantLine = $applicantName;
        if ($fatherName !== '') {
            $applicantLine .= ' S/O '.$fatherName;
        }

        return [
            'applicantId' => trim($input['applicant_id']),
            'applicantLine' => $applicantLine,
            'applicantName' => $applicantName,
            'fatherName' => $fatherName,
            'salutationLine' => 'Dear '.$input['salutation'].'. '.$applicantName.',',
            'dateOfBirth' => $enquiry->date_of_birth?->format('d/m/Y') ?? '',
            'cnic' => PakistanCnic::display($input['cnic']),
            'offeredOn' => $offeredOn->format('F d, Y'),
            'paymentDueOn' => $paymentDueOn,
            'programmeName' => $programme['name'],
            'programmeHeading' => $programme['heading'],
            'intake' => 'January 2027',
            'startDate' => '18 January 2027',
            'expectedCompletion' => 'January 2028',
            'collegeName' => $collegeName,
            'placeOfStudy' => self::placeOfStudy($collegeName),
            'email' => trim((string) $enquiry->email),
            'mobile' => trim((string) $enquiry->mobile),
            'signatoryName' => trim((string) ($user?->name ?? 'Head of Admissions')),
            'awardingInstitution' => 'University of Wolverhampton, United Kingdom',
            'mode' => 'Full-time On-Campus',
            'admissionsPhone' => '+92 300 9244199',
            'admissionsEmail' => 'admissions@premiergroup.edu.pk',
            'bank' => [
                'title' => 'Premier International College',
                'name' => 'Faysal Bank Limited',
                'account' => '3142301000007527',
                'iban' => 'PK33FAYS3142301000007527',
            ],
            'fees' => [
                ['label' => 'First instalment: University of Wolverhampton fee and Semester 1 College fee', 'due' => 'On acceptance of this offer (payable by '.$paymentDueOn->format('j F Y').')', 'gbp' => '1,500', 'pkr' => '275,000'],
                ['label' => 'Second instalment: Semester 2 College fee', 'due' => 'July 2027, at the start of Semester 2', 'gbp' => '–', 'pkr' => '225,000'],
                ['label' => 'Total programme fee', 'due' => '', 'gbp' => '1,500', 'pkr' => '500,000'],
            ],
        ];
    }

    private static function placeOfStudy(string $collegeName): string
    {
        if (str_contains(strtolower($collegeName), 'pakistan')) {
            return $collegeName;
        }

        return $collegeName.', Pakistan';
    }
}
