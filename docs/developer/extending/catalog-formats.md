# Catalogue file formats

> **Who is this for:** developers adding a file format for the catalogue's import and export.
> **What you will know:** how to write and register a format.

The catalogue decides the columns and the cells of an export and reads them back on import
([Import and export](../../user/catalog/import-export.md)). A format only turns rows of text into a file and a file
into rows. CSV ships; a host adds another with one PHP class.

| `@api` type | Role |
|-------------|------|
| `Catalog\Application\Transfer\CatalogFormatInterface` | Writes rows to a stream and reads them from a file; its key is the file extension. |

## A tab-separated format

```php
// src/Catalog/TsvFormat.php
<?php

declare(strict_types=1);

namespace App\Catalog;

use Yiggle\Hive\Catalog\Application\Transfer\CatalogFormatInterface;

final readonly class TsvFormat implements CatalogFormatInterface
{
    public static function key(): string
    {
        return 'tsv';
    }

    public function mimeType(): string
    {
        return 'text/tab-separated-values';
    }

    public function write(iterable $rows, $stream): void
    {
        foreach ($rows as $row) {
            fwrite($stream, implode("\t", $row) . "\n");
        }
    }

    public function read(string $path): iterable
    {
        foreach (file($path, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            yield explode("\t", $line);
        }
    }
}
```

With autoconfiguration the interface registers the service; keys are unique. An uploaded file is read by the format
whose key is its extension, and `?format=tsv` exports in it. Throw a `\RuntimeException` from `read()` when a file
is not of the format: the editor is asked for another file.
