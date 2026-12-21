<?php

declare(strict_types=1);

namespace SamuelOlavo\XenOrchestra\Models;

class XoConfigBackupArchive extends Model
{
    use \SamuelOlavo\XenOrchestra\Concerns\RunsActions;
    public static function endpoint(): string
    {
        return 'xo-config-backup-archives';
    }

    public function restore(bool $sync = false): Task
    {
        return $this->action('restore', [], $sync);
    }
}
