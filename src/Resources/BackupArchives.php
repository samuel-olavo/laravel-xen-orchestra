<?php

declare(strict_types=1);

namespace SamuelOlavo\XenOrchestra\Resources;

use SamuelOlavo\XenOrchestra\Models\BackupArchive;

/** @method BackupArchive find(string $id, array $fields = []) */
class BackupArchives extends Resource
{
    public function endpoint(): string
    {
        return 'backup-archives';
    }

    public function modelClass(): string
    {
        return BackupArchive::class;
    }

    public function deleteMany(array $ids, bool $immediate = false, bool $sync = false): \SamuelOlavo\XenOrchestra\Models\Task
    {
        if ($ids === [] || !array_is_list($ids)) {
            throw new \InvalidArgumentException('Provide a non-empty list of archive IDs.');
        }
        foreach ($ids as $id) {
            if (!is_string($id) || $id === '') {
                throw new \InvalidArgumentException('Archive IDs must be non-empty strings.');
            }
        }

        $payload = $this->client->post(
            $this->endpoint().'/actions/delete',
            compact('ids', 'immediate'),
            $sync ? ['sync' => true] : [],
        );

        return \SamuelOlavo\XenOrchestra\Models\Task::fromActionResponse($payload, $this->client, $sync);
    }
}
