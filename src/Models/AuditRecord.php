<?php

declare(strict_types=1);

namespace SamuelOlavo\XenOrchestra\Models;

class AuditRecord extends Model
{
    public static function endpoint(): string
    {
        return 'plugins/audit/records';
    }
}
