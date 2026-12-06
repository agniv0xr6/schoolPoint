<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\IdCardQr;
use Illuminate\Http\Request;

class CardVerifyController extends Controller
{
    public function show(Request $request)
    {
        $card = IdCardQr::verify((string) $request->query('d', ''));

        $schoolName = Setting::get('school_name', config('app.name'));

        if ($card === null) {
            return view('card.verify', [
                'state' => 'invalid',
                'schoolName' => $schoolName,
            ]);
        }

        $expires = null;

        try {
            $expires = \Illuminate\Support\Carbon::parse($card['e'] ?? null);
        } catch (\Throwable) {
            return view('card.verify', [
                'state' => 'invalid',
                'schoolName' => $schoolName,
            ]);
        }

        return view('card.verify', [
            'state' => $expires->lt(today()) ? 'expired' : 'valid',
            'schoolName' => $schoolName,
            'card' => $card,
            'expiresLabel' => $expires->format('j M Y'),
        ]);
    }
}
