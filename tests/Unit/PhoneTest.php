<?php

namespace Tests\Unit;

use App\Support\Phone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneTest extends TestCase
{
    #[DataProvider('normalizeCases')]
    public function test_normalize(?string $input, ?string $expected): void
    {
        $this->assertSame($expected, Phone::normalize($input));
    }

    public static function normalizeCases(): array
    {
        return [
            'local with leading zero' => ['0501234567', '+966501234567'],
            'local without zero' => ['501234567', '+966501234567'],
            'spaces and dashes' => ['050 123-4567', '+966501234567'],
            'already e164' => ['+966501234567', '+966501234567'],
            '00 prefix' => ['00966501234567', '+966501234567'],
            'bangladesh number' => ['+8801712345678', '+8801712345678'],
            'too short' => ['12345', null],
            'empty' => ['', null],
            'null' => [null, null],
        ];
    }

    public function test_mask_shows_first_four_and_last_three(): void
    {
        $this->assertSame('+966••••••567', Phone::mask('+966501234567'));
        $this->assertSame('•••••', Phone::mask('12345'));
        $this->assertSame('', Phone::mask(null));
    }
}