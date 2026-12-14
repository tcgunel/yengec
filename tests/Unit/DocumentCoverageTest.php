<?php

declare(strict_types=1);

/**
 * Compares the client with Yengeç's OpenAPI document, so nothing in it is
 * left out: every operation (method + path) is in OPERATIONS, and every
 * query parameter and request-body field (nested ones included) is named in
 * the resource class of the operation's tag.
 *
 * The document is Yengeç's and is not shipped here. Point YENGEC_OPENAPI at
 * a copy (e.g. openapi/yengec-api-tr.json, gitignored) to run it.
 */
$document = getenv('YENGEC_OPENAPI') ?: __DIR__.'/../../openapi/yengec-api-tr.json';

const TAG_FILES = [
    'Ürün' => 'Products.php',
    'Sipariş' => 'Orders.php',
    'Sipariş Kargo' => 'Orders.php',
    'Müşteri' => 'Customers.php',
    'Rapor' => 'Reports.php',
    'Etiket' => 'Tags.php',
    'Depo' => 'Warehouses.php',
    'Ürün Kategorisi' => 'ProductCategories.php',
];

/**
 * @return array<string, mixed>
 */
function openapi(string $path): array
{
    return json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
}

/**
 * @param  array<string, mixed>  $doc
 * @param  array<string, mixed>  $node
 * @return array<string, mixed>
 */
function deref(array $doc, array $node): array
{
    while (isset($node['$ref'])) {
        $ref = (string) $node['$ref'];
        $node = $doc;

        foreach (explode('/', substr($ref, 2)) as $part) {
            $node = $node[$part];
        }
    }

    return $node;
}

/**
 * Every property name in a schema, nested objects and array items included.
 *
 * @param  array<string, mixed>  $doc
 * @param  array<string, mixed>  $schema
 * @return list<string>
 */
function fields(array $doc, array $schema): array
{
    $schema = deref($doc, $schema);
    $names = [];

    foreach ($schema['properties'] ?? [] as $name => $property) {
        $names[] = (string) $name;
        $names = [...$names, ...fields($doc, $property)];
    }

    if (isset($schema['items']) && is_array($schema['items'])) {
        $names = [...$names, ...fields($doc, $schema['items'])];
    }

    return $names;
}

it('wraps exactly the operations of the document', function () use ($document): void {
    $doc = openapi($document);
    $documented = [];

    foreach ($doc['paths'] as $path => $operations) {
        foreach ($operations as $method => $operation) {
            $documented[] = strtoupper($method).' '.$path;
        }
    }

    $wrapped = array_map(fn (array $op): string => $op[0].' '.$op[1], array_values(OPERATIONS));

    expect(array_diff($documented, $wrapped))->toBe([], 'documented but not wrapped')
        ->and(array_diff($wrapped, $documented))->toBe([], 'wrapped but not documented');
})->skip(fn () => ! is_file($document), 'YENGEC_OPENAPI not set');

it('names every documented query parameter and body field', function () use ($document): void {
    $doc = openapi($document);
    $src = __DIR__.'/../../src/Resources/';
    $missing = [];

    foreach ($doc['paths'] as $path => $operations) {
        foreach ($operations as $method => $operation) {
            $file = TAG_FILES[$operation['tags'][0]];
            $code = file_get_contents($src.$file).file_get_contents($src.'Resource.php');
            $names = [];

            foreach ($operation['parameters'] ?? [] as $parameter) {
                $parameter = deref($doc, $parameter);

                if ($parameter['in'] === 'query') {
                    $names[] = $parameter['name'];
                }
            }

            if (isset($operation['requestBody']['content']['application/json']['schema'])) {
                $names = [...$names, ...fields($doc, $operation['requestBody']['content']['application/json']['schema'])];
            }

            foreach (array_unique($names) as $name) {
                if (! preg_match('/\b'.preg_quote($name, '/').'\b/', (string) $code)) {
                    $missing[] = strtoupper($method)." {$path}: {$name} ({$file})";
                }
            }
        }
    }

    expect($missing)->toBe([]);
})->skip(fn () => ! is_file($document), 'YENGEC_OPENAPI not set');
