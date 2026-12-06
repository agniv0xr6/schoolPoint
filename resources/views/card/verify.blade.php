@extends('layouts.guest')

@section('title', __('messages.card_verify_title').' &middot; '.$schoolName)

@section('content')
    @php
        $ok = $state === 'valid';
        $icon = $ok ? 'bi-patch-check-fill' : ($state === 'expired' ? 'bi-clock-history' : 'bi-shield-x');
        $heading = $ok
            ? __('messages.card_verify_valid')
            : ($state === 'expired' ? __('messages.card_verify_expired') : __('messages.card_verify_invalid'));
        $help = $ok
            ? __('messages.card_verify_valid_help', ['school' => $schoolName])
            : ($state === 'expired'
                ? __('messages.card_verify_expired_help', ['date' => $expiresLabel ?? ''])
                : __('messages.card_verify_invalid_help'));
    @endphp

    <div class="auth-eyebrow">{{ $schoolName }}</div>
    <h1 class="auth-heading">{{ __('messages.card_verify_title') }}</h1>

    <div class="card-verify-state card-verify-state--{{ $state }}">
        <i class="bi {{ $icon }}"></i>
        <div>
            <strong>{{ $heading }}</strong>
            <p>{{ $help }}</p>
        </div>
    </div>

    @if($ok && ! empty($card))
        <dl class="card-verify-facts">
            <div>
                <dt>{{ __('messages.card_verify_type') }}</dt>
                <dd>{{ ($card['t'] ?? '') === 'teacher' ? __('messages.card_verify_teacher') : __('messages.card_verify_student') }}</dd>
            </div>
            <div>
                <dt>{{ __('messages.card_verify_name') }}</dt>
                <dd>{{ $card['n'] ?? '-' }}</dd>
            </div>
            <div>
                <dt>{{ __('messages.card_verify_number') }}</dt>
                <dd>{{ $card['i'] ?? '-' }}</dd>
            </div>
            <div>
                <dt>{{ __('messages.card_verify_group') }}</dt>
                <dd>{{ $card['c'] ?? '-' }}</dd>
            </div>
            <div>
                <dt>{{ __('messages.card_expires_label') }}</dt>
                <dd>{{ $expiresLabel }}</dd>
            </div>
        </dl>
    @endif
@endsection
