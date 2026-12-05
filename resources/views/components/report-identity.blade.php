@props([
    'title',
    'subtitle' => null,
    'avatar' => null,
    'initials' => null,
    'icon' => null,
    'status' => null,
    'statusTone' => 'bg-secondary',
    'meta' => [],
])

<div class="report-identity">
    <span class="report-identity-avatar">
        @if($avatar)
            <img src="{{ $avatar }}" alt="">
        @elseif($icon)
            <i class="bi {{ $icon }}" aria-hidden="true"></i>
        @else
            {{ $initials }}
        @endif
    </span>

    <div class="report-identity-copy">
        <span class="report-identity-title">{{ $title }}</span>
        @if($subtitle)
            <span class="report-identity-sub">{{ $subtitle }}</span>
        @endif

        <div class="report-identity-meta">
            @if($status)
                <span class="badge {{ $statusTone }}">{{ $status }}</span>
            @endif
            @foreach($meta as $item)
                <span><small>{{ $item['label'] }}</small><strong>{{ $item['value'] }}</strong></span>
            @endforeach
        </div>
    </div>
</div>
