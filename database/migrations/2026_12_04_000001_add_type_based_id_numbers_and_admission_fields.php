<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('id_counters', function (Blueprint $table) {
            $table->char('type', 1)->primary();
            $table->unsignedInteger('last_sequence')->default(0);
            $table->timestamps();
        });

        Schema::table('students', function (Blueprint $table) {
            $table->char('id_type', 1)->nullable()->after('student_id');
            $table->unsignedInteger('id_sequence')->nullable()->after('id_type');
            $table->date('admission_date')->nullable()->after('admission_number');
            $table->string('old_number')->nullable()->unique()->after('admission_date');
            $table->unique(['id_type', 'id_sequence']);
        });

        Schema::table('teachers', function (Blueprint $table) {
            $table->string('teacher_id')->nullable()->unique()->after('employee_number');
            $table->char('id_type', 1)->nullable()->after('teacher_id');
            $table->unsignedInteger('id_sequence')->nullable()->after('id_type');
            $table->unique(['id_type', 'id_sequence']);
        });
    }

    public function down(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $table->dropUnique(['id_type', 'id_sequence']);
            $table->dropUnique(['teacher_id']);
            $table->dropColumn(['teacher_id', 'id_type', 'id_sequence']);
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique(['id_type', 'id_sequence']);
            $table->dropUnique(['old_number']);
            $table->dropColumn(['id_type', 'id_sequence', 'admission_date', 'old_number']);
        });

        Schema::dropIfExists('id_counters');
    }
};
