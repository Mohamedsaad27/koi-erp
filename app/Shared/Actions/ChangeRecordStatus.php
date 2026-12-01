<?php

namespace App\Shared\Actions;

use App\Shared\Audit\HasAuditSnapshot;
use App\Shared\Audit\RecordAudit;
use App\Shared\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Archives or restores a master-data record (archive-only lifecycle, no deletes).
 * Feature modules call it after their own eligibility checks. Audited as
 * "{auditPrefix}.archived" / "{auditPrefix}.restored".
 */
class ChangeRecordStatus
{
    public function __construct(private readonly RecordAudit $audit) {}

    /**
     * @template TModel of Model&HasAuditSnapshot
     *
     * @param  TModel  $record
     * @return TModel
     */
    public function handle(Model&HasAuditSnapshot $record, RecordStatus $status, string $auditPrefix, ?string $reason = null): Model
    {
        return DB::transaction(function () use ($record, $status, $auditPrefix, $reason) {
            /** @var Model&HasAuditSnapshot $locked */
            $locked = $record->newQuery()->lockForUpdate()->findOrFail($record->getKey());

            if ($locked->getAttribute('status') === $status) {
                return $locked;
            }

            $before = $locked->auditSnapshot();
            $locked->setAttribute('status', $status);
            $locked->save();

            $this->audit->handle(
                $auditPrefix.($status === RecordStatus::Archived ? '.archived' : '.restored'),
                $locked,
                before: $before,
                after: $locked->auditSnapshot(),
                reason: $reason,
            );

            return $locked;
        });
    }
}
