<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->enum('type', ['prasarana', 'sarana']);
            $table->timestamps();
        });

        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->enum('type', ['prasarana', 'sarana']);
            $table->unsignedInteger('capacity')->nullable(); // prasarana: kapasitas orang
            $table->unsignedInteger('stock')->default(1);    // sarana: stok total; prasarana: 1
            $table->string('location', 100)->nullable();
            $table->enum('condition_status', ['baik', 'maintenance', 'rusak'])->default('baik');
            $table->text('description')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique(); // SRP-YYMM-NNNN
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('activity_name', 100);
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->string('letter_path');
            $table->enum('status', ['pending', 'approved', 'rejected', 'ongoing', 'completed', 'cancelled', 'expired'])->default('pending');
            $table->text('reject_reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->foreignId('picked_up_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('returned_at')->nullable();
            $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_late')->default(false);
            $table->timestamps();
            $table->index(['status', 'start_at', 'end_at']);
        });

        Schema::create('booking_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->enum('condition_out', ['baik', 'rusak_ringan', 'rusak_berat'])->nullable();
            $table->enum('condition_in', ['baik', 'rusak_ringan', 'rusak_berat', 'hilang'])->nullable();
            $table->text('note_in')->nullable();
            $table->string('photo_in_path')->nullable();
            $table->timestamps();
        });

        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 150);
            $table->text('body')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 40);
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('app_notifications');
        Schema::dropIfExists('booking_details');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('assets');
        Schema::dropIfExists('categories');
    }
};
