@props(['size' => 'md', 'tagline' => 'LMS Ujian Online'])
@php
    $vHilal = @filemtime(public_path('images/icon-hilalsmart.png')) ?: 1;
    $vSmk   = @filemtime(public_path('images/logo-smk.png')) ?: 1;
@endphp
<div {{ $attributes->class(['brand-lockup', 'lg' => $size === 'lg']) }}>
    <div class="brand-duo">
        <img src="{{ asset('images/icon-hilalsmart.png') }}?v={{ $vHilal }}" alt="Logo HilalSmart">
        <span class="brand-sep" aria-hidden="true"></span>
        <img src="{{ asset('images/logo-smk.png') }}?v={{ $vSmk }}" alt="Logo SMK Plus Al Hilal">
    </div>
    <div class="brand-copy">
        <span class="bl-name"><span class="c-green">hilal</span><span class="c-blue">smart</span></span>
        <span class="bl-school">{{ $size === 'lg' ? 'SMK Plus Al Hilal Arjawinangun' : 'SMK Plus Al Hilal' }}</span>
        @if($tagline)<small>{{ $tagline }}</small>@endif
    </div>
</div>
