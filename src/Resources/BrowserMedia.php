<?php

declare(strict_types=1);

namespace SamuelOlavo\XenOrchestra\Resources;

use SamuelOlavo\XenOrchestra\Models\BrowserMedia as BrowserMediaModel;

/** @method BrowserMediaModel find(string $id, array $fields = []) */
class BrowserMedia extends Resource
{
    public function endpoint(): string
    {
        return 'browser-media';
    }

    public function modelClass(): string
    {
        return BrowserMediaModel::class;
    }
}
