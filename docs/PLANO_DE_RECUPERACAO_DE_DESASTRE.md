# Plano de Recuperação de Desastre (DR) — AuroBarber

## Estratégia de Backup

- **Backup de sistema e banco PostgreSQL:** gerenciado por `App\Console\Commands\SaasBackupCommand` e `App\Console\Commands\CreateSystemBackup`, com suporte opcional a envio para Google Drive (configurado via `GOOGLE_DRIVE_BACKUP_ENABLED` e credenciais em `.env`).
- **Configuração central:** armazenada em `public.saas_backup_settings` (`SaasBackupSetting`).

## Validação em Restore Sandbox

Para garantir que backups sejam realmente restauráveis sem risco aos dados de produção:

1. O comando `App\Console\Commands\SaasRestoreTestCommand` (orquestrado por `App\Services\SaasRestoreTestService`) cria um schema efêmero isolado a partir do dump de backup, remapeando o schema de destino sem tocar em `public` ou nos schemas `tenant_*` ativos.
2. Cada execução é registrada em `public.saas_restore_test_runs` (`SaasRestoreTestRun`), incluindo checagem automatizada e validação humana.
3. A limpeza periódica de schemas temporários expirados é executada por `App\Console\Commands\CleanupRestoreTestsCommand`, preservando permanentemente o registro de auditoria em `saas_restore_test_runs`.

## Regras de Operação em Incidente

1. **Nunca** execute `migrate:fresh` ou `DROP SCHEMA` em produção sem backup verificado e confirmação explícita do escopo.
2. Após qualquer restauração ou migração manual de registros entre schemas, sincronize as sequences PostgreSQL (`setval(pg_get_serial_sequence(...), COALESCE(max(id), 1))`) para evitar colisões de chave primária (`SQLSTATE[23505]`).
3. Após restaurar um ambiente, execute `php artisan saas:migrate-tenants` e `php artisan optimize:clear`.
