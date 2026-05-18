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

        Schema::create('order_products', function (Blueprint $table) {
            $table->id(); // Creates an unsignedBigInteger column for the primary key
            $table->foreignId('order_id')->constrained('orders')
            ->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')
                ->cascadeOnDelete();

             $table->unsignedSmallInteger('quantity')
             ->default(1);
             $table->unsignedSmallInteger('price')->default(0);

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
        Schema::dropIfExists('order_products');
    }
};
