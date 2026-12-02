@php
    $googleTagId = trim((string) config('services.google_tag.id', ''));
@endphp
@if ($googleTagId !== '')
<script async src="https://www.googletagmanager.com/gtm.js?id={{ urlencode($googleTagId) }}"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
</script>
@endif
