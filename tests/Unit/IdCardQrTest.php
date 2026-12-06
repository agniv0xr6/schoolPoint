<?php

namespace Tests\Unit;

use App\Support\IdCardQr;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class IdCardQrTest extends TestCase
{
    #[Test]
    public function a_signed_token_round_trips_the_card_details(): void
    {
        $token = IdCardQr::token('student', 'SP-S-01', 'Amina Yusuf', 'Class 1', '2027-12-31');

        $this->assertSame([
            't' => 'student',
            'i' => 'SP-S-01',
            'n' => 'Amina Yusuf',
            'c' => 'Class 1',
            'e' => '2027-12-31',
        ], IdCardQr::verify($token));
    }

    #[Test]
    public function altering_any_detail_invalidates_the_token(): void
    {
        [$version, $body, $signature] = explode('.', IdCardQr::token('student', 'SP-S-01', 'Amina Yusuf', 'Class 1', '2027-12-31'));

        $forged = $body.'x';

        $this->assertNull(IdCardQr::verify($version.'.'.$forged.'.'.$signature));
        $this->assertNull(IdCardQr::verify('SP0.'.$body.'.'.$signature));
        $this->assertNull(IdCardQr::verify('nonsense'));
        $this->assertNull(IdCardQr::verify(''));
    }

    #[Test]
    public function the_verification_url_points_at_the_public_check_page(): void
    {
        $url = IdCardQr::url('teacher', 'SP-T-01', 'Ali Hassan', 'Maths', '2027-12-31');

        $this->assertStringStartsWith(route('card.verify'), $url);
        $this->assertStringContainsString('d=', $url);

        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        $this->assertSame('Ali Hassan', IdCardQr::verify($query['d'])['n']);
    }
}
