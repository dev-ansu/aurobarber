<footer class="bg-zinc-950 border-t border-white/[0.07] py-12 text-zinc-400 text-xs">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <div class="flex flex-col md:flex-row items-center justify-between gap-6">
            <x-brand-logo
                variant="product"
                size="sm"
                theme="dark"
                subtitle="Tecnologia em Gestão & Agendamento para Barbearias"
            />

            <div class="flex flex-wrap items-center justify-center gap-6 text-zinc-400 font-medium">
                <a href="/#recursos" class="hover:text-amber-400 transition-colors">Sistema</a>
                <a href="/#modulos" class="hover:text-amber-400 transition-colors">Módulos</a>
                <a href="/#planos" class="hover:text-amber-400 transition-colors">Planos</a>
                <a href="/#faq" class="hover:text-amber-400 transition-colors">Dúvidas</a>
                <a href="{{ url('/login') }}" class="hover:text-amber-400 transition-colors">Entrar no painel</a>
            </div>
        </div>

        <div class="pt-6 border-t border-white/[0.06] flex flex-col sm:flex-row items-center justify-between gap-4 text-[11px] text-zinc-500">
            <div>
                &copy; {{ date('Y') }} AuroBarber &bull; Uma solução <strong class="text-zinc-300">Aurosoft Tecnologia</strong>. Todos os direitos reservados.
            </div>
            <div class="flex flex-wrap items-center justify-center gap-4">
                <a href="{{ route('terms') }}" class="hover:text-amber-400 transition-colors">Termos de Uso</a>
                <span aria-hidden="true">•</span>
                <a href="{{ route('privacy') }}" class="hover:text-amber-400 transition-colors">Privacidade (LGPD)</a>
                <span aria-hidden="true">•</span>
                <span>SSL 256-bit</span>
                <span aria-hidden="true">•</span>
                <span>Lei do Salão Parceiro</span>
            </div>
        </div>
    </div>
</footer>
