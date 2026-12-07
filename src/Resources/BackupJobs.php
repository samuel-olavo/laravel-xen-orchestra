<?php

declare(strict_types=1);

namespace SamuelOlavo\XenOrchestra\Resources;

use SamuelOlavo\XenOrchestra\Models\BackupJob;

/** @method BackupJob find(string $id, array $fields = []) */
class BackupJobs extends Resource
{
    public function endpoint(): string
    {
        return 'backup-jobs';
    }

    public function modelClass(): string
    {
        return BackupJob::class;
    }

    /** Returns the new identity without an implicit refresh. */
    public function create(array $attributes): BackupJob
    {
        return new BackupJob((array) $this->client->post($this->endpoint(), $attributes), $this->client);
    }
}
