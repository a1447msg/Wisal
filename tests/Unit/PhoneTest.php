<?php

namespace Tests\Unit;

use App\Services\Phone;
use PHPUnit\Framework\TestCase;

class PhoneTest extends TestCase
{
    public function test_saudi_formats_normalize_to_international(): void
    {
        foreach (['0551234567', '551234567', '+966551234567', '00966551234567', '966 55 123 4567', '٠٥٥١٢٣٤٥٦٧'] as $in) {
            $this->assertSame('966551234567', Phone::normalize($in), $in);
        }
        $this->assertNull(Phone::normalize('123'));
        $this->assertNull(Phone::normalize('abc'));
        $this->assertSame('0551234567', Phone::display('966551234567'));
    }
}
