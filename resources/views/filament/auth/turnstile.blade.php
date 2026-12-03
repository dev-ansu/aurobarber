@if(config('services.turnstile.site_key'))
    <div id="filament-turnstile-wrapper" class="my-4 flex flex-col items-center justify-center" wire:ignore>
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        <div id="filament-turnstile-widget"
             class="cf-turnstile"
             data-sitekey="{{ config('services.turnstile.site_key') }}"
             data-action="login"
             data-theme="dark"
             data-callback="onFilamentTurnstileSuccess"
             data-expired-callback="onFilamentTurnstileExpired"
             data-error-callback="onFilamentTurnstileExpired"></div>
        <script>
            (function () {
                function findLoginComponent() {
                    const wrapper = document.getElementById('filament-turnstile-wrapper');
                    const el = wrapper ? wrapper.closest('[wire\\:id]') : document.querySelector('[wire\\:id]');
                    return (el && window.Livewire) ? window.Livewire.find(el.getAttribute('wire:id')) : null;
                }

                window.onFilamentTurnstileSuccess = function (token) {
                    const component = findLoginComponent();
                    if (component) {
                        component.set('turnstileToken', token);
                    }
                };

                window.onFilamentTurnstileExpired = function () {
                    const component = findLoginComponent();
                    if (component) {
                        component.set('turnstileToken', null);
                    }
                };

                if (!window.__aurobarberTurnstileResetBound) {
                    window.__aurobarberTurnstileResetBound = true;
                    window.addEventListener('turnstile-reset', function () {
                        const component = findLoginComponent();
                        if (component) {
                            component.set('turnstileToken', null);
                        }
                        if (window.turnstile && typeof window.turnstile.reset === 'function') {
                            try {
                                const widget = document.getElementById('filament-turnstile-widget');
                                if (widget) {
                                    window.turnstile.reset(widget);
                                } else {
                                    window.turnstile.reset();
                                }
                            } catch (e) {
                                try { window.turnstile.reset(); } catch (_) {}
                            }
                        }
                    });
                }
            })();
        </script>
    </div>
@endif
