<?php

declare(strict_types=1);

namespace SamuelOlavo\XenOrchestra\Models;

class BackupJob extends Model
{
    use \SamuelOlavo\XenOrchestra\Concerns\UpdatesObject;
    use \SamuelOlavo\XenOrchestra\Concerns\DeletesObject;

    public static function endpoint(): string
    {
        return 'backup-jobs';
    }
}
