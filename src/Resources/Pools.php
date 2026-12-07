<?php

declare(strict_types=1);

namespace SamuelOlavo\XenOrchestra\Resources;

use SamuelOlavo\XenOrchestra\Models\Pool;

/**
 * `/pools`
 *
 * @method Pool find(string $id, array $fields = [])
 */
class Pools extends Resource
{
    /** Requires the SDN plugin; this operation spans pools and has no pool ID in its path. */
    public function createPrivateNetwork(array $attributes, bool $sync = false): \SamuelOlavo\XenOrchestra\Models\Task
    {
        $payload = $this->client->post(
            'plugins/sdn-controller/pools/actions/create_private_network',
            $attributes,
            $sync ? ['sync' => true] : [],
        );

        return \SamuelOlavo\XenOrchestra\Models\Task::fromActionResponse($payload, $this->client, $sync);
    }

    public function endpoint(): string
    {
        return 'pools';
    }

    public function modelClass(): string
    {
        return Pool::class;
    }
}
