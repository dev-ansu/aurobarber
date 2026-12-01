<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Código de Verificação — AuroBarber</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background-color: #020617; color: #f8fafc; padding: 32px 16px; margin: 0;">
    <div style="max-width: 520px; margin: 0 auto; background-color: #0f172a; border: 1px solid #1e293b; border-radius: 16px; padding: 28px;">
        <p style="margin: 0 0 8px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #f59e0b;">
            AuroBarber • Verificação de Conta
        </p>
        <h1 style="margin: 0 0 16px; font-size: 20px; color: #ffffff;">
            Olá, {{ $ownerName }}!
        </h1>
        <p style="margin: 0 0 20px; font-size: 14px; line-height: 1.6; color: #cbd5e1;">
            Use o código abaixo para confirmar seu cadastro gratuito da <strong>{{ $barbershopName }}</strong> no AuroBarber:
        </p>
        <div style="text-align: center; background-color: #020617; border: 1px solid #f59e0b; border-radius: 12px; padding: 18px; margin: 0 0 20px;">
            <span style="font-size: 32px; font-weight: 800; letter-spacing: 0.25em; color: #fbbf24; font-family: monospace;">
                {{ $code }}
            </span>
        </div>
        <p style="margin: 0; font-size: 12px; line-height: 1.5; color: #94a3b8;">
            Este código expira em {{ $expiresInMinutes }} minutos. Se você não solicitou este cadastro, basta ignorar esta mensagem.
        </p>
    </div>
</body>
</html>
