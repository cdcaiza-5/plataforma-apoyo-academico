/*
 * Mejora progresiva: todas las acciones funcionan como formularios normales.
 * Si hay JavaScript, reacciones y favoritos se envían con fetch sin recargar,
 * y las fichas reciben cambios en vivo por WebSocket (ver partials/tiempo-real).
 */

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

async function enviar(formulario) {
    const respuesta = await fetch(formulario.action, {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: new FormData(formulario),
        credentials: 'same-origin',
    });

    if (respuesta.status === 401 || respuesta.status === 419) {
        window.location.href = '/login';
        return null;
    }

    const datos = await respuesta.json().catch(() => ({}));

    if (!respuesta.ok) {
        aviso(datos.message ?? 'No se pudo completar la acción.', 'error');
        return null;
    }

    return datos;
}

/* ---------------------------------------------------------------- Avisos */

export function aviso(texto, tipo = 'exito') {
    let contenedor = document.getElementById('avisos');

    const elemento = document.createElement('div');
    elemento.setAttribute('role', 'status');
    elemento.className =
        'pointer-events-auto flex animate-aparecer items-start gap-3 border-l-3 px-4 py-3 text-sm font-medium shadow-menu ' +
        (tipo === 'error'
            ? 'border-rose-500 bg-rose-50 text-rose-800'
            : 'border-marca-500 bg-marca-50 text-marca-900');
    elemento.textContent = texto;
    contenedor?.appendChild(elemento);

    setTimeout(() => elemento.remove(), 4500);
}

function cerrarAvisos() {
    document.querySelectorAll('[data-flash]').forEach((flash) => {
        flash.querySelector('[data-cerrar]')?.addEventListener('click', () => flash.remove());
        setTimeout(() => flash.classList.add('opacity-0'), 6000);
        setTimeout(() => flash.remove(), 6500);
    });
}

/* -------------------------------------------------------------- Reacciones */

export function actualizarReacciones(resenaId, conteos, mia) {
    const grupo = document.querySelector(`[data-reacciones="${resenaId}"]`);

    if (!grupo) {
        return;
    }

    grupo.querySelectorAll('[data-tipo]').forEach((boton) => {
        const tipo = boton.dataset.tipo;
        const contador = boton.querySelector('[data-conteo]');

        if (contador && conteos && tipo in conteos) {
            contador.textContent = conteos[tipo];
            contador.hidden = !conteos[tipo];
        }

        // "mia" solo llega en la respuesta propia; los eventos de otros no cambian mi selección.
        if (mia !== undefined) {
            boton.setAttribute('aria-pressed', String(mia === tipo));
        }
    });
}

function reacciones() {
    document.addEventListener('submit', async (evento) => {
        const formulario = evento.target.closest('form[data-reaccion]');

        if (!formulario) {
            return;
        }

        evento.preventDefault();
        const boton = formulario.querySelector('button');
        boton.disabled = true;

        try {
            const datos = await enviar(formulario);

            if (datos) {
                actualizarReacciones(formulario.dataset.reaccion, datos.conteos, datos.mia);
            }
        } finally {
            boton.disabled = false;
        }
    });
}

/* --------------------------------------------------------------- Favoritos */

function favoritos() {
    document.addEventListener('submit', async (evento) => {
        const formulario = evento.target.closest('form[data-favorito]');

        if (!formulario) {
            return;
        }

        evento.preventDefault();
        const boton = formulario.querySelector('button');
        boton.disabled = true;

        try {
            const datos = await enviar(formulario);

            if (datos) {
                boton.dataset.guardado = String(datos.guardado);
                boton.setAttribute('aria-pressed', String(datos.guardado));
                boton.querySelector('[data-texto]')?.replaceChildren(datos.guardado ? 'Guardado' : 'Guardar');
                aviso(datos.message);
            }
        } finally {
            boton.disabled = false;
        }
    });
}

/* --------------------------------------------------- Confirmar eliminaciones */

function confirmaciones() {
    document.addEventListener('submit', (evento) => {
        const mensaje = evento.target.dataset?.confirmar;

        if (mensaje && !window.confirm(mensaje)) {
            evento.preventDefault();
        }
    });
}

/* ---------------------------------------------------------------- Archivos */

const EXTENSIONES = ['pdf', 'jpg', 'jpeg', 'png'];
const MAXIMO = 10 * 1024 * 1024;

function tamano(bytes) {
    if (bytes >= 1048576) return (bytes / 1048576).toFixed(1) + ' MB';
    if (bytes >= 1024) return Math.round(bytes / 1024) + ' KB';
    return bytes + ' B';
}

function archivos() {
    document.querySelectorAll('[data-archivos]').forEach((zona) => {
        const entrada = zona.querySelector('input[type="file"]');
        const lista = zona.querySelector('[data-lista]');
        // El chat admite además WebP y GIF (data-extensiones).
        const permitidas = zona.dataset.extensiones?.split(',') ?? EXTENSIONES;

        const mostrar = () => {
            lista.replaceChildren();

            [...entrada.files].forEach((archivo) => {
                const extension = archivo.name.split('.').pop().toLowerCase();
                const problema = !permitidas.includes(extension)
                    ? 'formato no permitido'
                    : archivo.size > MAXIMO
                      ? 'supera 10 MB'
                      : null;

                const fila = document.createElement('li');
                fila.className =
                    'flex items-center justify-between gap-3 rounded border px-3 py-2 text-sm ' +
                    (problema ? 'border-rose-300 bg-rose-50 text-rose-700' : 'border-stone-200 bg-stone-50 text-stone-700');

                const nombre = document.createElement('span');
                nombre.className = 'truncate font-medium';
                nombre.textContent = archivo.name;

                const detalle = document.createElement('span');
                detalle.className = 'shrink-0 text-xs';
                detalle.textContent = problema ? `Rechazado: ${problema}` : tamano(archivo.size);

                fila.append(nombre, detalle);
                lista.appendChild(fila);
            });
        };

        entrada.addEventListener('change', mostrar);

        // Solo la zona de arrastre (data-zona) se resalta: el botón «Adjuntar» del chat no recibe archivos soltados.
        const caja = zona.querySelector('[data-zona]');
        if (!caja) return;
        ['dragenter', 'dragover'].forEach((tipo) =>
            caja.addEventListener(tipo, () => caja.classList.add('border-marca-500', 'bg-marca-50')),
        );
        ['dragleave', 'drop'].forEach((tipo) =>
            caja.addEventListener(tipo, () => caja.classList.remove('border-marca-500', 'bg-marca-50')),
        );
    });
}

/* -------------------------------------------------- Contador de caracteres */

function contadores() {
    document.querySelectorAll('textarea[data-contador]').forEach((area) => {
        const salida = document.getElementById(area.dataset.contador);
        if (!salida) return;
        const actualizar = () => {
            salida.textContent = `${area.value.length} / ${area.maxLength}`;
        };
        area.addEventListener('input', actualizar);
        actualizar();
    });
}

/* --------------------------------------------- Texto del selector de estrellas */

const NIVELES = { 1: 'Muy malo', 2: 'Malo', 3: 'Regular', 4: 'Bueno', 5: 'Excelente' };

function selectorEstrellas() {
    document.querySelectorAll('[data-selector-estrellas]').forEach((selector) => {
        const salida = document.getElementById(selector.dataset.selectorEstrellas);
        const actualizar = () => {
            const elegido = selector.querySelector('input:checked');
            salida.textContent = elegido ? `${elegido.value} de 5 · ${NIVELES[elegido.value]}` : 'Sin calificar';
        };
        selector.addEventListener('change', actualizar);
        actualizar();
    });
}

/* ---------------------------------------------- Menú móvil y menú de usuario */

function menus() {
    document.querySelector('[data-menu-boton]')?.addEventListener('click', () => {
        document.querySelector('[data-menu]')?.classList.toggle('hidden');
    });

    // Cierra los <details> desplegables al hacer clic fuera.
    document.addEventListener('click', (evento) => {
        document.querySelectorAll('details[data-desplegable][open]').forEach((detalle) => {
            if (!detalle.contains(evento.target)) {
                detalle.removeAttribute('open');
            }
        });
    });
}

/* ------------------------------------- Abrir el comentario enlazado en la URL */

function abrirAncla() {
    if (!location.hash) {
        return;
    }

    const destino = document.querySelector(location.hash);
    const contenedor = destino?.closest('details');

    if (contenedor) {
        contenedor.open = true;
        destino.scrollIntoView({ block: 'center' });
    }

    destino?.classList.add('ring-2', 'ring-marca-300', 'ring-offset-2');
    setTimeout(() => destino?.classList.remove('ring-2', 'ring-marca-300', 'ring-offset-2'), 2500);
}

/* ------------------------------------------------------ Tiempo real (Echo) */

function promedio({ promedio, total }) {
    const valor = document.querySelector('[data-promedio-valor]');
    const relleno = document.querySelector('[data-promedio-estrellas]');
    const conteo = document.querySelector('[data-promedio-total]');

    if (valor) valor.textContent = total > 0 && promedio !== null ? Number(promedio).toFixed(1) : '—';
    if (relleno) relleno.style.width = total > 0 && promedio !== null ? `${(promedio / 5) * 100}%` : '0%';
    if (conteo) conteo.textContent = total > 0 ? `${total} ${total === 1 ? 'reseña' : 'reseñas'}` : 'Sin calificaciones';
}

function avisoNovedad(texto) {
    const banda = document.querySelector('[data-novedades]');

    if (!banda) {
        return;
    }

    banda.querySelector('[data-novedades-texto]').textContent = texto;
    banda.classList.remove('hidden');
}

function agregarComentario({ resenaId, comentarioId, autor, texto, anonimo }) {
    const lista = document.querySelector(`[data-comentarios="${resenaId}"]`);

    if (!lista || lista.querySelector(`[data-comentario="${comentarioId}"]`)) {
        return;
    }

    lista.querySelector('[data-sin-comentarios]')?.remove();

    const item = document.createElement('li');
    item.dataset.comentario = comentarioId;
    item.className = 'animate-aparecer flex gap-3';

    const cabecera = document.createElement('p');
    cabecera.className = 'flex flex-wrap items-baseline gap-x-2 text-xs text-stone-500';
    const nombre = document.createElement('span');
    nombre.className = 'text-sm font-semibold text-stone-800';
    nombre.textContent = autor;
    cabecera.append(nombre, ' · ahora mismo');
    if (document.body.dataset.presencia && !anonimo) {
        const estado = document.createElement('span');
        estado.dataset.presenciaComentario = comentarioId;
        estado.className = 'font-medium text-marca-700';
        estado.textContent = '● En línea';
        estado.hidden = true;
        cabecera.append(estado);
    }

    const cuerpo = document.createElement('p');
    cuerpo.className = 'mt-1 text-sm whitespace-pre-line text-stone-700';
    // textContent: el texto llega del servidor pero nunca se interpreta como HTML.
    cuerpo.textContent = texto;

    const caja = document.createElement('div');
    caja.className = 'min-w-0 flex-1';
    caja.append(cabecera, cuerpo);
    item.append(caja);
    lista.appendChild(item);
    if (!anonimo) document.dispatchEvent(new Event('comentario:publicado'));

    const contador = document.querySelector(`[data-total-comentarios="${resenaId}"]`);
    if (contador) {
        const total = Number(contador.dataset.total) + 1;
        contador.dataset.total = total;
        contador.textContent = total === 1 ? '1 comentario' : `${total} comentarios`;
    }
}

function presencia() {
    const endpoint = document.body.dataset.presencia;
    if (!endpoint) return;
    let actualizando = false;

    async function actualizar() {
        if (document.hidden || actualizando) return;
        actualizando = true;
        const indicadores = [...document.querySelectorAll('[data-presencia-comentario]')];
        const ids = [...new Set(indicadores.map((indicador) => indicador.dataset.presenciaComentario))];
        const conectados = new Set();

        try {
            for (let inicio = 0; inicio < Math.max(ids.length, 1); inicio += 500) {
                const respuesta = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ comentarios: ids.slice(inicio, inicio + 500) }),
                });
                if (!respuesta.ok) return;
                const datos = await respuesta.json();
                datos.en_linea.forEach((id) => conectados.add(String(id)));
            }
            indicadores.forEach((indicador) => {
                indicador.hidden = !conectados.has(indicador.dataset.presenciaComentario);
            });

            const directorio = document.querySelector('[data-directorio-presencia]');
            if (directorio && !directorio.contains(document.activeElement)) {
                const respuesta = await fetch(window.location.href, { cache: 'no-store' });
                if (!respuesta.ok) return;
                const pagina = new DOMParser().parseFromString(await respuesta.text(), 'text/html');
                const nuevo = pagina.querySelector('[data-directorio-presencia]');
                if (nuevo && !directorio.contains(document.activeElement) && nuevo.innerHTML !== directorio.innerHTML) {
                    directorio.replaceChildren(...nuevo.childNodes);
                }
            }
        } catch {
            // Conserva el último estado recibido hasta que vuelva a responder el servidor.
        } finally {
            actualizando = false;
        }
    }

    actualizar();
    window.setInterval(actualizar, 30000);
    document.addEventListener('visibilitychange', actualizar);
    document.addEventListener('comentario:publicado', actualizar);
}

export const tiempoReal = {
    CalificacionActualizada: promedio,
    ResenaPublicada: ({ autor, calificacion }) =>
        avisoNovedad(`${autor} acaba de publicar una reseña de ${calificacion} ★.`),
    RecursoPublicado: ({ titulo }) => avisoNovedad(`Nuevo recurso: «${titulo}».`),
    ReaccionesActualizadas: ({ resenaId, conteos }) => actualizarReacciones(resenaId, conteos),
    ComentarioPublicado: agregarComentario,
};

window.Plataforma = { aviso, tiempoReal };

document.addEventListener('DOMContentLoaded', () => {
    cerrarAvisos();
    reacciones();
    favoritos();
    confirmaciones();
    archivos();
    contadores();
    selectorEstrellas();
    menus();
    abrirAncla();
    presencia();
});
