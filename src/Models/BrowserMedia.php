<?php

declare(strict_types=1);

namespace SamuelOlavo\XenOrchestra\Models;

use SamuelOlavo\XenOrchestra\Concerns\RunsActions;

/** An existing browser media session; transport of the ISO is managed separately. */
class BrowserMedia extends Model
{
    use RunsActions;

    public static function endpoint(): string
    {
        return 'browser-media';
    }

    public function eject(bool $sync = false): Task
    {
        return $this->action('eject', sync: $sync);
    }
}
