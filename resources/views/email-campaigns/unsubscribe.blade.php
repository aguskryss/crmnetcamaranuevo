<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $confirmed ? 'Desuscripcion confirmada' : 'Desuscribirme' }} - Netcamara</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <main class="container py-5">
        <div class="mx-auto card border-0 shadow-sm" style="max-width: 620px;">
            <div class="card-body p-4 p-md-5">
                <div class="d-inline-flex align-items-center justify-content-center rounded-4 mb-4" style="width:56px;height:56px;background:#ccfbf1;color:#0f766e;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M6.97 11.03a.75.75 0 0 0 1.07 0l3.992-3.993a.75.75 0 1 0-1.06-1.06L7.5 9.439 5.53 7.47a.75.75 0 0 0-1.06 1.06z"/>
                    </svg>
                </div>
                @if ($confirmed)
                    <h1 class="h3 mb-3">Listo, ya no vas a recibir mailings.</h1>
                    <p class="text-secondary mb-4">
                        Desuscribimos {{ $recipient->email }} de futuras campanas comerciales de Netcamara.
                    </p>
                @else
                    <h1 class="h3 mb-3">¿Queres dejar de recibir nuestros mailings?</h1>
                    <p class="text-secondary mb-4">
                        Vamos a desuscribir {{ $recipient->email }} de futuras campanas comerciales de Netcamara.
                    </p>
                    <form method="POST" action="{{ route('mailing.unsubscribe.confirm', $recipient->unsubscribe_token) }}" class="mb-4">
                        <button type="submit" class="btn btn-lg text-white" style="background:#0f766e;">Confirmar baja</button>
                    </form>
                @endif
                @if ($campaign)
                    <div class="alert alert-light border mb-0">
                        Campana: <strong>{{ $campaign->name }}</strong>
                    </div>
                @endif
            </div>
        </div>
    </main>
</body>
</html>
