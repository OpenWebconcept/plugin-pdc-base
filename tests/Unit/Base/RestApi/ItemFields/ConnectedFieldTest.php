<?php

namespace OWC\PDC\Base\RestAPI\ItemFields;

use Mockery as m;
use OWC\PDC\Base\Foundation\Config;
use OWC\PDC\Base\Foundation\Plugin;
use OWC\PDC\Base\Tests\Unit\TestCase;

class ConnectedFieldTest extends TestCase
{
    public function setUp(): void
    {
        \WP_Mock::setUp();
    }

    public function tearDown(): void
    {
        \WP_Mock::tearDown();
        m::close();
    }

    /** @test */
    public function rewrite_republish_copy_returns_connections_of_original(): void
    {
        \WP_Mock::userFunction('get_post_meta', [
            'return' => ['_dp_is_rewrite_republish_copy' => ['1'], '_dp_original' => ['11']],
        ]);

        $plugin = m::mock(Plugin::class);
        $plugin->config = m::mock(Config::class);
        $plugin->config->shouldReceive('get')->with('p2p_connections.connections', [])->andReturn([
            ['from' => 'pdc-item', 'to' => 'pdc-category'],
        ]);

        $post = m::mock(\WP_Post::class);
        $post->ID = 12;
        $post->shouldReceive('to_array')->andReturn(['ID' => 12]);

        $theme = ['slug' => 'theme'];

        $field = m::mock(ConnectedField::class, [$plugin])->makePartial()->shouldAllowMockingProtectedMethods();
        $field->shouldReceive('extraQueryArgs')->andReturn([]);
        $field->shouldReceive('getConnectedItems')->once()->with(11, 'pdc-item_to_pdc-category', [])->andReturn([$theme]);

        $this->assertSame(['pdc-category' => [$theme]], $field->create($post));
    }
}
