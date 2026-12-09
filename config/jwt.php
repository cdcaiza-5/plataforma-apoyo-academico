<?php

return [

    /*
    |--------------------------------------------------------------------------
    | JSON Web Tokens
    |--------------------------------------------------------------------------
    |
    | Clave secreta compartida con la que se firman (HS256) y verifican los
    | tokens. Cualquier nodo que tenga esta clave puede validar un token sin
    | consultar a otro servidor: la autenticación no depende de una sesión
    | guardada en memoria o en disco.
    |
    */

    'secreto' => env('JWT_SECRET'),

    'algoritmo' => 'HS256',

    // Minutos de validez del token.
    'ttl' => (int) env('JWT_TTL', 120),

    // Emisor (claim "iss"): solo se aceptan tokens emitidos por esta aplicación.
    'emisor' => env('APP_URL', 'http://localhost'),

    // Segundos de tolerancia por diferencias de reloj entre nodos (sin reloj global).
    'tolerancia' => 30,

    // Nombre de la cookie HttpOnly que guarda el token en el navegador.
    'cookie' => 'jwt',

];
