<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const NEW_START = 1000260011;

    private const OLD_START = 11;

    public function up(): void
    {
        if (! Schema::hasColumn('institutes', 'application_number_start')) {
            return;
        }

        DB::table('institutes')->update([
            'application_number_start' => self::NEW_START,
        ]);

        if (! Schema::hasColumn('enquiries', 'application_number')) {
            return;
        }

        $institutes = DB::table('institutes')->orderBy('id')->get(['id']);

        foreach ($institutes as $institute) {
            $enquiries = DB::table('enquiries')
                ->where('institute_id', $institute->id)
                ->orderBy('id')
                ->get(['id']);

            foreach ($enquiries as $enquiry) {
                DB::table('enquiries')
                    ->where('id', $enquiry->id)
                    ->update(['application_number' => 'tmp-'.$enquiry->id]);
            }

            $next = self::NEW_START;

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
        if (! Schema::hasColumn('institutes', 'application_number_start')) {
            return;
        }

        DB::table('institutes')->update([
            'application_number_start' => self::OLD_START,
        ]);
    }
};
