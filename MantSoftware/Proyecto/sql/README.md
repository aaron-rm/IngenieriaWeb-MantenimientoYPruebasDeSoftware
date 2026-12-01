# Base de datos

## Local (XAMPP / WAMP / MariaDB)

1. Crear la base y seleccionarla:

   ```bash
   mysql -u root -p < sql/crear-base-local.sql
   ```

2. Crear las tablas y los datos iniciales:

   ```bash
   mysql -u root -p mipedido_db < sql/schema.sql
   ```

3. Crear los procedimientos almacenados:

   ```bash
   mysql -u root -p mipedido_db < sql/procedimientos.sql
   ```

Si usas phpMyAdmin, selecciona `mipedido_db` antes de importar `schema.sql`
y `procedimientos.sql`.

## InfinityFree

1. En el panel de InfinityFree crea una base de datos MySQL.
2. Anota el **host**, el **nombre de la base**, el **usuario** y la
   **contraseña** que te entrega el panel.
3. Entra a phpMyAdmin, selecciona esa base e importa `schema.sql`.
4. Importa `procedimientos.sql` en la misma base.
5. Guarda las credenciales en `config/database.local.php` o en los secretos
   `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS` de GitHub Actions.

El archivo `schema.sql` no crea la base porque InfinityFree no permite
`CREATE DATABASE`; solo crea las tablas dentro de la base seleccionada.

## Actualizar los datos del equipo

Si la base se importó antes de la corrección de nombres y cédulas del equipo,
no hace falta volver a importar `schema.sql`. Basta con ejecutar:

```bash
mysql -u root -p mipedido_db < sql/actualizar-equipo.sql
```

En phpMyAdmin (local o InfinityFree), selecciona la base e importa
`actualizar-equipo.sql`. El script deja los nombres en formato
`Apellido, Nombre` y sirve también para la base de `IngWeb/Proyecto 2`.
