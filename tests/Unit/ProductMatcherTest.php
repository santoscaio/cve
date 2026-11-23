<?php

namespace Tests\Unit;

use App\Service\Cve\ProductMatcher;
use PHPUnit\Framework\TestCase;

class ProductMatcherTest extends TestCase
{
    private ProductMatcher $matcher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->matcher = new ProductMatcher;
    }

    public function test_short_terms_require_a_word_boundary(): void
    {
        $this->assertSame('php', $this->matcher->match('Buffer overflow in PHP 8.3', 'PHP', ['php']));
        $this->assertSame('php', $this->matcher->match('Overflow in PHP8.3.12', 'PHP', ['php']));
        $this->assertNull($this->matcher->match('SQL injection in fetch_products.php', 'Example', ['php']));
        $this->assertNull($this->matcher->match('Issue in phpLDAPadmin cmd.php', 'phpLDAPadmin', ['php']));
        $this->assertNull($this->matcher->match('complex parser bug', 'Example', ['plex']));
        $this->assertSame('portainer', $this->matcher->match('Bypass', 'github.com/portainer/portainer', ['portainer']));
    }

    public function test_phrases_and_hyphenated_terms_match_as_text(): void
    {
        $this->assertSame(
            'uptime kuma',
            $this->matcher->match('Uptime Kuma path traversal', 'louislam/uptime-kuma', ['uptime kuma', 'uptime-kuma']),
        );
        $this->assertSame(
            'uptime-kuma',
            $this->matcher->match('Advisory', 'louislam/uptime-kuma', ['uptime-kuma']),
        );
        $this->assertNull($this->matcher->match('Kuma service mesh bypass', 'Kuma', ['uptime kuma', 'uptime-kuma']));
    }

    public function test_php_excludes_wordpress_text(): void
    {
        $this->assertNull($this->matcher->match(
            'WordPress plugin PHP object injection',
            'Some Plugin',
            ['php'],
            'php',
            ['wordpress'],
        ));
        $this->assertSame('php', $this->matcher->match(
            'Use after free in PHP 8.3',
            'PHP',
            ['php'],
            'php',
            ['wordpress'],
        ));
        $this->assertTrue($this->matcher->excluded(
            "Rank Math PHP object injection\nThe WordPress plugin is affected.",
            ['wordpress'],
        ));
    }

    public function test_tech_is_used_when_terms_do_not_match(): void
    {
        $this->assertSame('laravel', $this->matcher->match('Framework', 'Laravel', [], 'laravel'));
    }
}
