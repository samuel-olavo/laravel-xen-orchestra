<?php

declare(strict_types=1);

namespace SamuelOlavo\XenOrchestra\Resources;

use SamuelOlavo\XenOrchestra\Client\XenOrchestraClient;

final class V2v
{
    public function __construct(private XenOrchestraClient $client)
    {
    }

    public function status(): array
    {
        return (array) $this->client->get('v2v/status');
    }

    /** Source credentials are supplied per request and not retained by this resource. */
    public function inventory(array $attributes): array
    {
        return (array) $this->client->post('v2v/inventory', $attributes);
    }
}
