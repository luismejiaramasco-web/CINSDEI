<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('intranet_announcements')) {
            Schema::create('intranet_announcements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('title', 180);
                $table->text('body');
                $table->string('category', 30)->default('aviso'); // aviso | urgente | politica | evento
                $table->boolean('is_pinned')->default(false);
                $table->boolean('notify_push')->default(false);
                $table->date('expires_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('intranet_documents')) {
            Schema::create('intranet_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('title', 180);
                $table->string('category', 30)->default('formato'); // manual | formato | politica | contrato | otro
                $table->string('description', 500)->nullable();
                $table->string('file_path');
                $table->string('file_name');
                $table->string('file_extension', 20)->nullable();
                $table->unsignedBigInteger('file_size')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('intranet_links')) {
            Schema::create('intranet_links', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('title', 120);
                $table->string('url', 500);
                $table->string('category', 30)->default('operacion'); // sat | bancos | operacion | soporte | otro
                $table->string('description', 255)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('intranet_requests')) {
            Schema::create('intranet_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('type', 30)->default('permiso'); // vacaciones | permiso | papeleria | soporte | otro
                $table->string('subject', 180);
                $table->text('details')->nullable();
                $table->date('date_from')->nullable();
                $table->date('date_to')->nullable();
                $table->string('status', 20)->default('pendiente'); // pendiente | aprobada | rechazada
                $table->string('admin_note', 500)->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('intranet_requests');
        Schema::dropIfExists('intranet_links');
        Schema::dropIfExists('intranet_documents');
        Schema::dropIfExists('intranet_announcements');
    }
};
