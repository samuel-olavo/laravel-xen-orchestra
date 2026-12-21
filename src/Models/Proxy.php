<?php

declare(strict_types=1);

namespace SamuelOlavo\XenOrchestra\Models;

class Proxy extends Model
{
    use \SamuelOlavo\XenOrchestra\Concerns\DeletesObject;
    use \SamuelOlavo\XenOrchestra\Concerns\UpdatesObject;
    use \SamuelOlavo\XenOrchestra\Concerns\RunsActions;
    public static function endpoint(): string
    {
        return 'proxies';
    }

    public function health(): array
    {
        return (array) $this->client->get($this->path('health'));
    }

    /** XO selects the updater channel before reading its state. */
    public function applianceUpdaterState(): array
    {
        return (array) $this->client->get($this->path('appliance_updater_state'));
    }

    public function upgrade(array $options = [], bool $sync = false): Task
    {
        return $this->action('upgrade', $options, $sync);
    }
}
