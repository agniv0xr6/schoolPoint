@props([
    'label',
    'value',
    'meta' => null,
    'icon' => 'bi-graph-up',
    'tone' => 'blue',
    'progress' => null,
])

<div {{ $attributes->merge(['class' => 'dashboard-card report-kpi report-kpi--'.$tone.' h-100']) }}>
    <div class="report-kpi-head">
        <span class="report-kpi-icon"><i class="bi {{ $icon }}" aria-hidden="true"></i></span>
        <span class="analytics-label">{{ $label }}</span>
    </div>

    <span class="analytics-value">{{ $value }}</span>

    @if(! is_null($progress))
        <div class="progress att-rate-progress" style="height: 8px;" role="progressbar"
             aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100">
            <div class="progress-bar" style="width: {{ min(100, (float) $progress) }}%"></div>
        </div>
    @endif

    @if($meta)
        <span class="analytics-meta">{{ $meta }}</span>
    @endif
</div>
