<?php

namespace Tests\Unit;

use App\Models\Subscription;
use Tests\TestCase;

class BalanceTest extends TestCase
{
    public function test_exhausted_and_unlimited_are_distinct(): void
    {
        $s = new Subscription(['status' => 'active', 'used' => 7, 'allowed' => 7]);
        $this->assertSame(0, $s->remaining);
        $this->assertSame('exhausted', $s->state);
        $s->allowed = null;
        $this->assertNull($s->remaining);
        $this->assertSame('active', $s->state);
    }
}
