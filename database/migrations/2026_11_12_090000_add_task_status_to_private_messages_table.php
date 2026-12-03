<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('private_messages', function (Blueprint $table) {
            // null = belum direspons; accepted | in_progress | done
            $table->string('task_status', 20)->nullable()->after('read_at');
            $table->timestamp('accepted_at')->nullable()->after('task_status');
            $table->timestamp('started_at')->nullable()->after('accepted_at');
            $table->timestamp('completed_at')->nullable()->after('started_at');
        });
    }

    public function down(): void
    {
        Schema::table('private_messages', function (Blueprint $table) {
            $table->dropColumn(['task_status', 'accepted_at', 'started_at', 'completed_at']);
        });
    }
};
