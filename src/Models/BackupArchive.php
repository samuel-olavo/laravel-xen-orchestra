<?php

declare(strict_types=1);

namespace SamuelOlavo\XenOrchestra\Models;

use SamuelOlavo\XenOrchestra\Client\Response;
use SamuelOlavo\XenOrchestra\Concerns\RunsActions;

class BackupArchive extends Model
{
    use RunsActions;

    public static function endpoint(): string
    {
        return 'backup-archives';
    }

    public function partitions(string $diskId): array
    {
        return (array) $this->client->get($this->path('disks', rawurlencode($diskId), 'partitions'));
    }

    public function files(string $diskId, ?string $path = null, ?string $partitionId = null): array
    {
        return (array) $this->client->get($this->diskPath($diskId, $partitionId).'/files', ['path' => $path]);
    }

    /** Stream selected files as ZIP or TGZ, without buffering the archive. */
    public function downloadFiles(string $diskId, array $paths, string $format = 'zip', ?string $partitionId = null): Response
    {
        if (! in_array($format, ['zip', 'tgz'], true)) {
            throw new \InvalidArgumentException('Backup file downloads support zip or tgz.');
        }
        if ($paths === [] || array_filter($paths, static fn ($path) => ! is_string($path) || $path === '') !== []) {
            throw new \InvalidArgumentException('At least one non-empty file path is required.');
        }

        return $this->client->download($this->diskPath($diskId, $partitionId).'/files.'.$format, ['paths' => $paths]);
    }

    private function diskPath(string $diskId, ?string $partitionId): string
    {
        $path = $this->path('disks', rawurlencode($diskId));

        return $partitionId === null ? $path : $path.'/partitions/'.rawurlencode($partitionId);
    }

    /** Mount a backup disk as a read-only SR. Requires an administrator. */
    public function mountLiveDisk(array $attributes, bool $sync = false): Task
    {
        return $this->action('mount_live_disk', $attributes, $sync);
    }

    public function unmountLiveDisk(string $liveDiskId, bool $sync = false): Task
    {
        $payload = $this->client->post(
            $this->path('live_disks', rawurlencode($liveDiskId), 'actions', 'unmount'),
            [],
            $sync ? ['sync' => true] : [],
        );

        return Task::fromActionResponse($payload, $this->client, $sync);
    }

    public function healthCheck(string $srId, bool $sync = false): Task
    {
        return $this->action('health_check', ['srId' => $srId], $sync);
    }
}
