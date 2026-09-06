<?php

namespace Tests\Unit;

use App\Services\Identity\IndonesianMobileNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class IndonesianMobileNumberTest extends TestCase
{
    #[DataProvider('supportedNumbers')]
    public function test_supported_formats_normalize_to_the_same_e164_number(string $input, string $expected): void
    {
        $this->assertSame($expected, IndonesianMobileNumber::normalize($input));
        $this->assertSame($expected, IndonesianMobileNumber::normalize($expected));
    }

    public static function supportedNumbers(): array
    {
        // Synthetic fixtures only; these numbers are never contacted.
        return [
            'local' => ['081234567890', '+6281234567890'],
            'country code' => ['6281234567890', '+6281234567890'],
            'international' => ['+6281234567890', '+6281234567890'],
            'spaces' => [' 0812 3456 7890 ', '+6281234567890'],
            'hyphens' => ['+62 812-3456-7890', '+6281234567890'],
            'minimum length' => ['0812345678', '+62812345678'],
            'maximum length' => ['0891234567890', '+62891234567890'],
        ];
    }

    #[DataProvider('unsupportedNumbers')]
    public function test_invalid_or_unsupported_input_is_rejected(string $input): void
    {
        $this->assertNull(IndonesianMobileNumber::normalize($input));
    }

    public static function unsupportedNumbers(): array
    {
        return array_map(fn (string $input): array => [$input], [
            '',
            '   ',
            '081234567',
            '08123456789012',
            '021234567890',
            '080012345678',
            '+447700900001',
            '81234567890',
            '+62081234567890',
            '006281234567890',
            '++6281234567890',
            '0812abc34567890',
            '081234567890 ext 1',
            '0812/3456/7890',
            '0812--3456-7890',
            '-081234567890',
            '081234567890-',
            "0812\n34567890",
            '０８１２３４５６７８９０',
            str_repeat('0', 65),
        ]);
    }
}
