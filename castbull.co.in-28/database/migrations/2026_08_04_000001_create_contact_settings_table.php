<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('contact_settings')) {
            Schema::create('contact_settings', function (Blueprint $table) {
                $table->id();
                $table->text('store_address')->nullable();
                $table->string('email_address', 255)->nullable();
                $table->string('phone_number', 50)->nullable();
                $table->timestamps();
            });

            // Seed default contact information
            DB::table('contact_settings')->insert([
                'store_address' => "452 15h Street, Office 741, Ohio,\nDe 47754, USA",
                'email_address' => "contact@saaluvesa.com",
                'phone_number'  => "+91 94884 10884",
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contact_settings');
    }
};
