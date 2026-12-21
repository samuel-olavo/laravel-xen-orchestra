<?php

declare(strict_types=1);

namespace SamuelOlavo\XenOrchestra\Resources;

use SamuelOlavo\XenOrchestra\Models\AuditRecord;

/** @method AuditRecord find(string $id, array $fields = []) */
class AuditRecords extends Resource
{
    public function endpoint(): string
    {
        return 'plugins/audit/records';
    }

    public function modelClass(): string
    {
        return AuditRecord::class;
    }

    private ?string $cursor = null;

    public function from(string $cursor): static
    {
        $clone = clone $this;
        $clone->cursor = $cursor;

        return $clone;
    }

    public function query(): array
    {
        return parent::query() + ($this->cursor === null ? [] : ['from' => $this->cursor]);
    }
}
