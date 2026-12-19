<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $institutes = DB::table('institutes')->select('id', 'application_number_start')->get();

        foreach ($institutes as $institute) {
            $next = max(1, (int) ($institute->application_number_start ?? 11));

            $enquiries = DB::table('enquiries')
                ->where('institute_id', $institute->id)
                ->whereNull('application_number')
                ->orderBy('id')
                ->get(['id']);

            foreach ($enquiries as $enquiry) {
                DB::table('enquiries')
                    ->where('id', $enquiry->id)
                    ->update(['application_number' => (string) $next]);
                $next++;
            }
        }
    }

    public function down(): void
    {
        DB::table('enquiries')->update(['application_number' => null]);
    }
};
