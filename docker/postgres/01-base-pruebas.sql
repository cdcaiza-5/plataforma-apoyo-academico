-- Se ejecuta solo la primera vez que arranca el nodo db (volumen vacío).
-- Base separada para phpunit: las pruebas nunca tocan los datos de la aplicación.
CREATE DATABASE plataforma_pruebas OWNER plataforma;
