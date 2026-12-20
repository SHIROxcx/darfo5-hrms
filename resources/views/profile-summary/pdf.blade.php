<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Personal &amp; Professional Profile</title>
<style>
    /* One A4 page, full-bleed. Sizes in mm/pt so the print matches the paper; no Vite or external files. */
    * { margin: 0; padding: 0; box-sizing: border-box; }

    @font-face {
        font-family: 'Arial Narrow';
        src: local('Arial Narrow'), local('Arial-Narrow'),
             url(data:font/ttf;base64,{{ base64_encode(file_get_contents(public_path('fonts/ARIALN.TTF'))) }}) format('truetype');
        font-weight: normal;
        font-style: normal;
    }
    @font-face {
        font-family: 'Arial Narrow';
        src: local('Arial Narrow Bold'), local('Arial-NarrowBold'),
             url(data:font/ttf;base64,{{ base64_encode(file_get_contents(public_path('fonts/ARIALNB.TTF'))) }}) format('truetype');
        font-weight: bold;
        font-style: normal;
    }

    @page { size: 210mm 297mm; margin: 0; }
    html, body { width: 210mm; height: 297mm; background: #fff; }
    body {
        font-family: 'Arial Narrow', Arial, Helvetica, sans-serif;
        font-size: 8.5pt;
        color: #1f2d24;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    @if($preview)
    html, body { width: auto; height: auto; background: #7a8a80; }
    .sheet { margin: 6mm auto; box-shadow: 0 0 6mm rgba(0,0,0,.4); }
    @endif

    .sheet { position: relative; width: 210mm; height: 296.5mm; overflow: hidden; background: #fff; }
    .art { position: absolute; left: 0; width: 210mm; display: block; }
    .art.top { top: 0; height: 30mm; }
    .art.bottom { bottom: 0; height: 30mm; }

    .title {
        position: absolute; left: 9mm; top: 6mm; width: 100mm;
        color: #fff; font-weight: bold; font-size: 19pt; line-height: 1.06; letter-spacing: .2pt; text-transform: uppercase;
        text-shadow: 0 .3mm .6mm rgba(0,0,0,.25);
    }

    /* Photo, name and the one-line headline */
    .who { position: absolute; left: 9mm; right: 9mm; top: 29mm; height: 33mm; display: flex; align-items: center; gap: 6mm; }
    .photo {
        flex: none; width: 30mm; height: 30mm; border-radius: 50%; overflow: hidden;
        border: 1.2mm solid #fff; box-shadow: 0 0 0 .4mm #c9d6cd, 0 .6mm 1.6mm rgba(0,0,0,.25); background: #d9dedb;
    }
    .photo img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .photo svg { width: 100%; height: 100%; display: block; }
    .who-text { flex: 1; min-width: 0; }
    .who-name {
        font-size: 19pt; font-weight: bold; color: #17467f; line-height: 1.1; padding-bottom: 1.2mm;
        border-bottom: .5mm solid #17467f; margin-bottom: 2.2mm;
        display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
    }
    .headline { display: flex; align-items: stretch; background: #cfe8a8; border-radius: 2mm; min-height: 7.5mm; font-size: 9.5pt; font-weight: bold; color: #1c4d27; }
    .headline > div { flex: 1; padding: 1.8mm 3mm; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .headline > div + div { flex: 1.7; border-left: .5mm solid #fff; }

    /* The two columns of boxes */
    .cols { position: absolute; left: 9mm; right: 9mm; top: 64mm; height: 205mm; display: flex; gap: 5mm; }
    .col { display: flex; flex-direction: column; gap: 4mm; min-width: 0; }
    .col.left { flex: 1.12; }
    .col.right { flex: 1; }

    .card { --c: #2e8a3c; --soft: #e6f3d6; display: flex; flex-direction: column; min-height: 0; }
    .card.b { --c: #1f5aa6; --soft: #dbe8f7; }
    .card h2 {
        flex: none; display: flex; align-items: center; gap: 2mm; height: 8mm; padding: 0 3mm 0 1.2mm;
        background: var(--c); color: #fff; font-size: 10.5pt; font-weight: bold; text-transform: uppercase; letter-spacing: .2pt;
        border-radius: 2.4mm 2.4mm 0 0;
    }
    .card h2.long { font-size: 9pt; letter-spacing: 0; }
    .card h2 .ico { flex: none; width: 6mm; height: 6mm; border-radius: 50%; background: #fff; color: var(--c); display: flex; align-items: center; justify-content: center; }
    .card h2 .ico svg { width: 3.8mm; height: 3.8mm; }
    .card .body {
        flex: 1; min-height: 0; overflow: hidden; padding: 2mm 3mm 1.5mm;
        border: .35mm solid var(--c); border-top: 0; border-radius: 0 0 2.4mm 2.4mm;
        background: linear-gradient(180deg, #fff 0%, #fff 70%, var(--soft) 100%);
    }
    .clamp1 { display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden; }
    .clamp2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .clamp3 { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
    .none { color: #8a9890; font-style: italic; font-size: 8pt; padding: 1mm 0; }
    .more { color: #5c6b62; font-size: 7.5pt; padding-top: 1mm; }
    .muted { color: #5c6b62; }

    /* 1. Personal information */
    .prow { display: flex; align-items: flex-end; gap: 1.6mm; height: 5mm; border-bottom: .25mm solid #b3c2b8; }
    .prow.tall { height: 8mm; }
    .prow svg { flex: none; width: 3.5mm; height: 3.5mm; color: var(--c); margin-bottom: .9mm; }
    .prow .l { flex: none; width: 26mm; font-weight: bold; font-size: 8pt; padding-bottom: .7mm; }
    .prow .v { flex: 1; min-width: 0; padding-bottom: .7mm; line-height: 1.12; }
    .prow .v span { display: block; }
    .prow.tall .v { padding-bottom: .5mm; }

    /* 2. Education and 4. Work: a timeline */
    .tl { position: relative; }
    .tl::before { content: ''; position: absolute; left: 1.1mm; top: 2.4mm; bottom: 2.4mm; width: .5mm; background: var(--c); }
    .tl .item { position: relative; padding-left: 5mm; margin-bottom: .8mm; display: flex; gap: 2mm; align-items: flex-start; }
    .tl .item::before { content: ''; position: absolute; left: 0; top: 1.5mm; width: 2.7mm; height: 2.7mm; border-radius: 50%; background: #fff; border: .55mm solid var(--c); }
    .pill { flex: none; background: #cfe8a8; color: #1c4d27; font-weight: bold; font-size: 7.8pt; border-radius: 1.4mm; padding: .9mm 1.6mm; width: 23mm; text-align: center; line-height: 1.15; }
    .item .t { flex: 1; min-width: 0; }
    .item .t b { font-size: 8.6pt; }
    .item .t div { line-height: 1.12; }

    /* 3. Eligibility and 5. Trainings: checked lists */
    .chk { display: flex; gap: 2mm; align-items: flex-start; margin-bottom: 1mm; }
    .chk .box { flex: none; width: 3.6mm; height: 3.6mm; margin-top: .3mm; border: .4mm solid var(--c); border-radius: .8mm; color: var(--c); display: flex; align-items: center; justify-content: center; }
    .chk .box svg { width: 2.7mm; height: 2.7mm; stroke-width: 3.4; }
    .chk .t { flex: 1; min-width: 0; line-height: 1.15; }
    .chk .t b { font-size: 8.5pt; }
    .chk .t small { font-size: 7.3pt; color: #5c6b62; display: block; }

    /* 6. Other information */
    .orow { display: flex; gap: 2mm; align-items: flex-start; padding: 1.1mm 0; border-bottom: .25mm solid #c3d0c8; }
    .orow:last-child { border-bottom: 0; }
    .orow .ico { flex: none; width: 7mm; height: 7mm; border-radius: 50%; border: .4mm solid var(--c); color: var(--c); display: flex; align-items: center; justify-content: center; }
    .orow .ico svg { width: 4mm; height: 4mm; }
    .orow .lab { flex: none; width: 24mm; align-self: center; background: var(--soft); color: #17467f; font-weight: bold; font-size: 7.8pt; text-align: center; border-radius: 1.4mm; padding: 1mm .8mm; line-height: 1.12; }
    .orow .val { flex: 1; min-width: 0; align-self: center; line-height: 1.18; }

    /* 7. References */
    .ref { display: flex; gap: 2.4mm; align-items: flex-start; padding: 1.4mm 0; border-bottom: .25mm solid #c3d0c8; }
    .ref:last-child { border-bottom: 0; }
    .ref .ico { flex: none; width: 7.5mm; height: 7.5mm; border-radius: 50%; background: var(--soft); color: var(--c); display: flex; align-items: center; justify-content: center; }
    .ref .ico svg { width: 4.4mm; height: 4.4mm; }
    .ref .t { flex: 1; min-width: 0; line-height: 1.18; }
    .ref .t b { font-size: 8.8pt; }
    .ref .t div { display: flex; gap: 1mm; align-items: flex-start; }
    .ref .t div svg { flex: none; width: 3mm; height: 3mm; margin-top: .3mm; color: var(--c); }

    .foot { position: absolute; left: 9mm; bottom: 3.4mm; right: 70mm; color: #fff; font-size: 6.8pt; line-height: 1.25; }
</style>
</head>
<body>
@include('profile-summary.icons')

@php
    $personalIcons = ['Name' => 'user', 'Age' => 'cake', 'Sex' => 'venus-and-mars', 'Civil Status' => 'heart', 'Date of Birth' => 'calendar', 'Place of Birth' => 'map-pin', 'Residential Address' => 'house', 'Mobile' => 'phone', 'Email' => 'mail'];
    $otherIcons = ['Special Skills & Hobbies' => 'cog', 'Academic Distinctions' => 'trophy', 'Awards & Recognitions' => 'medal', 'Association Membership' => 'users-round'];
@endphp

<div class="sheet">
    {{-- Top artwork: the green banner, and a stylised Bicol scene (volcano, palms, rice fields) behind it --}}
    <svg class="art top" viewBox="0 0 210 30" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#a9d8f2"/><stop offset="1" stop-color="#eef8fb"/></linearGradient>
            <linearGradient id="ban" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#0f5a26"/><stop offset="1" stop-color="#2f8f3e"/></linearGradient>
            <linearGradient id="fade" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset="1" stop-color="#fff"/></linearGradient>
        </defs>
        <rect width="210" height="30" fill="url(#sky)"/>
        <ellipse cx="150" cy="6" rx="14" ry="2.6" fill="#fff" opacity=".85"/><ellipse cx="168" cy="9" rx="10" ry="2" fill="#fff" opacity=".8"/><ellipse cx="124" cy="10" rx="9" ry="1.8" fill="#fff" opacity=".7"/>
        <path d="M104 22 C124 21 138 14 148 7 C152 4 156 4 160 7 C170 14 186 21 210 22 Z" fill="#86aac4"/>
        <path d="M148 7 C152 4 156 4 160 7 C163 9 165 11 168 13 C160 11 152 12 144 13 C146 10 147 8 148 7 Z" fill="#a9c8dc"/>
        <path d="M96 24 C130 20 160 25 210 21 V30 H96 Z" fill="#6cbc3a"/>
        <path d="M96 26 C130 23 160 27 210 24 V30 H96 Z" fill="#8ed257"/>
        <path d="M96 28 C130 26 160 29 210 27 V30 H96 Z" fill="#5fae33"/>
        <g stroke="#5a3d22" stroke-width=".7" fill="none" stroke-linecap="round"><path d="M120 24 C121 20 120 17 121 14"/><path d="M132 23 C131 19 132 17 131 13"/><path d="M196 23 C195 19 196 17 195 13"/></g>
        <g fill="#2b7a30"><ellipse cx="121" cy="13" rx="4" ry="1.1" transform="rotate(-18 121 13)"/><ellipse cx="121" cy="13" rx="4" ry="1.1" transform="rotate(22 121 13)"/><ellipse cx="121" cy="13" rx="3" ry="1" transform="rotate(75 121 13)"/>
            <ellipse cx="131" cy="12" rx="4" ry="1.1" transform="rotate(-20 131 12)"/><ellipse cx="131" cy="12" rx="4" ry="1.1" transform="rotate(20 131 12)"/>
            <ellipse cx="195" cy="12" rx="4" ry="1.1" transform="rotate(-18 195 12)"/><ellipse cx="195" cy="12" rx="4" ry="1.1" transform="rotate(22 195 12)"/><ellipse cx="195" cy="12" rx="3" ry="1" transform="rotate(75 195 12)"/></g>
        <rect y="22" width="210" height="8" fill="url(#fade)"/>
        <path d="M0 0 H116 C116 0 104 20 66 24 C38 27 14 25 0 30 Z" fill="url(#ban)"/>
        <path d="M0 31 C16 26 40 29 68 25.6 C102 22 114 8 119 0" fill="none" stroke="#b9e08a" stroke-width="1"/>
    </svg>
    <div class="title">Personal &amp; Professional Profile</div>

    <div class="who">
        <div class="photo">
            @if($s['photo'])
                <img src="{{ $s['photo'] }}" alt="">
            @else
                <svg viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg"><rect width="100" height="100" fill="#d9dedb"/><circle cx="50" cy="38" r="17" fill="#9aa39e"/><path d="M14 100 C14 70 30 60 50 60 C70 60 86 70 86 100 Z" fill="#9aa39e"/></svg>
            @endif
        </div>
        <div class="who-text">
            <div class="who-name">{{ $s['name'] ?: 'Name not filled in yet' }}</div>
            <div class="headline"><div>{{ $s['headline'][0] ?: '—' }}</div><div>{{ $s['headline'][1] ?: '—' }}</div></div>
        </div>
    </div>

    <div class="cols">
        <div class="col left">
            <section class="card" style="flex: 60">
                <h2><span class="ico"><svg><use href="#ic-id-card"/></svg></span>1. Personal Information</h2>
                <div class="body">
                    @foreach($s['personal'] as $label => $value)
                        <div class="prow {{ $label === 'Residential Address' ? 'tall' : '' }}">
                            <svg><use href="#ic-{{ $personalIcons[$label] }}"/></svg>
                            <span class="l">{{ $label }}</span>
                            <span class="v"><span class="{{ $label === 'Residential Address' ? 'clamp2' : 'clamp1' }}">{{ $value ?: '—' }}</span></span>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="card b" style="flex: 48">
                <h2><span class="ico"><svg><use href="#ic-graduation-cap"/></svg></span>2. Educational Background</h2>
                <div class="body">
                    <div class="tl">
                        @forelse($s['education']['rows'] as $row)
                            <div class="item">
                                <div class="pill">{{ $row['level'] }}</div>
                                <div class="t">
                                    <div class="clamp1"><b>{{ $row['school'] ?: '—' }}</b></div>
                                    <div class="clamp1 muted">{{ collect([$row['course'], $row['years']])->filter()->join(' · ') }}</div>
                                </div>
                            </div>
                        @empty
                            <div class="none">No education entered yet.</div>
                        @endforelse
                    </div>
                    @if($s['education']['more'] > 0)<div class="more">+ {{ $s['education']['more'] }} more in the PDS</div>@endif
                </div>
            </section>

            <section class="card" style="flex: 37">
                <h2><span class="ico"><svg><use href="#ic-clipboard-check"/></svg></span>3. Civil Service Eligibility</h2>
                <div class="body">
                    @forelse($s['eligibility']['rows'] as $row)
                        <div class="chk">
                            <span class="box"><svg><use href="#ic-check"/></svg></span>
                            <div class="t"><b class="clamp1">{{ $row['name'] ?: '—' }}</b>@if($row['detail'])<small class="clamp1">{{ $row['detail'] }}</small>@endif</div>
                        </div>
                    @empty
                        <div class="none">No eligibility entered yet.</div>
                    @endforelse
                    @if($s['eligibility']['more'] > 0)<div class="more">+ {{ $s['eligibility']['more'] }} more in the PDS</div>@endif
                </div>
            </section>

            <section class="card b" style="flex: 48">
                <h2><span class="ico"><svg><use href="#ic-briefcase"/></svg></span>4. Work Experience</h2>
                <div class="body">
                    <div class="tl">
                        @forelse($s['work']['rows'] as $row)
                            <div class="item">
                                <div class="pill">{{ $row['period'] ?: '—' }}</div>
                                <div class="t">
                                    <div class="clamp1"><b>{{ $row['title'] ?: '—' }}</b></div>
                                    <div class="clamp1 muted">{{ collect([$row['where'], $row['status']])->filter()->join(' · ') }}</div>
                                </div>
                            </div>
                        @empty
                            <div class="none">No work experience entered yet.</div>
                        @endforelse
                    </div>
                    @if($s['work']['more'] > 0)<div class="more">+ {{ $s['work']['more'] }} earlier jobs in the PDS</div>@endif
                </div>
            </section>
        </div>

        <div class="col right">
            <section class="card" style="flex: 78">
                <h2 class="long"><span class="ico"><svg><use href="#ic-users-round"/></svg></span>5. Learning &amp; Development / Trainings Attended</h2>
                <div class="body">
                    @forelse($s['trainings']['rows'] as $row)
                        <div class="chk">
                            <span class="box"><svg><use href="#ic-check"/></svg></span>
                            <div class="t"><b class="clamp1">{{ $row['title'] ?: '—' }}</b>@if($row['detail'])<small class="clamp1">{{ $row['detail'] }}</small>@endif</div>
                        </div>
                    @empty
                        <div class="none">No trainings entered yet.</div>
                    @endforelse
                    @if($s['trainings']['more'] > 0)<div class="more">+ {{ $s['trainings']['more'] }} more in the PDS</div>@endif
                </div>
            </section>

            <section class="card b" style="flex: 64">
                <h2><span class="ico"><svg><use href="#ic-info"/></svg></span>6. Other Information</h2>
                <div class="body">
                    @foreach($s['other'] as $label => $value)
                        <div class="orow">
                            <span class="ico"><svg><use href="#ic-{{ $otherIcons[$label] }}"/></svg></span>
                            <span class="lab">{{ $label }}</span>
                            <span class="val clamp3">{{ $value ?: '—' }}</span>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="card" style="flex: 55">
                <h2><span class="ico"><svg><use href="#ic-users"/></svg></span>7. Reference Persons</h2>
                <div class="body">
                    @forelse($s['references'] as $row)
                        <div class="ref">
                            <span class="ico"><svg><use href="#ic-user-round"/></svg></span>
                            <div class="t">
                                <b class="clamp1">{{ $row['name'] ?: '—' }}</b>
                                @if($row['detail'])<div><svg><use href="#ic-map-pin"/></svg><span class="clamp2 muted">{{ $row['detail'] }}</span></div>@endif
                            </div>
                        </div>
                    @empty
                        <div class="none">No references entered yet.</div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>

    {{-- Bottom artwork: hills, a greenhouse, a weather mast and a solar panel --}}
    <svg class="art bottom" viewBox="0 0 210 30" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M0 17 C30 9 60 19 100 13 C140 7 170 17 210 11 V30 H0 Z" fill="#c5e39b"/>
        <path d="M0 21 C40 15 80 25 120 18 C160 12 190 21 210 17 V30 H0 Z" fill="#82c546"/>
        <path d="M0 26 C50 21 100 28 150 23 C180 20 200 24 210 23 V30 H0 Z" fill="#2e8a3c"/>
        <g fill="#eaf6ee" opacity=".9"><rect x="118" y="14" width="28" height="6" rx=".6"/></g>
        <g stroke="#2e8a3c" stroke-width=".35"><path d="M118 14 L132 11 L146 14"/><path d="M125 14 V20 M132 14 V20 M139 14 V20"/></g>
        <g stroke="#5b6b73" stroke-width=".6" fill="none" stroke-linecap="round"><path d="M172 22 V6"/><path d="M168 9 H176"/><path d="M169.5 7 L174.5 11 M174.5 7 L169.5 11"/></g>
        <circle cx="172" cy="5.4" r=".9" fill="#5b6b73"/>
        <g><path d="M184 13 L204 10 L206 16 L186 19 Z" fill="#1d4f91"/><path d="M190 12 L192 18 M196 11.2 L198 17.2 M200 10.6 L202 16.6 M185 16 L205 13" stroke="#9fc0e6" stroke-width=".3"/><path d="M195 18 V23" stroke="#5b6b73" stroke-width=".7"/></g>
    </svg>
    <div class="foot">Summary of the Personal Data Sheet (CS Form 212), made {{ $s['made_on'] }} by DA RFO 5 HRIS. For the official form, print the PDS.</div>
</div>
</body>
</html>
