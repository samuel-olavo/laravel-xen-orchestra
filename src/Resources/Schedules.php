<?php

declare(strict_types=1);

namespace SamuelOlavo\XenOrchestra\Resources;

use SamuelOlavo\XenOrchestra\Models\Schedule;

/** @method Schedule find(string $id, array $fields = []) */
class Schedules extends Resource
{
    public function endpoint(): string
    {
        return 'schedules';
    }

    public function modelClass(): string
    {
        return Schedule::class;
    }

    /** Returns the new identity without an implicit refresh. */
    public function create(array $attributes): Schedule
    {
        return new Schedule((array) $this->client->post($this->endpoint(), $attributes), $this->client);
    }
}
