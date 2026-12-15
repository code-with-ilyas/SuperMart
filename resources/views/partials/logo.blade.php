@php
    $brandData = $brand ?? \App\Models\SiteSetting::brandContext();
    $size = $size ?? 42;
@endphp

<div class="d-inline-flex align-items-center gap-2">
    @if(!empty($brandData['logo_url']))
        <img src="{{ $brandData['logo_url'] }}"
             alt="{{ $brandData['full_name'] }}"
             style="height: {{ $size }}px; width: auto; max-width: 150px; object-fit: contain; border-radius: 8px;">
    @else
        <div class="d-inline-flex align-items-center justify-content-center fw-bold text-white"
             style="width: {{ $size }}px; height: {{ $size }}px; border-radius: 10px; background: linear-gradient(135deg, #0B1F3A, #0E2A4A); font-size: {{ max(12, intval($size * 0.36)) }}px;">
            {{ $brandData['initials'] ?? 'SM' }}
        </div>
    @endif
    <div class="lh-sm">
        <div class="fw-bold" style="font-size: 15px; color: {{ $textColor ?? '#0B1F3A' }};">
            {{ $brandData['name'] }}
            @if(!empty($brandData['accent']))
                <span style="color: {{ $accentColor ?? '#10b981' }};">{{ $brandData['accent'] }}</span>
            @endif
        </div>
        @if(!empty($brandData['tagline']) && ($showTagline ?? true))
            <div style="font-size: 10px; color: {{ $subColor ?? '#64748b' }};">{{ $brandData['tagline'] }}</div>
        @endif
    </div>
</div>
