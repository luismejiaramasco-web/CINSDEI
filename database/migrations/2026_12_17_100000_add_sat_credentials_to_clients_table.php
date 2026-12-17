<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('fiel_cer_path')->nullable()->after('constancia_path');
            $table->string('fiel_cer_name')->nullable()->after('fiel_cer_path');
            $table->string('fiel_key_path')->nullable()->after('fiel_cer_name');
            $table->string('fiel_key_name')->nullable()->after('fiel_key_path');
            $table->text('fiel_password')->nullable()->after('fiel_key_name');
            $table->date('fiel_valid_to')->nullable()->after('fiel_password');

            $table->string('csd_cer_path')->nullable()->after('fiel_valid_to');
            $table->string('csd_cer_name')->nullable()->after('csd_cer_path');
            $table->string('csd_key_path')->nullable()->after('csd_cer_name');
            $table->string('csd_key_name')->nullable()->after('csd_key_path');
            $table->text('csd_password')->nullable()->after('csd_key_name');
            $table->date('csd_valid_to')->nullable()->after('csd_password');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn([
                'fiel_cer_path',
                'fiel_cer_name',
                'fiel_key_path',
                'fiel_key_name',
                'fiel_password',
                'fiel_valid_to',
                'csd_cer_path',
                'csd_cer_name',
                'csd_key_path',
                'csd_key_name',
                'csd_password',
                'csd_valid_to',
            ]);
        });
    }
};
