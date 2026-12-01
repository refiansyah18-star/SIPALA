<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('email_notifications', function (Blueprint $table) {
            $table->index(['ticket_id', 'type', 'status', 'created_at'], 'email_notif_ticket_type_status_idx');
            $table->index(['type', 'status', 'created_at'], 'email_notif_type_status_idx');
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->index('category_id', 'tickets_category_id_idx');
            $table->index('resolved_at', 'tickets_resolved_at_idx');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index('is_active', 'users_is_active_idx');
        });

        Schema::table('ticket_ratings', function (Blueprint $table) {
            $table->index('rating', 'ticket_ratings_rating_idx');
        });
    }

    public function down(): void
    {
        Schema::table('ticket_ratings', function (Blueprint $table) {
            $table->dropIndex('ticket_ratings_rating_idx');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_is_active_idx');
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex('tickets_resolved_at_idx');
            $table->dropIndex('tickets_category_id_idx');
        });

        Schema::table('email_notifications', function (Blueprint $table) {
            $table->dropIndex('email_notif_type_status_idx');
            $table->dropIndex('email_notif_ticket_type_status_idx');
        });
    }
};
