# Manual de Implantação e Deploy Seguro — VPS (`aurosoft-vps`)

Diretório de produção: `/var/www/aurobarber` (compartilhando a VPS com `/var/www/aurosoft`).

## Pré-requisitos antes do deploy

1. Confirmar testes locais 100% verdes (`php artisan test`).
2. Confirmar formatação (`vendor/bin/pint --dirty`).
3. Se houve alteração em views/CSS/JS, gerar build (`npm run build`).
4. Garantir backup recente validado antes de rodar migrations.

## Checklist de Deploy

```bash
cd /var/www/aurobarber
git pull origin main
composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build
php artisan migrate --force
php artisan saas:migrate-tenants
php artisan aurobarber:sync-tenant-health
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

> **Atenção:** nunca rode apenas `php artisan migrate --force` sem executar `php artisan saas:migrate-tenants` em seguida. Esquecer esse passo deixa os schemas `tenant_*` sem colunas novas (ex.: `amount_paid`, `financial_type_id` em `payables`).

## Segurança de Ambiente na VPS

- Manter `/var/www/aurobarber/.env` com permissão `600` e dono `www-data:www-data`.
- Definir `TRUSTED_PROXIES=127.0.0.1,::1` (ou o IP interno do proxy reverso) no `.env`.
- Verificar `storage/logs/laravel-YYYY-MM-DD.log` imediatamente após o deploy.
