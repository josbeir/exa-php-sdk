<?php

declare(strict_types=1);

namespace Exa\Websets\Events;

/**
 * Event names for subscriptions, event filters and delivery attempts.
 */
enum EventType: string
{
    case WebsetCreated = 'webset.created';
    case WebsetDeleted = 'webset.deleted';
    case WebsetPaused = 'webset.paused';
    case WebsetIdle = 'webset.idle';
    case WebsetSearchCreated = 'webset.search.created';
    case WebsetSearchCanceled = 'webset.search.canceled';
    case WebsetSearchCompleted = 'webset.search.completed';
    case WebsetSearchUpdated = 'webset.search.updated';
    case ImportCreated = 'import.created';
    case ImportCompleted = 'import.completed';
    case WebsetItemCreated = 'webset.item.created';
    case WebsetItemEnriched = 'webset.item.enriched';
    case MonitorCreated = 'monitor.created';
    case MonitorUpdated = 'monitor.updated';
    case MonitorDeleted = 'monitor.deleted';
    case MonitorRunCreated = 'monitor.run.created';
    case MonitorRunCompleted = 'monitor.run.completed';
    case WebsetExportCreated = 'webset.export.created';
    case WebsetExportCompleted = 'webset.export.completed';
}
