<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VetFlow</title>
</head>

<body style="margin:0;padding:32px;background:#f1f5f9;font-family:Arial,sans-serif;color:#172b32;">
    <div style="max-width:520px;margin:auto;background:white;border-radius:16px;padding:32px;">
        <h1 style="color:#087f5b;margin-top:0;">
            VetFlow 🐾
        </h1>

        @if ($finalidade === 'verificacao')
            <h2>Confirme seu e-mail</h2>
            <p>
                Recebemos uma solicitação para confirmar seu
                endereço de e-mail no VetFlow.
            </p>
        @else
            <h2>Recuperação de senha</h2>
            <p>
                Recebemos uma solicitação para redefinir
                a senha da sua conta VetFlow.
            </p>
        @endif

        <p>Seu código de confirmação é:</p>

        <div style="padding:20px;background:#ecfdf5;border-radius:12px;text-align:center;">
            <strong style="font-size:34px;letter-spacing:8px;color:#065f46;">
                {{ $codigo }}
            </strong>
        </div>

        <p>
            Esse código é válido por
            <strong>10 minutos</strong>.
        </p>

        <p>
            Se você não fez essa solicitação,
            ignore esta mensagem.
        </p>

        <p style="margin-top:28px;color:#64748b;font-size:12px;">
            Equipe VetFlow — Segurança da conta
        </p>
    </div>
</body>
</html>
