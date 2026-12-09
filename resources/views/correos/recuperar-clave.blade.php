{{-- Correo de recuperación de contraseña, con los mismos logos del inicio de sesión (incrustados en el correo). --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recuperar contraseña</title>
</head>
<body style="margin:0; padding:0; background:#eef1f6; font-family:Arial, Helvetica, sans-serif; color:#1f2937;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef1f6; padding:24px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px; background:#ffffff; border-radius:12px; overflow:hidden;">
                {{-- Logos (fondo oscuro como en el inicio de sesión) --}}
                <tr>
                    <td align="center" style="background:#1c2333; padding:26px 16px 18px;">
                        <table role="presentation" cellpadding="0" cellspacing="0">
                            <tr>
                                <td style="padding:0 18px; border-right:1px solid #4b5563;">
                                    <img src="{{ $message->embed(resource_path('images/correo/santa-ana-norte.png')) }}" alt="Alcaldía Municipal de Santa Ana Norte" height="110" style="display:block; height:110px; width:auto; border:0;">
                                </td>
                                <td style="padding:0 18px;">
                                </td>
                            </tr>
                        </table>
                        <p style="margin:14px 0 0; color:#cbd5e1; font-size:14px;">Sistema Municipal · Distrito de Texistepeque</p>
                    </td>
                </tr>

                {{-- Mensaje --}}
                <tr>
                    <td style="padding:30px 32px 10px;">
                        <h1 style="margin:0 0 14px; font-size:20px; color:#111827;">Hola, {{ $nombre }}</h1>
                        <p style="margin:0 0 22px; font-size:15px; line-height:1.55;">
                            Recibimos una solicitud para cambiar la contraseña de su usuario (<strong>{{ $usuario }}</strong>).
                        </p>
                        <table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin:0 auto 22px;">
                            <tr>
                                <td align="center" style="background:#4f5bff; border-radius:8px;">
                                    <a href="{{ $url }}" target="_blank" style="display:inline-block; padding:12px 26px; color:#ffffff; font-size:15px; font-weight:bold; text-decoration:none;">Crear nueva contraseña</a>
                                </td>
                            </tr>
                        </table>
                        <p style="margin:0 0 10px; font-size:15px; line-height:1.55;">Este enlace vence en {{ $minutos }} minutos.</p>
                        <p style="margin:0 0 10px; font-size:15px; line-height:1.55;">Si usted no lo solicitó, ignore este correo: su contraseña no cambiará.</p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:6px 32px 26px;">
                        <hr style="border:0; border-top:1px solid #e5e7eb; margin:0 0 14px;">
                        <p style="margin:0 0 8px; font-size:12px; color:#6b7280; line-height:1.5;">
                            Si el botón no funciona, copie y pegue este enlace en su navegador:<br>
                            <a href="{{ $url }}" style="color:#4f5bff; word-break:break-all;">{{ $url }}</a>
                        </p>
                    </td>
                </tr>
                <tr>
                    <td align="center" style="background:#f8fafc; padding:14px 16px; font-size:12px; color:#6b7280;">
                        Alcaldía Municipal de Santa Ana Norte — Distrito de Texistepeque
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
