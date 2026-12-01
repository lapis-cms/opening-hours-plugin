<?php
// The site's page for the plugin: the block, the setting, the upcoming closed days.
$closed = $cms->data('closed-days')->where('day', '>=', date('Y-m-d'))->orderBy('day')->get();
?>
<x-layout>
    <h1>Opening hours</h1>
    <x-block type="hours" name="opening_hours" global>Opening hours coming soon.</x-block>
    <p class="hours-note">{{ $site->hours_note }}</p>
    <ul><li :foreach="$closed as $day">{{ $day['day'] }}: {{ $day['reason'] }}</li></ul>
</x-layout>
