<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class LedgerMathUnitTest extends TestCase
{
    public function test_bcmath_scale_8_avoids_floating_point_drift(): void
    {
        $a = '0.10000000';
        $b = '0.20000000';
        $this->assertSame('0.30000000', bcadd($a, $b, 8));
        $this->assertSame('999999999999.99999999', bcsub('1000000000000.00000000', '0.00000001', 8));
    }
}
