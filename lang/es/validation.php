<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Mensajes de validación en español
    |--------------------------------------------------------------------------
    */

    'accepted' => 'Debes aceptar :attribute.',
    'array' => ':Attribute debe ser una lista.',
    'between' => [
        'array' => ':Attribute debe tener entre :min y :max elementos.',
        'file' => ':Attribute debe pesar entre :min y :max kilobytes.',
        'numeric' => ':Attribute debe estar entre :min y :max.',
        'string' => ':Attribute debe tener entre :min y :max caracteres.',
    ],
    'boolean' => ':Attribute debe ser verdadero o falso.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'different' => ':Attribute y :other deben ser distintos.',
    'email' => ':Attribute debe ser un correo electrónico válido.',
    'enum' => 'El valor seleccionado en :attribute no es válido.',
    'exists' => 'El valor seleccionado en :attribute no existe.',
    'extensions' => ':Attribute debe tener una de estas extensiones: :values.',
    'file' => ':Attribute debe ser un archivo.',
    'image' => ':Attribute debe ser una imagen.',
    'in' => 'El valor seleccionado en :attribute no es válido.',
    'integer' => ':Attribute debe ser un número entero.',
    'max' => [
        'array' => ':Attribute no puede tener más de :max elementos.',
        'file' => ':Attribute no puede pesar más de 10 MB.',
        'numeric' => ':Attribute no puede ser mayor que :max.',
        'string' => ':Attribute no puede tener más de :max caracteres.',
    ],
    'mimes' => ':Attribute debe ser un archivo de tipo: :values (se verifica su contenido).',
    'mimetypes' => ':Attribute debe ser un archivo de tipo: :values.',
    'min' => [
        'array' => ':Attribute debe tener al menos :min elemento(s).',
        'file' => ':Attribute debe pesar al menos :min kilobytes.',
        'numeric' => ':Attribute debe ser al menos :min.',
        'string' => ':Attribute debe tener al menos :min caracteres.',
    ],
    'numeric' => ':Attribute debe ser un número.',
    'password' => [
        'letters' => ':Attribute debe contener al menos una letra.',
        'mixed' => ':Attribute debe contener mayúsculas y minúsculas.',
        'numbers' => ':Attribute debe contener al menos un número.',
        'symbols' => ':Attribute debe contener al menos un símbolo.',
        'uncompromised' => ':Attribute apareció en una filtración de datos. Elige otra.',
    ],
    'regex' => 'El formato de :attribute no es válido.',
    'required' => ':Attribute es obligatorio.',
    'same' => ':Attribute y :other deben coincidir.',
    'string' => ':Attribute debe ser texto.',
    'unique' => ':Attribute ya está registrado.',
    'uploaded' => ':Attribute no se pudo subir (¿supera 10 MB?).',

    'custom' => [],

    'attributes' => [
        'name' => 'el nombre de usuario',
        'email' => 'el correo electrónico',
        'password' => 'la contraseña',
        'actual' => 'la contraseña actual',
        'texto' => 'el texto',
        'calificacion' => 'la calificación',
        'tipo' => 'el tipo',
        'objetivo_id' => 'el profesor o materia',
        'anonima' => 'la opción anónima',
        'archivos' => 'los archivos',
        'archivos.*' => 'el archivo',
        'materia_id' => 'la materia',
        'titulo' => 'el título',
        'descripcion' => 'la descripción',
        'motivo' => 'el motivo',
        'detalle' => 'el detalle',
        'nombre' => 'el nombre',
        'departamento' => 'el departamento',
        'codigo' => 'el código',
        'materias.*' => 'la materia',
        'profesores.*' => 'el profesor',
    ],

];
