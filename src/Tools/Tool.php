<?php

declare(strict_types=1);

namespace Exa\Tools;

use Closure;
use Exa\Internal\Wire;
use Exa\Search\SearchResponse;
use InvalidArgumentException;
use JsonSerializable;
use stdClass;
use Throwable;

/**
 * An executable Exa tool with a model-facing definition.
 */
readonly class Tool implements JsonSerializable
{
    /**
     * Define an executable tool for a model provider.
     *
     * @param string $name Function name presented to the model.
     * @param string $description Instructions explaining when to use the tool.
     * @param stdClass $jsonSchema JSON Schema for the model’s arguments.
     * @param Closure(stdClass): SearchResponse $execution Callback that validates arguments and calls Exa.
     * @param bool $search Whether to format Search results with notices or Contents results with fetch errors.
     * @param ToolFormat $format Provider format used when serializing the definition.
     */
    public function __construct(
        public string $name,
        public string $description,
        public stdClass $jsonSchema,
        private Closure $execution,
        private bool $search,
        private ToolFormat $format = ToolFormat::Neutral,
    ) {}

    /**
     * Reuse the same executable tool with a provider's definition.
     *
     * @internal
     * @param ToolFormat $format Provider format for the resulting tool definition.
     */
    public function for(ToolFormat $format): self
    {
        return new self($this->name, $this->description, $this->jsonSchema, $this->execution, $this->search, $format);
    }

    /**
     * Return the definition to send to the provider.
     */
    public function jsonSerialize(): stdClass
    {
        $base = ['name' => $this->name, 'description' => $this->description];
        $function = (object) [...$base, 'parameters' => $this->jsonSchema];

        return match ($this->format) {
            ToolFormat::Neutral => $function,
            ToolFormat::OpenAIChat => (object) ['type' => 'function', 'function' => $function],
            ToolFormat::OpenAIResponses => (object) [
                'type' => 'function',
                ...$base,
                'parameters' => $this->jsonSchema,
                'strict' => false,
            ],
            ToolFormat::Anthropic => (object) [...$base, 'input_schema' => $this->jsonSchema],
        };
    }

    /**
     * Validate and execute a tool call, returning the full Exa response.
     *
     * @param mixed $args Provider-supplied arguments as a decoded object or associative array.
     */
    public function execute(mixed $args): SearchResponse
    {
        $object = self::object($args) ?? throw new InvalidArgumentException('Tool arguments must be a JSON object.');

        return ($this->execution)($object);
    }

    /**
     * Format source text and metadata for a model.
     *
     * @param SearchResponse $response Exa response with results, Search notices, or Contents fetch statuses.
     */
    public function format(SearchResponse $response): string
    {
        $results = [];
        foreach ($response->results as $result) {
            $lines = [
                'Title: ' . ($result->title ?? 'N/A'),
                'URL: ' . $result->url,
                'Published: ' . ($result->publishedDate ?? 'N/A'),
                'Author: ' . ($result->author ?? 'N/A'),
            ];
            if ($result->summary !== null && $result->summary !== '') {
                $lines[] = 'Summary: ' . $result->summary;
            }
            if ($result->highlights !== []) {
                $lines[] = "Highlights:\n" . implode("\n", $result->highlights);
            }
            if ($result->highlights === [] && $result->text !== null && $result->text !== '') {
                $lines[] = 'Text: ' . $result->text;
            }

            $results[] = implode("\n", $lines);
        }

        $text = implode("\n\n---\n\n", $results);
        if ($this->search) {
            $text = $text === '' ? 'No search results found.' : $text;
            $notes = [];
            foreach ($response->notices as $notice) {
                if (!is_string($notice->message ?? null)) {
                    continue;
                }

                $notes[] = 'Note: ' . $notice->message;
            }

            return $notes === [] ? $text : implode("\n", $notes) . "\n\n" . $text;
        }

        $errors = implode("\n", $this->contentsErrors($response->statuses));
        if ($errors === '') {
            return $text === '' ? 'No contents found.' : $text;
        }

        return $text === '' ? $errors : $text . "\n\n" . $errors;
    }

    /**
     * Report failed URLs with the server's error code and guidance where available.
     *
     * @param list<stdClass> $statuses Status records from Contents.
     * @return list<string>
     */
    private function contentsErrors(array $statuses): array
    {
        $errors = [];
        foreach ($statuses as $status) {
            $id = Wire::string($status->id ?? null);
            if (($status->status ?? null) !== 'error' || $id === null) {
                continue;
            }

            $error = Wire::object($status->error ?? null);
            $tag = Wire::string($error->tag ?? null);
            $code = is_int($error->httpStatusCode ?? null) ? (string) $error->httpStatusCode : null;
            $label = $tag ?? ($code === null ? 'UNKNOWN_ERROR' : 'HTTP ' . $code);
            $guidance = $this->contentsErrorGuidance($tag ?? 'CRAWL_HTTP_' . ($code ?? ''));
            $line = 'Error fetching ' . $id . ': ' . $label;
            $errors[] = $guidance === null ? $line : $line . '. ' . $guidance;
        }

        return $errors;
    }

    private function contentsErrorGuidance(string $tag): ?string
    {
        return match ($tag) {
            'CRAWL_HTTP_404',
            'CRAWL_HTTP_410',
            'CRAWL_NOT_FOUND',
            'ENTITY_NOT_FOUND',
                => 'Exa could not retrieve this page. Search for another URL or source.',
            'CRAWL_HTTP_408',
            'CRAWL_TIMEOUT',
            'CRAWL_LIVECRAWL_TIMEOUT',
                => 'Fetching the page timed out. Retry once or use another source.',
            'CRAWL_HTTP_401' => 'This page needs a login. Use another source.',
            'CRAWL_HTTP_403',
            'SOURCE_NOT_AVAILABLE',
            'CRAWL_MODERATED_SEXUAL',
            'CRAWL_MODERATED_GAMBLING',
                => 'The site restricted access or the fetch was stopped. Use another source.',
            'CRAWL_HTTP_429' => 'The site is limiting requests. Try again later or use another source.',
            'CRAWL_EMPTY_CONTENT',
            'CRAWL_UNEXPECTED_CONTENT_TYPE',
            'CRAWL_HTML_TOO_LARGE',
            'CRAWL_RESPONSE_CONVERSION_ERROR',
                => 'Exa found no readable text. Use a different URL for this content.',
            'CRAWL_SSL_ERROR',
            'CRAWL_REDIRECT_LOOP',
                => 'The site has a redirect or certificate problem. Use another URL or source.',
            'CRAWL_NETWORK_ERROR' => 'The site could not be reached. Retry once or use another source.',
            default => preg_match('/^CRAWL_HTTP_5[0-9]{2}$/D', $tag) === 1
                ? 'The site returned a server error. Retry once or use another source.'
                : null,
        };
    }

    /**
     * Execute and format a tool call, including an error message on failure.
     *
     * @param mixed $args Provider-supplied arguments as a decoded object or associative array.
     */
    public function run(mixed $args): string
    {
        try {
            return $this->format($this->execute($args));
        } catch (Throwable $throwable) {
            return 'Error: ' . $throwable->getMessage();
        }
    }

    /**
     * Normalize a provider's list of records.
     *
     * @internal
     * @param mixed $value Decoded provider list to normalize.
     * @return list<stdClass>
     */
    public static function records(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        return array_values(array_filter(
            array_map(self::object(...), $value),
            static fn(?stdClass $item): bool => $item instanceof stdClass,
        ));
    }

    /**
     * Accept JSON-decoded records and PHP associative records.
     *
     * @internal
     * @param mixed $value Decoded provider value or associative array.
     */
    public static function object(mixed $value): ?stdClass
    {
        return match (true) {
            $value instanceof stdClass => $value,
            is_array($value) && (!array_is_list($value) || $value === []) => (object) $value,
            default => null,
        };
    }
}
