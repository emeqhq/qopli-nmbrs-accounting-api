<?php

declare(strict_types=1);

const SCHEMAS = [
    'SalesInvoices.xsd'    => '4b878ce9b70fe1de402ec9e31d7043057fcaa4c6569ee3cd2ff8fdc0cad4c032',
    'PurchaseInvoices.xsd' => 'fc85574b38e15b9a01b5e707f94bdfa6c5cd8bbaad92a6d21d03295cb3e4beda',
];

foreach (SCHEMAS as $name => $sha256) {
    $path = __DIR__ . "/Fixtures/{$name}";
    $url  = "https://api.yukiworks.nl/schemas/{$name}";

    if (is_file($path) && hash_file('sha256', $path) === $sha256) {
        echo "{$name}: aanwezig\n";

        continue;
    }

    $schema = file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 30]]));

    if (false === $schema) {
        fwrite(STDERR, "{$name}: ophalen van {$url} is mislukt.\n");

        exit(1);
    }

    if (hash('sha256', $schema) !== $sha256) {
        fwrite(STDERR, "{$name}: de sha256 van {$url} klopt niet, het schema is gewijzigd. Verwacht {$sha256}, kreeg " . hash('sha256', $schema) . ".\n");

        exit(1);
    }

    if (false === file_put_contents($path, $schema)) {
        fwrite(STDERR, "{$name}: opslaan is mislukt.\n");

        exit(1);
    }

    echo "{$name}: opgehaald\n";
}
