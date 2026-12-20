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
- Definir `TRUSTED_PROXIES=127.0.0.1,::1` no `.env` (ou os ranges da Cloudflare se houver proxy HTTP na frente).
- Verificar `storage/logs/laravel-YYYY-MM-DD.log` imediatamente após o deploy.

---

## Configuração do Domínio `aurobarber.com.br` + Subdomínios (`*.aurobarber.com.br`) + `master.aurobarber.com.br` no FrankenPHP (Zero Impacto no Cliente Atual)

> **Regra de ouro:** **não remova nem altere** o bloco atual de `barber.aurosoft.com.br` no seu `Caddyfile`. Ele continuará atendendo `/marinho` e `/admin/marinho` normalmente durante toda a transição.

### 1. DNS na Cloudflare (`aurobarber.com.br`)

No painel da Cloudflare, em **DNS → Records**, crie os 4 registros apontando para o **IP da VPS** (todos com **nuvem laranja / Proxied**):

| Tipo | Nome | Conteúdo | Proxy |
| :--- | :--- | :--- | :--- |
| `A` | `@` | `<IP_DA_VPS>` | Proxied (laranja) |
| `A` | `www` | `<IP_DA_VPS>` | Proxied (laranja) |
| `A` | `*` | `<IP_DA_VPS>` | Proxied (laranja) |
| `A` | `master` | `<IP_DA_VPS>` | Proxied (laranja) |

Em **SSL/TLS → Overview**, deixe o modo em **Full (strict)**.

### 2. Certificado SSL Wildcard via Cloudflare Origin Certificate (mais simples no FrankenPHP)

O binário padrão do FrankenPHP não vem com plugin DNS da Cloudflare para Let's Encrypt wildcard (`*.aurobarber.com.br`). O jeito mais simples e estável (sem recompilar o FrankenPHP e sem renovação a cada 90 dias) é usar o **Origin Certificate** da própria Cloudflare (válido por 15 anos):

1. No painel da Cloudflare, vá em **SSL/TLS → Origin Server → Create Certificate**.
2. Em **Hostnames**, deixe: `aurobarber.com.br` e `*.aurobarber.com.br` (validade 15 anos) e clique em **Create**.
3. Na VPS, salve os dois arquivos gerados:

```bash
sudo mkdir -p /etc/ssl/cloudflare
sudo nano /etc/ssl/cloudflare/aurobarber.pem   # Cole o "Origin Certificate"
sudo nano /etc/ssl/cloudflare/aurobarber.key   # Cole a "Private Key"
sudo chmod 600 /etc/ssl/cloudflare/aurobarber.key
```

### 3. Adicionar o novo bloco no `Caddyfile` do FrankenPHP (mantendo `barber.aurosoft.com.br` intacto)

Abra o seu `Caddyfile` atual na VPS e **adicione** o bloco abaixo (sem apagar o bloco de `barber.aurosoft.com.br` que já existe lá):

```caddyfile
aurobarber.com.br, www.aurobarber.com.br, *.aurobarber.com.br {
    tls /etc/ssl/cloudflare/aurobarber.pem /etc/ssl/cloudflare/aurobarber.key

    root * /var/www/aurobarber/public
    encode zstd br gzip

    php_server
}
```

> **Nota:** Se no seu `Caddyfile` atual você já usa diretivas extras dentro do bloco de `barber.aurosoft.com.br` (ex.: `log`, `header`, `worker`, `try_files` ou `file_server`), basta copiar essas mesmas diretivas para dentro desse bloco novo.

Valide e recarregue o FrankenPHP sem derrubar o cliente atual:

```bash
# Valide a sintaxe do Caddyfile (ajuste o caminho do seu Caddyfile)
frankenphp validate --config /etc/caddy/Caddyfile

# Recarregue o serviço (ajuste o nome do serviço systemd se for diferente, ex: frankenphp ou aurobarber)
sudo systemctl reload frankenphp
```

> **Alternativa sem nuvem laranja (DNS Only):** se preferir certificado Let's Encrypt direto no FrankenPHP para `*.aurobarber.com.br`, é necessário usar um build do FrankenPHP com o módulo `github.com/caddy-dns/cloudflare` e usar `tls { dns cloudflare {env.CLOUDFLARE_API_TOKEN} }` no lugar de `tls /etc/ssl/cloudflare/...`.

### 4. Variáveis de Ambiente no `/var/www/aurobarber/.env` (Rollout em 2 passos)

1. **Passo A (Validação silenciosa):** com o código novo já no ar e o bloco adicionado ao `Caddyfile`, abra no navegador:
   - `https://aurobarber.com.br` (deve abrir a landing page)
   - `https://marinho.aurobarber.com.br` (deve abrir a vitrine do Marinho)
   - `https://barber.aurosoft.com.br/marinho` e `/admin/marinho` (devem continuar intactos)
2. **Passo B (Ativação oficial do novo domínio):** atualize `/var/www/aurobarber/.env`:

```env
APP_URL=https://aurobarber.com.br
SAAS_DOMAIN=aurobarber.com.br
APP_LEGACY_HOSTS=barber.aurosoft.com.br
TENANT_SUBDOMAINS_ENABLED=true

SAAS_PANEL_DOMAIN=master.aurobarber.com.br
SAAS_GATE_PATH=2929
SAAS_GATE_TOKEN=SEU_TOKEN_FORTE_AQUI
SAAS_GATE_TTL_MINUTES=43200
```

Limpe e recrie os caches do Laravel (e reinicie o worker do FrankenPHP se estiver usando modo worker):

```bash
cd /var/www/aurobarber
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 5. Desbloqueio Persistente no `master.aurobarber.com.br`

1. Acesse **uma única vez** no seu navegador:
   `https://master.aurobarber.com.br/<SAAS_GATE_PATH>?k=<SAAS_GATE_TOKEN>`
2. O sistema grava o cookie seguro **`aurobarber_saas_gate`** (`HttpOnly`, `Secure`, `SameSite=Lax`, exclusivo de `master.aurobarber.com.br`, com HMAC-SHA256) válido por **30 dias** (`43200` min) com **renovação automática a cada acesso**, e redireciona direto para **`/`** (ou **`/login`**), sem prefixo `/saas`.
3. Nas próximas visitas nesse navegador, basta abrir **`https://master.aurobarber.com.br`** diretamente (sem `404` e sem `/saas`). Qualquer pessoa sem esse cookie continua recebendo `404`.
4. Para revogar todos os navegadores de uma vez, altere `SAAS_GATE_TOKEN` no `.env` e rode `php artisan config:cache`.
