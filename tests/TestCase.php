<?php

declare(strict_types=1);

namespace Lapis\OpeningHours\Tests;

use Lapis\Testing\LapisTestCase;

/** The tests run on a small site (tests/site, the starter site) with this plugin installed. */
abstract class TestCase extends LapisTestCase
{
    /** The small site the tests run on. */
    protected ?string $siteRoot = __DIR__ . '/site';
}
