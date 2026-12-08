<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Directory profile fields. Every employee is a user, so the directory reuses the users table.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('job_title', 100)->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('bio')->nullable();
            $table->index('name'); // the directory searches and sorts by name
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['name']);
            $table->dropConstrainedForeignId('department_id');
            $table->dropColumn(['job_title', 'phone', 'bio']);
        });
    }
};
