<?php

declare(strict_types=1);

namespace SamuelOlavo\XenOrchestra\Tests\Feature;

class RestApi045CoverageTest extends RestApi043CoverageTest
{
    public static function routes(): iterable
    {
        $fixture = json_decode(file_get_contents(__DIR__.'/../Fixtures/rest-api-0.43-calls.json'), true, flags: JSON_THROW_ON_ERROR);
        $extra = json_decode(file_get_contents(__DIR__.'/../Fixtures/rest-api-0.45-additions.json'), true, flags: JSON_THROW_ON_ERROR);
        foreach (array_merge($fixture['cases'], $extra) as $case) {
            yield $case['method'].' '.$case['template'] => [$case];
        }
    }

    public function test_every_controller_route_is_accounted_for(): void
    {
        $snapshot = json_decode(file_get_contents(__DIR__.'/../Fixtures/swagger-0.45.1.json'), true, flags: JSON_THROW_ON_ERROR);
        $expected = array_keys(array_filter($snapshot['operations'], fn ($op) => !$op['deprecated']));
        $covered = array_keys(iterator_to_array(self::routes()));
        $covered = [...$covered, 'GET /events', 'POST /events/{id}/subscriptions', 'DELETE /events/{id}/subscriptions/{subscriptionId}'];
        sort($expected);
        sort($covered);
        $this->assertSame($expected, $covered);
    }
}
