<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Penunjukan pengirim pesan oleh pengaju grup (maks. 3, dijaga di controller)
        Schema::table('group_members', function (Blueprint $table) {
            $table->boolean('can_post')->default(false)->after('member_role');
        });

        Schema::create('group_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
            $table->index(['group_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_messages');
        Schema::table('group_members', function (Blueprint $table) {
            $table->dropColumn('can_post');
        });
    }
};
