<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The notes grid orders by updated_at instead of created_at, and issues
     * exactly two query shapes from NoteController::index():
     *
     *   WHERE user_id = ? AND is_archived = false AND is_pinned = true
     *   ORDER BY updated_at DESC
     *
     *   WHERE user_id = ? AND is_archived = false AND is_pinned = false
     *   ORDER BY updated_at DESC
     *
     * With is_pinned in third position every equality predicate forms a
     * leading-edge prefix, so Postgres walks one contiguous index range that is
     * ALREADY sorted by updated_at — no sort node. Dropping is_pinned from the
     * index would force a filter-then-sort across pinned and unpinned rows.
     *
     * This also closes a pre-existing gap: create_notes_table declares no
     * indexes at all, and unlike MySQL, PostgreSQL does NOT auto-index a
     * foreign key column — so `notes` had no index on user_id either. This one
     * is leading-edge user_id, so it covers that too.
     */
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->index(
                ['user_id', 'is_archived', 'is_pinned', 'updated_at'],
                'notes_user_active_pinned_updated_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->dropIndex('notes_user_active_pinned_updated_index');
        });
    }
};
