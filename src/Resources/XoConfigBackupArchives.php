<?php

declare(strict_types=1);

namespace SamuelOlavo\XenOrchestra\Resources;

use SamuelOlavo\XenOrchestra\Models\XoConfigBackupArchive;

/** @method XoConfigBackupArchive find(string $id, array $fields = []) */
class XoConfigBackupArchives extends Resource
{
    public function endpoint(): string
    {
        return 'xo-config-backup-archives';
    }

    public function modelClass(): string
    {
        return XoConfigBackupArchive::class;
    }
}
