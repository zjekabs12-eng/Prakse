<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
    Schema::create('kompanijas', function (Blueprint $table) {
        $table->id();

        $table->string('name'); // Uzņēmuma nosaukums
        $table->string('registration_number')->unique(); // Reģ. numurs
        $table->string('status')->nullable(); // Aktīvs / Likvidēts
        $table->date('registration_date')->nullable(); // Reģistrācijas datums
        $table->integer('employees_count')->nullable(); // Darbinieku skaits

        $table->timestamps();
    });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kompanijas');
    }
};
