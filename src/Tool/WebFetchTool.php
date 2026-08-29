<?php

declare(strict_types=1);

namespace Switon\Search\Tool;

use Switon\Ai\AgentInterface;
use Switon\Ai\ToolCall;
use Switon\Ai\ToolSchema;
use Switon\Core\Attribute\Autowired;
use Switon\Core\Lazy;
use Switon\Search\WebFetchInterface;
use Switon\Tooling\AbstractTool;

/**
 * Limit the content preview while preserving status and page metadata.
 *
 * @see \Switon\Tooling\AbstractTool::spillField() Oversized content and preview (switon/tooling)
 */
class WebFetchTool extends AbstractTool
{
    /** Discovery also runs in applications that only use curl-backed sites. */
    #[Autowired] protected WebFetchInterface|Lazy $webFetch;

    public function schema(string $name): ToolSchema
    {
        return $this->schema ??= new ToolSchema(
            $this,
            description: 'Fetch a URL and return readable page text or the raw response body.',
            properties: [
                'url' => [
                    'type' => 'string',
                    'description' => 'Absolute HTTP or HTTPS URL.',
                ],
                'raw' => [
                    'type' => 'boolean',
                    'description' => 'Skip HTML extraction and JSON formatting. Output limits still apply.',
                    'default' => false,
                ],
            ],
            required: ['url'],
        );
    }

    public function call(AgentInterface $agent, ToolCall $call, array $arguments): mixed
    {
        $payload = $this->webFetch->fetch(
            $arguments['url'],
            fn (): bool => $agent->isCancelled() || $call->cancelled,
            $arguments['raw'] ?? false,
        );

        $payload['content'] = $this->spillField($payload['content'], $call->id, $agent, 'content');

        return $payload;
    }

    /**
     * @param array<string, mixed> $arguments
     */
    public function isReadonly(string $name, array $arguments): bool
    {
        return true;
    }
}
