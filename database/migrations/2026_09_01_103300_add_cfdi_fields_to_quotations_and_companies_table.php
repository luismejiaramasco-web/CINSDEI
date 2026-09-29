<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            if (!Schema::hasColumn('quotations', 'uso_cfdi')) {
                $table->string('uso_cfdi', 10)->nullable()->after('terminos_pago');
            }
            if (!Schema::hasColumn('quotations', 'tipo_comprobante')) {
                $table->string('tipo_comprobante', 5)->default('I')->after('uso_cfdi');
            }
            if (!Schema::hasColumn('quotations', 'uuid')) {
                $table->string('uuid', 36)->nullable()->index()->after('total');
            }
            if (!Schema::hasColumn('quotations', 'fecha_timbrado')) {
                $table->dateTime('fecha_timbrado')->nullable()->after('uuid');
            }
            if (!Schema::hasColumn('quotations', 'sello_sat')) {
                $table->text('sello_sat')->nullable()->after('fecha_timbrado');
            }
            if (!Schema::hasColumn('quotations', 'sello_cfd')) {
                $table->text('sello_cfd')->nullable()->after('sello_sat');
            }
            if (!Schema::hasColumn('quotations', 'no_certificado_sat')) {
                $table->string('no_certificado_sat', 50)->nullable()->after('sello_cfd');
            }
            if (!Schema::hasColumn('quotations', 'xml_path')) {
                $table->string('xml_path')->nullable()->after('no_certificado_sat');
            }
            if (!Schema::hasColumn('quotations', 'cfdi_status')) {
                $table->string('cfdi_status', 20)->default('sin_timbrar')->after('xml_path');
            }
            if (!Schema::hasColumn('quotations', 'cfdi_error')) {
                $table->text('cfdi_error')->nullable()->after('cfdi_status');
            }
        });

        Schema::table('companies', function (Blueprint $table) {
            if (!Schema::hasColumn('companies', 'codigo_postal')) {
                $table->string('codigo_postal', 10)->nullable()->after('direccion');
            }
            if (!Schema::hasColumn('companies', 'csd_cer_path')) {
                $table->string('csd_cer_path')->nullable()->after('logo_path');
            }
            if (!Schema::hasColumn('companies', 'csd_key_path')) {
                $table->string('csd_key_path')->nullable()->after('csd_cer_path');
            }
            if (!Schema::hasColumn('companies', 'csd_password')) {
                $table->text('csd_password')->nullable()->after('csd_key_path');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->dropColumn([
                'uso_cfdi',
                'tipo_comprobante',
                'uuid',
                'fecha_timbrado',
                'sello_sat',
                'sello_cfd',
                'no_certificado_sat',
                'xml_path',
                'cfdi_status',
                'cfdi_error',
            ]);
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn([
                'codigo_postal',
                'csd_cer_path',
                'csd_key_path',
                'csd_password',
            ]);
        });
    }
};
