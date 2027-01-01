<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Affiche QR code') }} · {{ $salon->name }}</title>
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:600,800|cairo:600,800,900&display=swap" rel="stylesheet">
    <style>
        @page { size: A5 portrait; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; background: #e9edf3; font-family: 'Cairo', 'Plus Jakarta Sans', sans-serif; color: #0d1b33; }
        .sheet { width: 148mm; height: 210mm; margin: 10mm auto; background: #fff; display: flex; flex-direction: column; align-items: center; text-align: center; overflow: hidden; }
        .top { width: 100%; background: {{ $salon->color }}; color: #fff; padding: 9mm 8mm 13mm; }
        .logo { height: 18mm; max-width: 60mm; object-fit: contain; background: #fff; border-radius: 4mm; padding: 1.5mm; }
        .initial { display: inline-grid; place-items: center; width: 18mm; height: 18mm; border-radius: 4mm; background: rgba(255,255,255,.18); font-size: 11mm; font-weight: 900; }
        h1 { margin: 3mm 0 0; font-size: 9mm; font-weight: 900; line-height: 1.15; }
        .qr { margin-top: -8mm; background: #fff; padding: 4mm; border-radius: 6mm; box-shadow: 0 2mm 6mm rgba(13,27,51,.15); }
        .qr svg { display: block; width: 72mm; height: 72mm; }
        .ar { margin: 6mm 8mm 0; font-size: 7.4mm; font-weight: 900; line-height: 1.35; }
        .fr { margin: 2mm 8mm 0; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 4.2mm; font-weight: 600; color: #5b6b80; direction: ltr; }
        .steps { display: flex; gap: 3mm; margin: 5mm 8mm 0; font-size: 3.8mm; font-weight: 800; }
        .steps span { flex: 1; padding: 2.5mm 2mm; border-radius: 3mm; background: #f4f7fb; }
        .foot { margin-top: auto; padding: 4mm; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 3mm; color: #8a97a8; direction: ltr; }
        .bar { position: sticky; top: 0; display: flex; justify-content: center; gap: 8px; padding: 10px; background: #001643; }
        .bar button, .bar a { font: 700 14px 'Plus Jakarta Sans', sans-serif; padding: 9px 16px; border-radius: 8px; border: 0; background: #008cd9; color: #fff; text-decoration: none; cursor: pointer; }
        .bar a { background: rgba(255,255,255,.12); }
        /* sur téléphone : l'affiche A5 est réduite à la largeur de l'écran (l'impression reste en A5) */
        @media screen and (max-width: 600px) { .sheet { margin: 8px auto; } }
        @media print { .bar { display: none; } html, body { background: #fff; } .sheet { margin: 0; } }
    </style>
</head>
<body>
<div class="bar"><button onclick="window.print()">{{ __('Imprimer') }}</button><a href="{{ route('settings.edit') }}#affiche">{{ __('Retour') }}</a></div>
<div class="sheet">
    <div class="top">
        @if ($salon->logoUrl())<img class="logo" src="{{ $salon->logoUrl() }}" alt="">@else<span class="initial">{{ $salon->initial() }}</span>@endif
        <h1>{{ $salon->name }}</h1>
    </div>
    <div class="qr">{!! $qr !!}</div>
    @php($both = $salon->hasQueue() && $salon->hasBooking())
    @if ($salon->fideliteOn())
        <p class="ar">امسح الكود 📱<br>دورك، موعدك وكارطة الوفاء</p>
        <p class="fr">Scannez : votre tour, votre rendez-vous et votre carte de fidélité</p>
    @elseif ($both)
        <p class="ar">امسح الكود 📱<br>خذ دورك ولا احجز موعدك</p>
        <p class="fr">Scannez pour prendre votre tour ou réserver</p>
    @elseif ($salon->hasQueue())
        <p class="ar">امسح الكود 📱<br>خذ دورك وما تستناش في الصالون</p>
        <p class="fr">Scannez pour prendre votre tour sans attendre sur place</p>
    @else
        <p class="ar">امسح الكود 📱<br>احجز موعدك في ثواني</p>
        <p class="fr">Scannez pour réserver votre rendez-vous</p>
    @endif
    <div class="steps">
        <span>① امسح</span>
        <span>② {{ $salon->hasQueue() ? 'خذ رقمك' : 'اختار الوقت' }}</span>
        <span>③ {{ $salon->hasQueue() ? 'نبعثولك كي يقرب دورك' : 'نفكّروك قبل الموعد' }}</span>
    </div>
    <p class="foot">01Salon · {{ config('salon.vendor_name') }}</p>
</div>
<script>
    (function () {
        var sheet = document.querySelector('.sheet');
        function fit() { sheet.style.zoom = ''; var w = Math.min(window.innerWidth, screen.width || window.innerWidth); var z = Math.min(1, (w - 16) / sheet.offsetWidth); if (z < 1) sheet.style.zoom = z; }
        fit(); window.addEventListener('resize', fit);
        window.addEventListener('beforeprint', function () { sheet.style.zoom = ''; });
        window.addEventListener('afterprint', fit);
    })();
</script>
</body>
</html>
