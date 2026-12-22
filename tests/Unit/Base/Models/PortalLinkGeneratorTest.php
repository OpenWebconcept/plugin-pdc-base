<?php

namespace OWC\PDC\Base\Models;

use Mockery as m;
use OWC\PDC\Base\Tests\Unit\TestCase;

class PortalLinkGeneratorTest extends TestCase
{
    public function setUp(): void
    {
        \WP_Mock::setUp();

        \WP_Mock::userFunction('wp_parse_args', [
            'return' => [
                '_owc_setting_portal_url' => 'https://www.gouda.nl',
                '_owc_setting_portal_pdc_item_slug' => 'direct/regelen',
                '_owc_setting_include_theme_in_portal_url' => 1,
                '_owc_setting_include_subtheme_in_portal_url' => 1,
                '_owc_setting_pdc-group' => 0,
                '_owc_setting_identifications' => 0
            ]
        ]);

        \WP_Mock::userFunction('get_option', [
            'return' => [
                '_owc_setting_portal_url' => 'https://www.gouda.nl',
                '_owc_setting_portal_pdc_item_slug' => 'direct/regelen',
                '_owc_setting_include_theme_in_portal_url' => 1,
                '_owc_setting_include_subtheme_in_portal_url' => 1,
                '_owc_setting_pdc-group' => 0,
                '_owc_setting_identifications' => 0
            ]
        ]);

        \WP_Mock::userFunction('wp_http_validate_url', [
            'return' => 'https://www.gouda.nl'
        ]);
    }

    public function tearDown(): void
    {
        \WP_Mock::tearDown();
        m::close();
    }

    /** @test */
    public function generate_base_portal_link(): void
    {
        // $generator = PortalLinkGenerator::make($item);
        $generator = m::mock(PortalLinkGenerator::class);

        $generator->shouldReceive('generateBasePortalLink')->once()->andReturn('https://www.gouda.nl/direct/regelen/thema/subthema/');

        $expected = 'https://www.gouda.nl/direct/regelen/thema/subthema/';
        $result = $generator->generateBasePortalLink();

        $this->assertEquals($expected, $result);
    }

    /** @test */
    public function generate_full_portal_link(): void
    {
        $generator = m::mock(PortalLinkGenerator::class);

        $generator->shouldReceive('generateFullPortalLink')->once()->andReturn('https://www.gouda.nl/direct/regelen/thema/subthema/test/');

        $expected = 'https://www.gouda.nl/direct/regelen/thema/subthema/test/';
        $result = $generator->generateFullPortalLink();

        $this->assertEquals($expected, $result);
    }

    /** @test */
    public function id_is_only_added_for_rewrite_republish_copy_without_slug(): void
    {
        \WP_Mock::userFunction('trailingslashit', [
            'return' => fn ($value) => rtrim($value, '/') . '/',
        ]);
        \WP_Mock::userFunction('sanitize_title', [
            'return' => 'test',
        ]);

        $copy = ['_dp_is_rewrite_republish_copy' => ['1'], '_dp_original' => ['11']];
        $base = 'https://www.example.com/direct/regelen/thema/subthema/test/';

        $this->assertEquals($base . '12/', $this->fullPortalLink('', $copy));
        $this->assertEquals($base, $this->fullPortalLink('test', $copy));
        $this->assertEquals($base, $this->fullPortalLink('', []));
    }

    private function fullPortalLink(string $slug, array $meta): string
    {
        $item = m::mock(Item::class, [['ID' => 12, 'post_title' => 'Test', 'post_name' => $slug], $meta])->makePartial();
        $item->shouldReceive('getConnected')->andReturn(null);

        // Settings are kept in a singleton, so set them explicitly.
        $settings = m::mock(\OWC\PDC\Base\Settings\SettingsPageOptions::class);
        $settings->shouldReceive([
            'getPortalURL' => 'https://www.example.com',
            'getPortalItemSlug' => 'direct/regelen',
            'useShowOn' => false,
            'themeInPortalURL' => true,
            'subthemeInPortalURL' => true,
            'idInPortalURL' => false,
        ]);

        $generator = new PortalLinkGenerator($item);
        $property = new \ReflectionProperty(PortalLinkGenerator::class, 'pdcSettings');
        $property->setAccessible(true);
        $property->setValue($generator, $settings);

        return $generator->generateFullPortalLink();
    }
}
