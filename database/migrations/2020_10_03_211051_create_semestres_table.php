<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('semestres', function (Blueprint $table) {
            $table->unsignedBigInteger('id_filiere')->after('nom_sem');
            $table->foreign('id_filiere')->references('id')->on('filieres')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('semestres', function (Blueprint $table) {
            $table->dropForeign(['id_filiere']);
            $table->dropColumn('id_filiere');
        });
    }
};
