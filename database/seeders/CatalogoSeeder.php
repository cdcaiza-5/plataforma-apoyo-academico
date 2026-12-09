<?php

namespace Database\Seeders;

use App\Models\Materia;
use App\Models\Profesor;
use Illuminate\Database\Seeder;

class CatalogoSeeder extends Seeder
{
    /**
     * Docentes ficticios; las materias imitan una malla de Ingeniería de Software.
     */
    public function run(): void
    {
        $materias = [
            'SOFT-3104' => ['Aplicaciones Distribuidas', 'Sistemas distribuidos, WebSockets, servicios, transacciones y despliegue en varios nodos.'],
            'SOFT-2203' => ['Base de Datos', 'Modelo relacional, SQL, normalización, transacciones ACID e índices.'],
            'SOFT-2102' => ['Programación Orientada a Objetos', 'Clases, herencia, polimorfismo, interfaces y principios SOLID.'],
            'SOFT-2101' => ['Estructuras de Datos', 'Listas, pilas, colas, árboles, grafos y análisis de complejidad.'],
            'SOFT-3201' => ['Ingeniería de Requisitos', 'Elicitación, especificación IEEE 830, casos de uso y validación.'],
            'SOFT-3105' => ['Redes de Computadoras', 'Modelo TCP/IP, enrutamiento, servicios de red y seguridad básica.'],
            'MATE-1101' => ['Cálculo Diferencial e Integral', 'Límites, derivadas, integrales y sus aplicaciones.'],
            'MATE-1203' => ['Álgebra Lineal', 'Matrices, sistemas de ecuaciones, espacios vectoriales y transformaciones.'],
            'MATE-2104' => ['Probabilidad y Estadística', 'Estadística descriptiva, distribuciones y pruebas de hipótesis.'],
            'FISI-1101' => ['Física I', 'Cinemática, dinámica y energía. Materia retirada de la malla vigente.', false],
        ];

        $porCodigo = [];
        foreach ($materias as $codigo => [$nombre, $descripcion]) {
            $porCodigo[$codigo] = Materia::create([
                'codigo' => $codigo,
                'nombre' => $nombre,
                'descripcion' => $descripcion,
                'activo' => $materias[$codigo][2] ?? true,
            ]);
        }

        $profesores = [
            ['Ing. Andrea Villacís', 'Ciencias de la Computación', 'Docente de bases de datos y desarrollo backend. Tutorías los martes en la tarde.', ['SOFT-2203', 'SOFT-3104']],
            ['Dr. Mauricio Salazar', 'Ciencias Exactas', 'Doctor en Matemática Aplicada. Coordina el área de cálculo.', ['MATE-1101', 'MATE-1203']],
            ['Ing. Paola Benítez', 'Ciencias de la Computación', 'Especialista en arquitectura de software y sistemas distribuidos.', ['SOFT-3104', 'SOFT-2102']],
            ['Mgtr. Diego Paredes', 'Ciencias de la Computación', 'Ingeniero de requisitos con experiencia en la industria.', ['SOFT-3201']],
            ['Dra. Lucía Ortega', 'Ciencias Exactas', 'Investigadora en estadística aplicada y ciencia de datos.', ['MATE-2104']],
            ['Ing. Fernando Cárdenas', 'Eléctrica y Electrónica', 'Instructor certificado en redes y telecomunicaciones.', ['SOFT-3105']],
            ['Ing. Gabriela Montalvo', 'Ciencias de la Computación', 'Docente de programación; organiza el club de programación competitiva.', ['SOFT-2101', 'SOFT-2102']],
            ['Dr. Ramiro Espinosa', 'Ciencias Exactas', 'Profesor de álgebra con más de 20 años de docencia.', ['MATE-1203', 'MATE-1101']],
            ['Mgtr. Sofía Andrade', 'Ciencias de la Computación', 'Desarrolladora web y docente de proyectos integradores.', ['SOFT-2102', 'SOFT-3104']],
            ['Ing. Héctor Mora', 'Ciencias Exactas', 'Ya no forma parte de la planta docente.', ['FISI-1101'], false],
        ];

        foreach ($profesores as $datos) {
            [$nombre, $departamento, $descripcion, $codigos] = $datos;
            $profesor = Profesor::create([
                'nombre' => $nombre,
                'departamento' => $departamento,
                'descripcion' => $descripcion,
                'activo' => $datos[4] ?? true,
            ]);
            $profesor->materias()->attach(array_map(fn ($c) => $porCodigo[$c]->id, $codigos));
        }
    }
}
