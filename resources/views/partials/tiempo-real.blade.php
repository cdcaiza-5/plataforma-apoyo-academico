{{-- Suscripción al canal público de la ficha (nodo reverb). Requiere: $canal --}}
@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/pusher-js@8.4.0/dist/web/pusher.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.19.0/dist/echo.iife.js"></script>
    <script>
        const echo = new Echo({
            broadcaster: 'reverb',
            key: '{{ config('broadcasting.connections.reverb.key') }}',
            wsHost: window.location.hostname,
            wsPort: @json(config('services.reverb.puerto_publico')),
            forceTLS: false,
            enabledTransports: ['ws'],
        });

        echo.connector.pusher.connection.bind('state_change', (estados) => {
            document.querySelectorAll('[data-conexion]').forEach((el) => (el.dataset.conexion = estados.current));
        });

        const canal = echo.channel(@json($canal));

        ['CalificacionActualizada', 'ResenaPublicada', 'RecursoPublicado', 'ReaccionesActualizadas', 'ComentarioPublicado']
            .forEach((evento) => canal.listen(evento, (datos) => window.Plataforma?.tiempoReal[evento](datos)));
    </script>
@endpush
