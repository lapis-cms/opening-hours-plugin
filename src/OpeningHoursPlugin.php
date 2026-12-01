<?php

declare(strict_types=1);

namespace Lapis\OpeningHours;

use Closure;
use Lapis\Data\Columns\Date;
use Lapis\Data\Columns\Text as TextColumn;
use Lapis\Data\Table;
use Lapis\Plugins\BlockType;
use Lapis\Plugins\Extend;
use Lapis\Plugins\Plugin;
use Lapis\Settings\Fields\Rows;
use Lapis\Settings\Fields\Text;
use Lapis\Settings\Fields\Time;
use Lapis\Settings\Fields\Toggle;
use Override;
use Tempest\Http\Request;
use Tempest\Http\Response;

/**
 * The opening hours plugin. Use in a template:
 *
 *   <x-block type="hours" name="opening_hours" global>Coming soon…</x-block>
 */
final class OpeningHoursPlugin implements Plugin
{
    /** The plugin's name: the key of its texts and of `plugins:` in lapis.config.php. */
    #[Override]
    public function name(): string
    {
        return 'opening-hours';
    }

    /** Its name in the editor and in `./lapis plugins`. */
    #[Override]
    public function title(): string
    {
        return 'Opening hours';
    }

    /** The setting, the block type, the middleware, the panel and the table. */
    #[Override]
    public function register(Extend $lapis): void
    {
        $lapis->settings([
            'hours_note' => new Text('opening_hours.note_label', default: 'Closed on public holidays.'),
        ]);

        // Edited in the editor's own panel, with these fields: no JavaScript.
        $lapis->blockType('hours', new BlockType(
            label: 'opening_hours.title',
            fields: new Rows('opening_hours.title', fields: [
                'days' => new Text('opening_hours.days'),
                'open' => new Time('opening_hours.opens'),
                'close' => new Time('opening_hours.closes'),
                'closed' => new Toggle('opening_hours.closed_toggle'),
            ]),
            render: Hours::render(...),
            sanitize: Hours::sanitize(...),
        ));

        // Tells caches and debugging tools that the plugin ran.
        $lapis->middleware(
            /** @param Closure(Request): Response $next */
            static fn (Request $request, Closure $next): Response => $next($request)->addHeader('X-Lapis-Plugin', 'opening-hours'),
        );

        // A toolbar panel (More → Opening hours) for the note.
        $lapis->panel('opening-hours', 'opening_hours.title', settings: ['hours_note'], title: 'opening_hours.note_title');

        // Own data, edited in the editor's data panel.
        $lapis->table('closed-days', new Table(
            label: 'opening_hours.closed_days',
            columns: [
                'day' => new Date('opening_hours.day', required: true, index: true),
                'reason' => new TextColumn('opening_hours.reason', help: 'opening_hours.reason_help'),
            ],
        ));
    }
}
