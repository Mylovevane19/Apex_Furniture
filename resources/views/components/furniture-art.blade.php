@props(['kind' => 'credenza'])
@php $id = 'fa'.substr(md5(uniqid('', true)), 0, 6); @endphp
<svg viewBox="0 0 640 400" xmlns="http://www.w3.org/2000/svg" role="img" {{ $attributes->merge(['class' => 'w-full h-full']) }}>
    <defs>
        <linearGradient id="{{ $id }}wall" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#EFE7DE"/><stop offset="1" stop-color="#E4D8CB"/>
        </linearGradient>
        <linearGradient id="{{ $id }}floor" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#CDB9A4"/><stop offset="1" stop-color="#B9A189"/>
        </linearGradient>
        <linearGradient id="{{ $id }}walnut" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#5A3424"/><stop offset=".55" stop-color="#4A2A1C"/><stop offset="1" stop-color="#3A2016"/>
        </linearGradient>
        <linearGradient id="{{ $id }}oak" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#D9B98E"/><stop offset="1" stop-color="#B8915F"/>
        </linearGradient>
        <linearGradient id="{{ $id }}brass" x1="0" y1="0" x2="1" y2="0">
            <stop offset="0" stop-color="#9C7A3C"/><stop offset=".5" stop-color="#E2C27A"/><stop offset="1" stop-color="#9C7A3C"/>
        </linearGradient>
        <radialGradient id="{{ $id }}shadow" cx=".5" cy=".5" r=".5">
            <stop offset="0" stop-color="#3A2016" stop-opacity=".35"/><stop offset="1" stop-color="#3A2016" stop-opacity="0"/>
        </radialGradient>
    </defs>
    <rect width="640" height="290" fill="url(#{{ $id }}wall)"/>
    <rect y="290" width="640" height="110" fill="url(#{{ $id }}floor)"/>
    <g stroke="#D4C3B2" stroke-width="1">
        @for ($x = 40; $x < 640; $x += 80)<line x1="{{ $x }}" y1="0" x2="{{ $x }}" y2="290"/>@endfor
    </g>
    <ellipse cx="320" cy="318" rx="250" ry="18" fill="url(#{{ $id }}shadow)"/>

    @switch($kind)
        @case('table')
            {{-- Boardroom table in perspective --}}
            <polygon points="110,212 530,212 590,252 50,252" fill="url(#{{ $id }}walnut)"/>
            <polygon points="50,252 590,252 590,264 50,264" fill="#2E1911"/>
            <rect x="250" y="226" width="140" height="6" rx="3" fill="url(#{{ $id }}brass)"/>
            <polygon points="150,264 180,264 200,318 170,318" fill="#2E1911"/>
            <polygon points="460,264 490,264 470,318 440,318" fill="#2E1911"/>
            @foreach ([150, 230, 310, 390, 470] as $cx)
                <rect x="{{ $cx - 16 }}" y="182" width="32" height="34" rx="8" fill="#7E6A58"/>
            @endforeach
            <g stroke="#6B3E2B" stroke-opacity=".6" fill="none">
                <path d="M120 222 C250 218 380 226 540 222"/><path d="M90 236 C240 232 400 242 560 238"/>
            </g>
            @break
        @case('panel')
            {{-- Acoustic slat wall paneling --}}
            <rect x="120" y="40" width="400" height="250" fill="#2E1911"/>
            @for ($x = 128; $x < 516; $x += 16)
                <rect x="{{ $x }}" y="40" width="10" height="250" fill="url(#{{ $id }}oak)"/>
            @endfor
            <rect x="200" y="250" width="240" height="52" rx="4" fill="url(#{{ $id }}walnut)"/>
            <rect x="200" y="250" width="240" height="5" fill="url(#{{ $id }}brass)"/>
            @break
        @case('desk')
            {{-- Curved reception desk --}}
            <path d="M90 300 L90 196 Q320 150 550 196 L550 300 Z" fill="url(#{{ $id }}oak)"/>
            <path d="M80 196 Q320 146 560 196 L560 184 Q320 134 80 184 Z" fill="#F4EFE8"/>
            @for ($i = 0; $i < 13; $i++)
                @php $x = 110 + $i * 34; @endphp
                <line x1="{{ $x }}" y1="{{ 196 - 22 * sin(M_PI * ($x - 90) / 460) }}" x2="{{ $x }}" y2="300" stroke="#A87F4E" stroke-opacity=".55"/>
            @endfor
            <rect x="90" y="292" width="460" height="8" fill="url(#{{ $id }}brass)"/>
            @break
        @default
            {{-- Floating credenza with brass inlay --}}
            <rect x="110" y="170" width="420" height="120" rx="6" fill="url(#{{ $id }}walnut)"/>
            <rect x="110" y="170" width="420" height="8" rx="3" fill="#6B3E2B"/>
            @foreach ([215, 320, 425] as $x)
                <line x1="{{ $x }}" y1="182" x2="{{ $x }}" y2="284" stroke="#2E1911" stroke-width="2"/>
            @endforeach
            <rect x="110" y="226" width="420" height="5" fill="url(#{{ $id }}brass)"/>
            @foreach ([162, 267, 372, 477] as $x)
                <rect x="{{ $x - 18 }}" y="246" width="36" height="4" rx="2" fill="url(#{{ $id }}brass)"/>
            @endforeach
            <g stroke="#7A4A33" stroke-opacity=".45" fill="none">
                <path d="M120 196 C200 190 280 202 360 194 S480 200 520 192"/><path d="M120 266 C220 260 300 272 380 262 S480 270 520 262"/>
            </g>
            <rect x="160" y="128" width="54" height="42" rx="4" fill="#52643D" opacity=".85"/>
            <ellipse cx="187" cy="120" rx="34" ry="22" fill="#6E8455"/>
            <rect x="420" y="140" width="66" height="30" rx="3" fill="#F4EFE8"/>
            <rect x="430" y="132" width="46" height="8" rx="2" fill="#862D19"/>
    @endswitch
</svg>
