<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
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
        if (Schema::hasTable('customproducts')) {
            DB::statement("ALTER TABLE customproducts MODIFY COLUMN product_type VARCHAR(255) NOT NULL DEFAULT 'tshirt'");
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('customproducts')) {
            DB::statement("ALTER TABLE customproducts MODIFY COLUMN product_type ENUM('tshirt','hoodie','mug','cap','bag') NOT NULL DEFAULT 'tshirt'");
        }
    }
};
