<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $buildVersion = (int) config('smsmail.PROTYSMS.build_version', 0);
        $currentVersion = (string) config('smsmail.PROTYSMS.current_version', '');

        if ($buildVersion <= 0) {
            return;
        }

        $now = now();

        $buildRows = DB::table('settings')->where('option_key', 'PROTYSMS_build_version');
        if ($buildRows->exists()) {
            $buildRows->update([
                'option_value' => $buildVersion,
                'updated_at' => $now,
            ]);
        } else {
            DB::table('settings')->insert([
                'option_key' => 'PROTYSMS_build_version',
                'option_value' => $buildVersion,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if ($currentVersion !== '') {
            $currentRows = DB::table('settings')->where('option_key', 'PROTYSMS_current_version');
            if ($currentRows->exists()) {
                $currentRows->update([
                    'option_value' => $currentVersion,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('settings')->insert([
                    'option_key' => 'PROTYSMS_current_version',
                    'option_value' => $currentVersion,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Intentionally non-destructive to preserve production addon state.
    }
};
