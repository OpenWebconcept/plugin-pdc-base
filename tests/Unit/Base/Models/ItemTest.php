<?php

namespace OWC\PDC\Base\Models;

use OWC\PDC\Base\Tests\Unit\TestCase;

class ItemTest extends TestCase
{
    /** @test */
    public function regular_item_uses_its_own_connections(): void
    {
        $item = new Item(['ID' => 11], []);

        $this->assertFalse($item->isRewriteRepublishCopy());
        $this->assertSame(11, $item->getConnectionsID());
    }

    /** @test */
    public function rewrite_republish_copy_uses_connections_of_original(): void
    {
        $item = new Item(['ID' => 12], ['_dp_is_rewrite_republish_copy' => ['1'], '_dp_original' => ['11']]);

        $this->assertTrue($item->isRewriteRepublishCopy());
        $this->assertSame(11, $item->getConnectionsID());
        $this->assertSame(11, $this->invokeMethod($item, 'connectedQueryArgs', ['pdc-item_to_pdc-category'])['connected_items']);
    }

    /** @test */
    public function regular_duplicate_uses_its_own_connections(): void
    {
        $item = new Item(['ID' => 13], ['_dp_original' => ['11']]);

        $this->assertSame(13, $item->getConnectionsID());
    }

    /** @test */
    public function rewrite_republish_copy_without_original_falls_back_to_itself(): void
    {
        $item = new Item(['ID' => 12], ['_dp_is_rewrite_republish_copy' => ['1']]);

        $this->assertSame(12, $item->getConnectionsID());
    }
}
