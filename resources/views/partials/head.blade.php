<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<script>
    (() => {
        const mobileUserAgent = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
        const coarsePointer = window.matchMedia('(pointer: coarse)');
        const applyDetectedMode = (isCoarsePointer) => {
            document.documentElement.dataset.navigationMode =
                mobileUserAgent || isCoarsePointer ? 'mobile' : 'desktop';
        };

        applyDetectedMode(coarsePointer.matches);

        if (typeof coarsePointer.addEventListener === 'function') {
            coarsePointer.addEventListener('change', (event) => applyDetectedMode(event.matches));
        } else {
            coarsePointer.addListener((event) => applyDetectedMode(event.matches));
        }
    })();
</script>

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance
