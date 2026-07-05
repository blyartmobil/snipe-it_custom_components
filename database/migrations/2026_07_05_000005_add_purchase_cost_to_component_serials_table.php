<?php

use Database\Migrations\Concerns\BackfillsComponentSerialMetadata;
use Illuminate\Database\Migrations\Migration;

/**
 * Retained for migration ordering on installs that ran the original split migrations.
 * Column creation and data backfill now live in 2026_07_05_000004.
 */
return new class extends Migration
{
    use BackfillsComponentSerialMetadata;

    public function up(): void
    {
        if (! $this->componentSerialsTableExists()) {
            return;
        }

        $this->ensureComponentSerialMetadataColumns();
        $this->backfillComponentSerialMetadataFromComponents();
    }

    public function down(): void
    {
        // No-op: handled by 2026_07_05_000004 down().
    }
};
