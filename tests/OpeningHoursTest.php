<?php

declare(strict_types=1);

use Lapis\Content\BlockRepository;
use Lapis\Data\DataRegistry;
use Lapis\Database\Db;
use Lapis\LapisConfig;
use Lapis\OpeningHours\OpeningHoursPlugin;
use Lapis\Plugins\PluginRegistry;

it('is discovered by Lapis', function () {
    $this->assertPluginLoaded('opening-hours');

    $registry = $this->container->get(PluginRegistry::class);
    expect($registry->plugins['opening-hours'])->toBeInstanceOf(OpeningHoursPlugin::class)->and($registry->blockTypes)->toHaveKey('hours');
});

it('can be switched off in lapis.config.php', function () {
    $registry = new PluginRegistry($this->container);
    $registry->discovered(OpeningHoursPlugin::class);
    $registry->boot(new LapisConfig(plugins: ['opening-hours' => false]));

    expect($registry->plugins)->toBeEmpty()->and($registry->blockTypes)->toBeEmpty();
});

it('shows the default content until the hours are edited', function () {
    $this->assertSeeText($this->visit('/opening-hours')->assertOk(), 'Opening hours coming soon.');
});

it('renders the stored hours', function () {
    expect($this->renderBlock('hours', [['days' => 'Saturday', 'closed' => true]]))
        ->toBe('<div><table class="opening-hours" aria-label="Opening hours"><tbody><tr><th scope="row">Saturday</th><td>closed</td></tr></tbody></table></div>');

    $repository = $this->container->get(BlockRepository::class);
    $repository->saveDraft('global', 'opening_hours', 'hours', [['days' => 'Monday–Friday', 'open' => '08:00', 'close' => '16:00'], ['days' => 'Sunday', 'closed' => true]]);
    $repository->publish();

    $response = $this->visit('/opening-hours');
    $this
        ->assertSeeText($response, 'Monday–Friday')
        ->assertSeeText($response, '08:00–16:00')
        ->assertDontSeeText($response, 'coming soon');
});

it('cleans what the editor saves', function () {
    $this->actingAsEditor();

    $response = $this
        ->api()
        ->saveBlock(
            'global',
            'opening_hours',
            [
                ['days' => '<script>alert(1)</script>Monday', 'open' => '8:00', 'close' => '16:00'],
                ['days' => 'Tuesday', 'open' => '25:00', 'close' => '16:00'], // invalid time: dropped
                ['days' => '', 'open' => '', 'close' => '', 'closed' => false], // an empty row from the editor
                ['days' => 'Sunday', 'open' => '', 'close' => '', 'closed' => true],
                'junk',
            ],
            'hours',
        )
        ->assertOk();

    $this->assertDraft('global', 'opening_hours', [['days' => 'alert(1)Monday', 'open' => '08:00', 'close' => '16:00'], ['days' => 'Sunday', 'closed' => true]]);
    expect($response->body['html'])->toContain('<table class="opening-hours" aria-label="Opening hours">')->not->toContain('<script>');
});

it('is edited without JavaScript: fields for the block, a settings panel for the note', function () {
    $this->actingAsEditor();
    $state = $this->editorState('/');

    expect($state['settings']['fields']['hours_note']['group'])
        ->toBe('Opening hours')
        ->and($state['plugins'])
        ->toHaveKey('opening-hours')
        ->and($state['editorScripts'])
        ->toBeEmpty()
        ->and($state['blockTypes']['hours']['fields']['type'])
        ->toBe('list')
        ->and(array_keys($state['blockTypes']['hours']['fields']['fields']))
        ->toBe(['days', 'open', 'close', 'closed'])
        ->and($state['blockTypes']['hours']['fields']['fields']['open']['type'])
        ->toBe('time')
        ->and($state['panels'])
        ->toBe([['name' => 'opening-hours', 'label' => 'Opening hours', 'title' => 'Opening hours – note', 'settings' => ['hours_note']]]);

    $this->api()->saveSettings(['hours_note' => 'Vacation in August.'])->assertOk();
    $this->asGuest();
    $this->assertSeeText($this->visit('/opening-hours'), 'Vacation in August.');
});

it('serves no files of its own', function () {
    $this->http->get('/_lapis/plugins/opening-hours/Hours.php')->assertNotFound();
});

it('adds schema.org opening hours once they are published', function () {
    expect((string) $this->visit('/')->body)->not->toContain('OpeningHoursSpecification');

    $this->actingAsEditor();
    $this->api()->saveBlock('global', 'opening_hours', [['days' => 'Monday', 'open' => '09:00', 'close' => '17:00']], 'hours');
    $this->api()->publish();
    $this->asGuest();

    expect((string) $this->visit('/')->body)->toContain('OpeningHoursSpecification')->toContain('"opens":"09:00"');
});

it('keeps the closed days in its own table, for the site\'s templates', function () {
    expect($this->container->get(DataRegistry::class)->get('closed-days'))
        ->not
        ->toBeNull()
        ->and($this->container->get(Db::class)->columns('data_closed_days'))
        ->toContain('day', 'reason');

    $this->table('closed-days')->create(['day' => '2099-12-24', 'reason' => 'Christmas Eve']);
    $this->table('closed-days')->create(['day' => '2000-01-01', 'reason' => 'Old']);

    $this->assertSeeText($this->visit('/opening-hours'), 'Christmas Eve')->assertDontSeeText($this->visit('/opening-hours'), 'Old');
});

it('adds no pages of its own', function () {
    $this->visit('/opening-hours/closed.json')->assertNotFound();
});
