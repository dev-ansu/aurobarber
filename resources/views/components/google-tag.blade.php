@php
    $googleTagId = trim((string) config('services.google_tag.id', ''));
    $googleTagEvents = [];

    if ($googleTagId !== '' && app()->bound('session.store') && session()->isStarted()) {
        $rawEvents = session()->pull('google_tag_events', []);

        if (is_array($rawEvents)) {
            $googleTagEvents = array_values(array_filter(
                $rawEvents,
                static fn (mixed $item): bool => is_array($item) && isset($item['event']) && is_string($item['event']) && $item['event'] !== ''
            ));
        }
    }
@endphp
@if ($googleTagId !== '')
<script async src="https://www.googletagmanager.com/gtm.js?id={{ urlencode($googleTagId) }}"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
@foreach ($googleTagEvents as $googleTagEvent)
  window.dataLayer.push(@json($googleTagEvent));
@endforeach
</script>
@endif
