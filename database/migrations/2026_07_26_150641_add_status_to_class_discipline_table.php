<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::table('class_discipline', function (Blueprint $table) {

            $table->enum('status', [
                'ATIVA',
                'ENCERRADA'
            ])->default('ATIVA');

        });
    }

    public function down(): void
    {
        Schema::table('class_discipline', function (Blueprint $table) {

            $table->dropColumn('status');

        });
    }

};