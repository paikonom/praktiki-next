<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analysh_kostous', function (Blueprint $table) {
            $table->increments('ak_id');
            $table->integer('tmhma_id');
            $table->integer('plhrous_plhthos');
            $table->float('plhrous_mhnes');
            $table->float('plhrous_apoz');
            $table->integer('merikhs_plhthos');
            $table->float('merikhs_mhnes');
            $table->float('merikhs_apoz');
            $table->string('praxh_year', 20);
            $table->unique(['tmhma_id', 'praxh_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analysh_kostous');
    }
};
