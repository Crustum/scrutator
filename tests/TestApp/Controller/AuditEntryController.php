<?php
declare(strict_types=1);

namespace TestApp\Controller;

use TestApp\Model\Entity\AuditEntry;

/**
 * Audit entry binding scan target.
 */
class AuditEntryController
{
    /**
     * Show an audit entry resolved from the route.
     *
     * @param \TestApp\Model\Entity\AuditEntry $auditEntry Audit entry
     * @return void
     */
    public function show(AuditEntry $auditEntry): void
    {
    }
}
