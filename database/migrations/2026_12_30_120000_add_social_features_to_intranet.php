<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'fecha_nacimiento')) {
            Schema::table('users', function (Blueprint $table) {
                $table->date('fecha_nacimiento')->nullable()->after('apodo');
            });
        }

        if (Schema::hasTable('intranet_announcements')) {
            Schema::table('intranet_announcements', function (Blueprint $table) {
                if (!Schema::hasColumn('intranet_announcements', 'image_path')) {
                    $table->string('image_path')->nullable()->after('body');
                }
                if (!Schema::hasColumn('intranet_announcements', 'celebrated_user_id')) {
                    $table->foreignId('celebrated_user_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
                }
            });
        }

        if (!Schema::hasTable('intranet_post_reactions')) {
            Schema::create('intranet_post_reactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('announcement_id')->constrained('intranet_announcements')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('reaction', 20)->default('like'); // like | celebrate | love | clap
                $table->timestamps();
                $table->unique(['announcement_id', 'user_id']);
            });
        }

        if (!Schema::hasTable('intranet_post_comments')) {
            Schema::create('intranet_post_comments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('announcement_id')->constrained('intranet_announcements')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->text('body');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('intranet_post_comments');
        Schema::dropIfExists('intranet_post_reactions');

        if (Schema::hasTable('intranet_announcements')) {
            Schema::table('intranet_announcements', function (Blueprint $table) {
                if (Schema::hasColumn('intranet_announcements', 'celebrated_user_id')) {
                    $table->dropConstrainedForeignId('celebrated_user_id');
                }
                if (Schema::hasColumn('intranet_announcements', 'image_path')) {
                    $table->dropColumn('image_path');
                }
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'fecha_nacimiento')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('fecha_nacimiento');
            });
        }
    }
};
