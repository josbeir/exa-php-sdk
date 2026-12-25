# Monitor changes over time

| What you want to track | Use |
| --- | --- |
| New pages matching a recurring search | Search Monitors via `$exa->monitors` |
| Changes to pages whose URLs you already have | URL Monitors via `$exa->monitors` |
| Changes to named fields for known organizations | Agent Monitors via `$exa->agent->monitors` (beta) |
| New entities for an existing collection | [Webset Monitors](websets.md#schedule-recurring-searches) via `$exa->websets->monitors` |

## Schedule a search and receive a webhook

A Search Monitor runs a query on a schedule and sends newly discovered matches to your webhook. Replace the example webhook URL with an HTTPS endpoint your application controls.

```php
<?php

use Exa\Monitors\CreateMonitor;
use Exa\Monitors\MonitorSearch;
use Exa\Monitors\Trigger;
use Exa\Monitors\Webhook;

$monitors = $exa->monitors;
$monitor = $monitors->create(new CreateMonitor(
    search: new MonitorSearch('Updates to Belgian energy policy'),
    webhook: new Webhook('https://example.com/exa/webhook'),
    trigger: new Trigger('1d'),
));

echo $monitor->id, PHP_EOL;
```

Save the monitor ID. If the response includes a `webhookSecret`, store it securely for signature verification. See Exa's [Monitors guide](https://exa.ai/docs/monitors/quickstart) for webhook payloads, verification, and supported intervals.

### Inspect or change the schedule

Call `trigger($monitorId)` to run the search immediately. Read `runs->list($monitorId)` for recent runs or `runs->get($monitorId, $runId)` for a single run.

Supply only the fields you want to change in `UpdateMonitor`. For fields that allow clearing, passing `null` sends a JSON null. This example removes the recurring schedule.

```php
<?php

use Exa\Monitors\UpdateMonitor;

$monitor = $monitors->update($monitor->id, new UpdateMonitor(trigger: null));
```

The [Update a monitor reference](https://exa.ai/docs/reference/monitors/update-a-monitor) lists the fields you can update and their accepted values.

## Watch web pages for changes

Use a URL Monitor to track pages such as pricing tables or release notes. The first successful check records a baseline. Later checks compare against the previous copy and report changes to your webhook. Add instructions to report only the changes you care about.

```php
<?php

use Exa\Monitors\CreateUrlMonitor;
use Exa\Monitors\Trigger;
use Exa\Monitors\Webhook;

$monitors = $exa->monitors;
$monitor = $monitors->createUrl(new CreateUrlMonitor(
    webhook: new Webhook('https://example.com/exa/webhook'),
    url: 'https://example.com/pricing',
    instructions: 'Report changes to prices or included features.',
    trigger: new Trigger('1d'),
));
```

Use `urls` to watch up to 100 unique pages in one monitor. Save the monitor ID and store the returned `webhookSecret` securely. Call `updateUrl($monitor->id, new UpdateUrlMonitor(...))` to change the pages, schedule, or instructions. Pass `instructions: null` to clear the filter. Changing or clearing instructions starts a new baseline. [Exa URL Monitors](https://exa.ai/docs/monitors/url-monitors)

To list URL Monitors, pass `new MonitorPageOptions(MonitorListType::Url)` to `list()`, `listAll()`, or `getAll()`. Use `MonitorListType::All` to include Search Monitors as well. Exa lists Search Monitors by default.

### Read the page checks

Use the run ID from the webhook or `$monitors->runs->list($monitor->id)`. A completed run can include individual page failures. Read `urlResults` to see which pages changed and which checks failed.

```php
<?php

use Exa\Monitors\UrlRunOptions;

$run = $monitors->runs->getUrl($monitor->id, $runId, new UrlRunOptions(limit: 25));
$page = $run->urlResults;

foreach ($page?->data ?? [] as $check) {
    if ($check->hasChange) {
        echo $check->url, PHP_EOL, $check->diff, PHP_EOL;
    } elseif ($check->error !== null) {
        echo $check->url, ' ', $check->error->tag ?? 'Unknown error', PHP_EOL;
    }
}

if ($page !== null && $page->hasMore) {
    $nextRun = $monitors->runs->getUrl(
        $monitor->id,
        $runId,
        new UrlRunOptions(cursor: $page->nextCursor, limit: 25),
    );
}
```

Set `hasChange: true` to read only changed pages, or `hasChange: false` for unchanged and failed pages. Keep the same filter when you pass a continuation cursor. For a changed page, read `content` for the summary and `diff` for the text changes. [URL Monitor results and pagination](https://exa.ai/docs/monitors/url-monitors#read-the-results)

## Track fields for known entities

An Agent Monitor tracks a set of fields for named entities. The PHP client adds the preview header when you call this beta resource.

```php
<?php

use Exa\Agent\Monitors\CreateMonitor;
use Exa\Agent\Monitors\Entity;
use Exa\Agent\Monitors\Field;

$monitors = $exa->agent->monitors;
$monitor = $monitors->create(new CreateMonitor(
    cadence: '7d',
    entities: [new Entity('PHP Foundation', 'thephp.foundation')],
    fields: [new Field('announcements', 'Recent announcements published by the foundation.')],
));

echo $monitor->id, PHP_EOL;
```

Use the monitor ID to read its progress with `get()`. The subclients expose the tracked data.

| Subclient | What it does |
| --- | --- |
| `entities` | Add or list tracked entities |
| `changes` | Read field changes, optionally since a timestamp |
| `backtests` | Run the same kind of extraction over a past time window |

For retryable creation, pass an `idempotencyKey` generated for that logical operation and reuse it when retrying. To see the beta workflow end to end, refer to Exa's [Agent Monitors example](https://github.com/exa-labs/exa-js#agent-monitors-beta).
