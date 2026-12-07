@php($muted = $muted ?? false)
<div class="pf-row inv-row {{ $muted ? 'inv-row--muted' : '' }}">
    <span class="rv-cell-stack">
        <span><strong>{{ $row['label'] }}</strong></span>
        @if ($row['email'])
            <span class="pf-cell-muted">{{ $row['email'] }}</span>
        @endif
    </span>
    <span class="pf-cell-r pf-num">{{ $number($row['clients']) }}</span>
    <span class="pf-cell-r pf-num">{{ $number($row['installations']) }}</span>
    <span class="pf-cell-r pf-num">{{ $number($row['workers']) }}</span>
    <span class="pf-cell-r pf-num">{{ $number($row['posts']) }}
        <small class="pf-cell-muted">{{ $number($row['armerillos']) }} {{ __('armerillos') }}</small></span>
    <span class="pf-cell-r pf-num">{{ $number($row['weapons']) }}
        <small class="pf-cell-muted">{{ $number($row['weapons_custody']) }} {{ __('en custodia') }}</small></span>
    <span class="pf-cell-r pf-num">{{ $number($row['providers_post'] + $row['providers_weapons']) }}
        <small class="pf-cell-muted">{{ $number($row['providers_post']) }} {{ __('armerillo') }} · {{ $number($row['providers_weapons']) }} {{ __('armas') }}</small></span>
    <span class="pf-cell-r pf-num">{{ $number($row['ammo_post'] + $row['ammo_weapons']) }}
        <small class="pf-cell-muted">{{ $number($row['ammo_post']) }} {{ __('armerillo') }} · {{ $number($row['ammo_weapons']) }} {{ __('armas') }}</small></span>
</div>
