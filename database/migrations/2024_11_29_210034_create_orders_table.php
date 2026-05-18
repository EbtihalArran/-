<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
/*
* Run the migrations.
*
* @return void
*/
    public function up()
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')
            ->onUpdate('cascade');
            $table->foreignId('shop_id')->constrained('shops')
            ->onDelete('cascade');
            $table->enum('status',['pending','processing','completed','cancelled','delivering','refunded'])
                ->default('pending');
            $table->enum('payment_status',['pending','paid','failed'])
                ->default('pending');
            $table->string('payment_method')->default('cash');
            $table->unsignedSmallInteger('total')->default(0);
            $table->timestamps();
        });
    }

/*
* Reverse the migrations.
*
* @return void
*/
    public function down()
    {
        Schema::dropIfExists('orders');
    }
};
