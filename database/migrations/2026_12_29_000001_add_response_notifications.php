<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('polls', function (Blueprint $table) {
            $table->boolean('notify_on_response')->default(true);
        });

        Schema::table('participants', function (Blueprint $table) {
            $table->boolean('notify_on_response')->default(false);
            // Set once we know the address belongs to this person; nothing is sent before that.
            $table->timestamp('notifications_confirmed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('polls', function (Blueprint $table) {
            $table->dropColumn('notify_on_response');
        });

        Schema::table('participants', function (Blueprint $table) {
            $table->dropColumn(['notify_on_response', 'notifications_confirmed_at']);
        });
    }
};
