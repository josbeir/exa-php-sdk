# Build Websets

A Webset collects matching entities over time. Use the [quickstart](quickstart.md) to create the Exa client. Preview how Exa interprets a query, then start a search and wait for the collection to become idle.

```php
<?php

use Exa\Websets\CreateWebset;
use Exa\Websets\Entity;
use Exa\Websets\EntityType;
use Exa\Websets\PreviewWebset;
use Exa\Websets\Searches\CreateSearch;

$sets = $exa->websets;
$query = 'AI startups based in Belgium';
$entity = new Entity(EntityType::Company);
$preview = $sets->preview(new PreviewWebset($query, 25, $entity), search: true);
echo count($preview->items), PHP_EOL;

$set = $sets->create(new CreateWebset(search: new CreateSearch($query, 25, $entity)));
$sets->waitUntilIdle($set->id, timeoutMs: 120_000);
$expanded = $sets->get($set->id, expand: ['items']);
foreach ($expanded->items ?? [] as $item) {
    echo $item->properties?->url, PHP_EOL;
}
```

Polling checks every second and has no overall deadline by default. Pass an interval in milliseconds with `intervalMs` or observe each status with `onPoll`. Set an HTTP timeout separately in your [transport](transport.md).

Use `list()` for one page, `listAll()` for a lazy iterator and `getAll()` to collect all pages. Pass `new UpdateWebset(metadata: null)` to `update()` to clear metadata. Use `cancel()` to stop work or `delete()` to remove the collection. All accept the Webset ID as their first argument for single-resource operations.

For priority, pass `options: new RequestOptions(headers: ['x-exa-websets-priority' => 'high'])` to creation calls. See the [official Websets client](https://github.com/exa-labs/exa-js/tree/v2.31.0/src/websets) for related examples and schemas.
