<?php

declare(strict_types=1);

// Compare local OpenAPI 3 exports without contacting an appliance.
function contractShape(mixed $value, array $schemas, array &$refs, bool $map = false): mixed
{
    if (!is_array($value)) {
        return $value;
    }
    if (!array_is_list($value)) {
        ksort($value);
    }
    foreach ($value as $key => $child) {
        if (!$map && in_array($key, ['example', 'examples', 'description', 'summary', 'externalDocs'], true)) {
            unset($value[$key]);
            continue;
        }
        if ($key === '$ref' && is_string($child) && str_starts_with($child, '#/components/schemas/')) {
            $name = substr($child, strlen('#/components/schemas/'));
            if (!isset($refs[$name])) {
                $refs[$name] = true;
                $refs[$name] = contractShape($schemas[$name] ?? null, $schemas, $refs);
            }
        }
        $value[$key] = contractShape($child, $schemas, $refs, in_array($key, ['properties', 'headers'], true));
    }

    return $value;
}

function readContract(string $file): array
{
    $doc = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    if (isset($doc['operations'], $doc['version']) && is_array($doc['operations'])) {
        return $doc;
    }
    if (empty($doc['paths']) || !is_array($doc['paths']) || !str_starts_with($doc['openapi'] ?? '', '3.')) {
        throw new RuntimeException('Expected an OpenAPI 3 document with paths.');
    }
    $operations = [];
    foreach ($doc['paths'] as $path => $item) {
        foreach ($item as $method => $op) {
            if (!in_array($method, ['get', 'put', 'post', 'patch', 'delete', 'head', 'options', 'trace'], true)) {
                continue;
            }
            $entry = ['deprecated' => $op['deprecated'] ?? false];
            foreach (['parameters', 'requestBody', 'responses', 'security'] as $section) {
                $value = $op[$section] ?? ($section === 'security' ? ($doc['security'] ?? []) : []);
                if ($section === 'parameters') {
                    $value = array_merge($item['parameters'] ?? [], $value);
                    usort($value, fn ($a, $b) => strcmp(($a['in'] ?? '').($a['name'] ?? ''), ($b['in'] ?? '').($b['name'] ?? '')));
                }
                $refs = [];
                $shape = contractShape($value, $doc['components']['schemas'] ?? [], $refs);
                ksort($refs);
                $entry[$section] = hash('sha256', json_encode([$shape, $refs], JSON_THROW_ON_ERROR));
            }
            $operations[strtoupper($method).' '.$path] = $entry;
        }
    }
    if (!$operations) {
        throw new RuntimeException('No HTTP operations found.');
    }
    ksort($operations);

    return ['version' => $doc['info']['version'] ?? 'unknown', 'operations' => $operations];
}

try {
    if ($argc === 3 && $argv[1] === '--snapshot') {
        echo json_encode(readContract($argv[2]), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), PHP_EOL;
        exit(0);
    }
    if ($argc !== 2 && $argc !== 3) {
        throw new RuntimeException('Usage: php tools/swagger.php [previous.json] current.json');
    }
    $old = readContract($argc === 3 ? $argv[1] : __DIR__.'/../tests/Fixtures/swagger-0.45.1.json');
    $new = readContract($argv[$argc - 1]);
    echo $old['version'].' -> '.$new['version'].PHP_EOL;
    $before = $old['operations'];
    $after = $new['operations'];
    $changes = 0;
    foreach (array_keys($before + $after) as $key) {
        if (!isset($before[$key])) {
            echo "+ $key\n";
        } elseif (!isset($after[$key])) {
            echo "- $key\n";
        } elseif ($diff = array_keys(array_diff_assoc($after[$key], $before[$key]))) {
            echo "~ $key (".implode(', ', $diff).")\n";
        } else {
            continue;
        }
        ++$changes;
    }
    echo count($after)." operations, $changes changes\n";
    exit($changes ? 1 : 0);
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(2);
}
