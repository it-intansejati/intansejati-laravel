<?php

namespace Tests\Unit;

use App\Support\IpAddress;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class IpAddressTest extends TestCase
{
    #[Test]
    public function it_masks_ipv4_to_slash_24(): void
    {
        $this->assertSame('203.0.113.0', IpAddress::mask('203.0.113.57'));
    }

    #[Test]
    public function it_masks_ipv6_to_slash_48(): void
    {
        $this->assertSame('2001:db8:abcd::', IpAddress::mask('2001:db8:abcd:12:34::1'));
    }

    #[Test]
    public function it_treats_ipv4_mapped_ipv6_as_ipv4(): void
    {
        $this->assertSame('192.0.2.0', IpAddress::mask('::ffff:192.0.2.99'));
    }

    #[Test]
    public function it_returns_null_for_missing_or_invalid_input(): void
    {
        $this->assertNull(IpAddress::mask(null));
        $this->assertNull(IpAddress::mask(''));
        $this->assertNull(IpAddress::mask('not-an-ip'));
    }
}
