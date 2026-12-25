<?php

namespace App\Support\Extensions;

use Illuminate\Support\HtmlString;

class ExtensionSlots
{
    /** @var array<string, list<array{priority: int, renderer: callable}>> */
    protected array $slots = [];

    /**
     * Register a renderer callback for a named view extension slot.
     *
     * Renderers are responsible for escaping any untrusted values from $context.
     */
    public function register(string $slot, callable $renderer, int $priority = 10): void
    {
        $this->slots[$slot][] = [
            'priority' => $priority,
            'renderer' => $renderer,
        ];
    }

    /**
     * Render all callbacks registered for a slot in ascending priority order.
     *
     * @param  array<string, mixed>  $context
     */
    public function render(string $slot, array $context = []): HtmlString
    {
        $entries = $this->slots[$slot] ?? [];

        if ($entries === []) {
            return new HtmlString('');
        }

        usort($entries, fn (array $a, array $b): int => $a['priority'] <=> $b['priority']);

        $output = '';

        foreach ($entries as $entry) {
            $output .= (string) ($entry['renderer'])($context);
        }

        return new HtmlString($output);
    }
}
