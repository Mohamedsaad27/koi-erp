<?php

namespace App\Shared\Audit;

/**
 * A model that can describe itself safely for the audit trail.
 */
interface HasAuditSnapshot
{
    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array;
}
