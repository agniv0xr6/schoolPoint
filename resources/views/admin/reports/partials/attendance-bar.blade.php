@php
    $present = (int) ($attendance['present'] ?? 0);
    $late = (int) ($attendance['late'] ?? 0);
    $absent = (int) ($attendance['absent'] ?? 0);
    $total = $present + $late + $absent;
    $share = static fn (int $count): float => $total > 0 ? round(($count / $total) * 100, 1) : 0.0;
@endphp

<div class="bar-chart {{ $total === 0 ? 'is-empty' : '' }}">
    <div class="bar-chart-track" role="img"
         aria-label="{{ __('messages.present') }} {{ $present }}, {{ __('messages.late') }} {{ $late }}, {{ __('messages.absent') }} {{ $absent }}">
        <span class="bar-chart-seg bar-chart-seg--present" style="width: {{ $share($present) }}%"></span>
        <span class="bar-chart-seg bar-chart-seg--late" style="width: {{ $share($late) }}%"></span>
        <span class="bar-chart-seg bar-chart-seg--absent" style="width: {{ $share($absent) }}%"></span>
    </div>
    <div class="bar-chart-legend">
        <span class="bar-chart-key bar-chart-key--present"><i></i>{{ __('messages.present') }} <b>{{ $present }}</b></span>
        <span class="bar-chart-key bar-chart-key--late"><i></i>{{ __('messages.late') }} <b>{{ $late }}</b></span>
        <span class="bar-chart-key bar-chart-key--absent"><i></i>{{ __('messages.absent') }} <b>{{ $absent }}</b></span>
        <span class="bar-chart-total">{{ __('messages.recorded_marks', ['count' => $total]) }}</span>
    </div>
</div>
