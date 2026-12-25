<?php

declare(strict_types=1);

if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/websets/v0/')) {
    header('Content-Type: application/json');
    echo match ($_SERVER['REQUEST_URI']) {
        '/websets/v0/imports' => '{"id":"i","status":"pending","uploadUrl":"https://storage.example.test/signed"}',
        '/websets/v0/imports/i' => '{"id":"i","status":"completed"}',
        '/websets/v0/websets' => '{"id":"set","status":"running"}',
        '/websets/v0/websets/set' => '{"id":"set","status":"idle"}',
        '/websets/v0/websets/set/items' => '{"data":[{"id":"a"}],"hasMore":true,"nextCursor":"b"}',
        '/websets/v0/websets/set/items?cursor=b' => '{"data":[{"id":"b"}],"hasMore":false}',
        default => '{}',
    };
    return;
}

if (($_SERVER['HTTP_ACCEPT'] ?? '') !== 'text/event-stream') {
    header('Content-Type: application/json');
    echo '{"results":[{"url":"https://example.test/loopback"}]}';
    return;
}

header('Content-Type: text/event-stream');
if (($_GET['scenario'] ?? '') === 'startup-delay') {
    usleep(300_000);
}

echo "data: {\"choices\":[{\"delta\":{\"content\":\"first\"}}]}\n";
flush();
echo "\n";
flush();
usleep(300_000);
echo "data: {\"choices\":[{\"delta\":{\"content\":\"second\"}}]}\n\ndata: [DONE]\n\n";
flush();
