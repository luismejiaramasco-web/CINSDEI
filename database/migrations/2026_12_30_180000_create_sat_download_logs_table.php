<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sat_download_logs')) {
            Schema::create('sat_download_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
                $table->string('period', 7)->index(); // YYYY-MM
                $table->string('doc_type', 20); // csf | opinion
                $table->string('status', 20)->default('error'); // ok | error | skipped
                $table->string('file_path')->nullable();
                $table->string('screenshot_path')->nullable();
                $table->text('error_message')->nullable();
                $table->unsignedTinyInteger('attempts')->default(1);
                $table->timestamp('downloaded_at')->nullable();
                $table->timestamps();

                $table->index(['client_id', 'period', 'doc_type'], 'sat_dl_client_period_type_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sat_download_logs');
    }
};
