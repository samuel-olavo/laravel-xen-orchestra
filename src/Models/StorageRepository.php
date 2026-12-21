<?php

declare(strict_types=1);

namespace SamuelOlavo\XenOrchestra\Models;

use Psr\Http\Message\StreamInterface;
use SamuelOlavo\XenOrchestra\Concerns\DeletesObject;
use SamuelOlavo\XenOrchestra\Concerns\HasAlarms;
use SamuelOlavo\XenOrchestra\Concerns\HasMessages;
use SamuelOlavo\XenOrchestra\Concerns\HasTags;
use SamuelOlavo\XenOrchestra\Concerns\HasTasks;
use SamuelOlavo\XenOrchestra\Concerns\RunsActions;

/** A storage repository (SR). */
class StorageRepository extends Model
{
    use RunsActions;
    use DeletesObject;
    use HasAlarms;
    use HasMessages;
    use HasTags;
    use HasTasks;
    /** XO downloads the HTTP(S) URL into an ISO SR. */
    public function importVdiFromUrl(array $attributes, bool $sync = false): Task
    {
        return $this->action('import_vdi_from_url', $attributes, $sync);
    }

    public static function endpoint(): string
    {
        return 'srs';
    }

    public function name(): ?string
    {
        $name = $this->get('name_label');

        return is_string($name) ? $name : null;
    }

    public function size(): ?int
    {
        $size = $this->get('size');

        return is_numeric($size) ? (int) $size : null;
    }

    public function used(): ?int
    {
        $used = $this->get('physical_usage');

        return is_numeric($used) ? (int) $used : null;
    }

    /** Percentage of the SR in use, or null when either figure is missing. */
    public function usagePercentage(): ?float
    {
        $size = $this->size();
        $used = $this->used();

        if ($size === null || $used === null || $size === 0) {
            return null;
        }

        return round($used / $size * 100, 2);
    }

    public function scan(bool $sync = false): Task
    {
        return $this->action('scan', sync: $sync);
    }

    public function reclaimSpace(bool $sync = false): Task
    {
        return $this->action('reclaim_space', sync: $sync);
    }

    public function forget(bool $sync = false): Task
    {
        return $this->action('forget', sync: $sync);
    }

    /** XO 6.12 accepts format=vhd (default), raw or qcow2. Legacy raw remains available. */
    public function importVdi(StreamInterface $source, array $query = []): VirtualDisk
    {
        $response = $this->client->upload('POST', $this->path('vdis'), $source, $query);

        return new VirtualDisk((array) $response->json(), $this->client);
    }
}
