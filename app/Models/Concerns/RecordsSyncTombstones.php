<?php

namespace App\Models\Concerns;

use App\Models\Api\SyncTombstone;

/**
 * Phase 9: when a business record is deleted, leave a tombstone so mobile devices
 * syncing incrementally learn about the deletion. The model sets SYNC_ENTITY.
 */
trait RecordsSyncTombstones
{
    public static function bootRecordsSyncTombstones(): void
    {
        static::deleted(function ($model) {
            if (! $model->businessid) {
                return;
            }
            try {
                SyncTombstone::create([
                    'businessid' => (string) $model->businessid,
                    'entity' => static::SYNC_ENTITY,
                    'record_id' => (string) $model->getKey(),
                    'deleted_by' => auth()->id(),
                    'deleted_at' => now(),
                ]);
            } catch (\Throwable $e) {
                report($e); // never block a delete because of the sync log (e.g. table not migrated yet)
            }
        });
    }
}
