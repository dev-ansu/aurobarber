// Micro-animações leves e performáticas para a Landing Page (Alpine.js + IntersectionObserver nativo)
document.addEventListener('alpine:init', () => {
    const prefersReducedMotion = () =>
        typeof window !== 'undefined' &&
        window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /**
     * Reveal suave no scroll usando GPU (opacity + transform) com IntersectionObserver.
     * Desconecta automaticamente após exibir (custo zero após a primeira entrada).
     */
    window.Alpine.data('abReveal', (delay = 0) => ({
        shown: false,
        delay: Number(delay) || 0,
        init() {
            if (prefersReducedMotion() || typeof IntersectionObserver === 'undefined') {
                this.shown = true;
                return;
            }

            const observer = new IntersectionObserver(
                (entries) => {
                    for (const entry of entries) {
                        if (entry.isIntersecting) {
                            if (this.delay > 0) {
                                window.setTimeout(() => {
                                    this.shown = true;
                                }, this.delay);
                            } else {
                                this.shown = true;
                            }
                            observer.disconnect();
                            break;
                        }
                    }
                },
                { threshold: 0.12, rootMargin: '0px 0px -32px 0px' }
            );

            observer.observe(this.$el);
        },
    }));

    /**
     * Contador numérico animado com requestAnimationFrame (ease-out cubic).
     * Aceita texto livre do CMS (ex.: "30 seg", "0% Taxa", "3 min", "5,0") ou número explícito.
     */
    window.Alpine.data('abCounter', (rawValue = '', options = {}) => ({
        display: String(rawValue ?? ''),
        animated: false,
        init() {
            const raw = String(rawValue ?? '').trim();
            const match = raw.match(/^([^\d\-]*)(-?\d+(?:[.,]\d+)?)(.*)$/);

            if (!match || prefersReducedMotion() || typeof IntersectionObserver === 'undefined') {
                this.display = raw;
                return;
            }

            const prefix = options.prefix ?? match[1] ?? '';
            const numericToken = match[2];
            const suffix = options.suffix ?? match[3] ?? '';
            const usesComma = numericToken.includes(',');
            const decimals = options.decimals ?? (numericToken.includes('.') || usesComma
                ? (numericToken.split(/[.,]/)[1]?.length ?? 0)
                : 0);
            const target = Number(numericToken.replace(',', '.'));

            if (!Number.isFinite(target)) {
                this.display = raw;
                return;
            }

            // Para "0%" ou "0", faz uma contagem regressiva sutil (ex.: 15 -> 0) para dar vida ao dado
            const startValue = options.start ?? (target === 0 && raw.includes('%') ? 15 : 0);
            const duration = Number(options.duration ?? 850);

            const formatVal = (val) => {
                const fixed = decimals > 0 ? val.toFixed(decimals) : String(Math.round(val));
                return prefix + (usesComma ? fixed.replace('.', ',') : fixed) + suffix;
            };

            const run = () => {
                if (this.animated) return;
                this.animated = true;
                const startTime = performance.now();

                const step = (now) => {
                    const progress = Math.min((now - startTime) / duration, 1);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    const current = startValue + (target - startValue) * eased;
                    this.display = formatVal(current);

                    if (progress < 1) {
                        requestAnimationFrame(step);
                    } else {
                        this.display = raw;
                    }
                };

                requestAnimationFrame(step);
            };

            const observer = new IntersectionObserver(
                (entries) => {
                    for (const entry of entries) {
                        if (entry.isIntersecting) {
                            run();
                            observer.disconnect();
                            break;
                        }
                    }
                },
                { threshold: 0.25 }
            );

            observer.observe(this.$el);
        },
    }));

    /**
     * Simulador de Lucro com interpolação suave dos números ao arrastar os sliders.
     */
    window.Alpine.data('abRoiCalculator', (initialCuts = 25, initialTicket = 50) => ({
        cutsPerDay: Number(initialCuts) || 25,
        avgTicket: Number(initialTicket) || 50,
        displayHours: Math.round((Number(initialCuts) || 25) * 2.2),
        displayMonthly: Math.round((Number(initialCuts) || 25) * 26 * (Number(initialTicket) || 50) * 0.16),
        displayAnnual: Math.round((Number(initialCuts) || 25) * 26 * (Number(initialTicket) || 50) * 0.16 * 12),
        _rafId: null,
        init() {
            this.$watch('cutsPerDay', () => this.animateTargets());
            this.$watch('avgTicket', () => this.animateTargets());
        },
        animateTargets() {
            const targetHours = Math.round(Number(this.cutsPerDay) * 2.2);
            const targetMonthly = Math.round(Number(this.cutsPerDay) * 26 * Number(this.avgTicket) * 0.16);
            const targetAnnual = Math.round(targetMonthly * 12);

            if (prefersReducedMotion()) {
                this.displayHours = targetHours;
                this.displayMonthly = targetMonthly;
                this.displayAnnual = targetAnnual;
                return;
            }

            if (this._rafId) {
                cancelAnimationFrame(this._rafId);
            }

            const startHours = this.displayHours;
            const startMonthly = this.displayMonthly;
            const startAnnual = this.displayAnnual;
            const startTime = performance.now();
            const duration = 260;

            const tick = (now) => {
                const progress = Math.min((now - startTime) / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 3);

                this.displayHours = Math.round(startHours + (targetHours - startHours) * eased);
                this.displayMonthly = Math.round(startMonthly + (targetMonthly - startMonthly) * eased);
                this.displayAnnual = Math.round(startAnnual + (targetAnnual - startAnnual) * eased);

                if (progress < 1) {
                    this._rafId = requestAnimationFrame(tick);
                } else {
                    this._rafId = null;
                }
            };

            this._rafId = requestAnimationFrame(tick);
        },
        formatBrl(value) {
            return Number(value || 0).toLocaleString('pt-BR');
        },
    }));
});
