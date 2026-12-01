<?php

declare(strict_types=1);

namespace Lapis\OpeningHours;

use Lapis\Content\BlockRepository;
use Lapis\Events\PageRendered;
use Tempest\EventBus\EventHandler;

use function array_key_exists;
use function json_encode;

use const JSON_HEX_TAG;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

/**
 * Adds schema.org OpeningHoursSpecification to every page while the global
 * `opening_hours` block has a published value. Shows how plugins use events.
 */
final readonly class AddOpeningHoursJsonLd
{
    /** The published blocks, where the hours are. */
    public function __construct(
        private BlockRepository $blocks,
    ) {}

    /** Adds the JSON-LD to the page's <head>, once there are hours. */
    #[EventHandler]
    public function __invoke(PageRendered $event): void
    {
        $rows = Hours::sanitize($this->blocks->value(BlockRepository::GLOBAL, 'opening_hours'));

        if (null === $rows) {
            return;
        }

        $spec = [];

        foreach ($rows as $row) {
            if (array_key_exists('closed', $row)) {
                continue;
            }

            $spec[] = ['@type' => 'OpeningHoursSpecification', 'description' => $row['days'], 'opens' => $row['open'] ?? '', 'closes' => $row['close'] ?? ''];
        }

        $json = json_encode(
            ['@context' => 'https://schema.org', '@type' => 'LocalBusiness', 'openingHoursSpecification' => $spec],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG,
        );

        $event->addToHead("<script type=\"application/ld+json\">{$json}</script>\n");
    }
}
