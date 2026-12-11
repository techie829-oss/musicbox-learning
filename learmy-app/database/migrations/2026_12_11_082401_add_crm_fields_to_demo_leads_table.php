<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demo_leads', function (Blueprint $table) {
            $table->foreignId('institute_id')->nullable()->after('id')->constrained()->nullOnDelete();
            // new | demo_booked | converted | lost
            $table->string('status')->default('new')->after('source');
            $table->foreignId('assigned_student_id')->nullable()->after('status')->constrained('students')->nullOnDelete();
            $table->text('notes')->nullable()->after('assigned_student_id');
        });
    }

    public function down(): void
    {
        Schema::table('demo_leads', function (Blueprint $table) {
            $table->dropForeign(['institute_id']);
            $table->dropForeign(['assigned_student_id']);
            $table->dropColumn(['institute_id', 'status', 'assigned_student_id', 'notes']);
        });
    }
};
