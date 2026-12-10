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
        Schema::create('client_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('document_type', 60);
            $table->string('title')->nullable();
            $table->string('file_path');
            $table->string('file_name');
            $table->string('file_extension', 15)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->smallInteger('year');
            $table->tinyInteger('month');
            $table->timestamps();

            $table->index(['client_id', 'year', 'month']);
            $table->index(['client_id', 'document_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('client_documents');
    }
};

