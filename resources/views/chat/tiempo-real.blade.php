@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/pusher-js@8.4.0/dist/web/pusher.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.19.0/dist/echo.iife.js"></script>
    <script>
        (() => {
            const historial = document.querySelector('[data-chat-historial]');
            const endpoint = @json(route('chat.show', $chat));
            let actualizando = false;

            async function actualizar() {
                if (actualizando || document.hidden || historial.contains(document.activeElement)) return;
                actualizando = true;

                try {
                    const respuesta = await fetch(endpoint, { cache: 'no-store' });
                    if (!respuesta.ok) return;

                    const pagina = new DOMParser().parseFromString(await respuesta.text(), 'text/html');
                    const nuevo = pagina.querySelector('[data-chat-historial]');
                    const ultimo = (elemento) => elemento.querySelector('[data-mensaje]:last-child')?.dataset.mensaje;
                    if (nuevo && ultimo(nuevo) !== ultimo(historial) && !historial.contains(document.activeElement)) {
                        historial.replaceChildren(...nuevo.childNodes);
                    }
                } catch {
                    // La siguiente consulta recupera el historial cuando vuelve la conexión.
                } finally {
                    actualizando = false;
                }
            }

            window.setInterval(actualizar, 15000);
            document.addEventListener('visibilitychange', actualizar);

            const clave = @json(config('broadcasting.connections.reverb.key'));
            if (!clave || !window.Echo || !window.Pusher) return;

            const seguro = window.location.protocol === 'https:';
            const echo = new window.Echo({
                broadcaster: 'reverb',
                key: clave,
                wsHost: window.location.hostname,
                wsPort: @json(config('services.reverb.puerto_publico')),
                wssPort: 443,
                forceTLS: seguro,
                enabledTransports: [seguro ? 'wss' : 'ws'],
                auth: {
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                },
            });

            echo.private(@json('chat.'.$chat->id)).listen('MensajePublicado', actualizar);
        })();
    </script>
@endpush
