<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>{{ $titulo ?? 'Notificação' }}</title>
</head>
<body style="background:#f6f6f6;margin:0;padding:0;font-family:sans-serif;">
    <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%">
        <tr>
            <td align="center" style="padding:40px 0;">
                <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="600" style="background:#fff;border-radius:8px;box-shadow:0 2px 10px #ccc;">
                    <tr>
                        <td align="center" style="padding:32px 24px 16px 24px;">
                            {{-- Logo (troque pelo seu logo se quiser) --}}
                            <img src="{{ asset('images/logo.png') }}" width="200" alt="AxisOps Logo">
                            <h2 style="margin:0 0 12px 0;color:#5313b7;">{{ $titulo ?? 'Notificação Importante' }}</h2>
                            <p style="font-size:18px; color:#32313C;">{{ $mensagem ?? 'Este é um exemplo de template de email Laravel em HTML.' }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:24px;">
                            <a href="{{ $url ?? '#' }}" style="display:inline-block;padding:12px 32px;background:#5313b7;color:#fff;text-decoration:none;border-radius:6px;font-size:16px;">
                                {{ $textoBotao ?? 'Ver Detalhes' }}
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:0 0 16px 0;font-size:12px;color:#aaa;">
                            Se você não solicitou este email, pode ignorar.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
