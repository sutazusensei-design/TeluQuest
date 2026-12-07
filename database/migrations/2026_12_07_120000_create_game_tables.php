<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monsters', function (Blueprint $table) {
            $table->id();
            $table->string('poi_id')->unique();               // dipakai aplikasi Unity (stabil)
            $table->unsignedInteger('dex_number')->default(0)->index();
            $table->string('mascot_name');
            $table->string('location_name');
            $table->string('category', 40)->default('Fakultas');
            $table->string('card_color', 7)->nullable();       // #RRGGBB
            $table->text('greeting')->nullable();
            $table->text('description')->nullable();
            $table->json('fun_facts')->nullable();
            $table->json('source_urls')->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->float('trigger_radius_m')->default(15);
            $table->float('exit_hysteresis_m')->default(3);

            // Model 3D: FBX diunggah admin -> dikonversi Blender ke GLB (+ potret otomatis)
            $table->string('model_fbx_path')->nullable();
            $table->string('model_original_name')->nullable();
            $table->string('model_glb_path')->nullable();
            $table->unsignedInteger('model_glb_size')->nullable();
            $table->string('model_status', 16)->default('none'); // none | queued | processing | ready | failed
            $table->text('model_error')->nullable();
            $table->json('model_meta')->nullable();
            $table->timestamp('model_converted_at')->nullable();

            $table->string('portrait_path')->nullable();
            $table->boolean('portrait_is_custom')->default(false); // true = diunggah manual, jangan ditimpa konversi

            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('captures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('monster_id')->constrained()->cascadeOnDelete();
            $table->timestamp('first_captured_at');
            $table->timestamp('last_captured_at');
            $table->unsignedInteger('encounter_count')->default(1);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->float('accuracy_m')->nullable();
            $table->float('distance_m')->nullable();            // jarak ke titik monster saat tangkapan pertama
            $table->boolean('via_mock')->default(false);
            $table->timestamps();
            $table->unique(['user_id', 'monster_id']);
            $table->index('first_captured_at');
        });

        // Riwayat setiap pertemuan (untuk heatmap & grafik harian)
        Schema::create('capture_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('monster_id')->constrained()->cascadeOnDelete();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('via_mock')->default(false);
            $table->timestamp('captured_at')->index();
            $table->string('client_id', 64)->nullable();
            $table->unique(['user_id', 'client_id']);             // kiriman ulang dari aplikasi tidak dobel
        });

        Schema::create('photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('monster_id')->nullable()->constrained()->nullOnDelete();
            $table->string('client_id', 64);
            $table->string('path');
            $table->string('thumb_path')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedInteger('size_bytes')->nullable();
            $table->string('status', 16)->default('visible')->index(); // visible | hidden
            $table->string('moderation_note')->nullable();
            $table->timestamp('moderated_at')->nullable();
            $table->timestamp('taken_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'client_id']);
        });

        Schema::create('decorations', function (Blueprint $table) {
            $table->id();
            $table->string('type', 16)->index();                 // frame | sticker
            $table->string('name');
            $table->string('image_path');
            $table->string('scale_mode', 16)->default('sliced'); // frame: sliced | stretched
            $table->float('border_scale')->default(1);
            $table->float('default_size')->default(260);         // sticker (unit canvas 1080x1920)
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('description');
            $table->string('icon', 32)->default('trophy');
            $table->string('color', 7)->default('#7CC620');
            // total_captures | monster_set | category_complete | photo_count | total_encounters
            $table->string('rule_type', 32);
            $table->json('rule_params');
            $table->unsignedInteger('points')->default(10);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('achievement_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('achievement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('unlocked_at');
            $table->unique(['achievement_id', 'user_id']);
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body');
            $table->string('kind', 16)->default('info');         // info | event | update | warning
            $table->string('image_path')->nullable();
            $table->string('cta_label')->nullable();
            $table->string('cta_url')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['announcements', 'achievement_user', 'achievements', 'decorations', 'photos', 'capture_events', 'captures', 'monsters'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
