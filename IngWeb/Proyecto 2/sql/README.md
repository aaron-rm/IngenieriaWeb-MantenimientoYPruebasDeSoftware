# Base de datos de Proyecto 2

Proyecto 2 usa la misma base que `MantSoftware/Proyecto` (estos archivos son copia de `MantSoftware/Proyecto/sql`).

| Archivo | Qué hace |
|---|---|
| `crear-base-local.sql` | Crea `mipedido_db` en MySQL local (XAMPP). No se usa en InfinityFree. |
| `procedimientos.sql` | Crea `sp_reporte_ventas` (solo local, después de `schema.sql`). |
| `schema.sql` | Crea las tablas y los datos de prueba. Contraseña de todos los usuarios: `Malu2026*`. |

## Local (XAMPP)

```bash
mysql -u root < sql/crear-base-local.sql
mysql -u root mipedido_db < sql/schema.sql
mysql -u root mipedido_db < sql/procedimientos.sql
```

## InfinityFree

En phpMyAdmin, selecciona la base `if0_43046351_mipedido` → Importar → `schema.sql`.

No se importa `procedimientos.sql`: InfinityFree no permite procedimientos almacenados (error #1370). La app lo detecta y usa la consulta SQL directa como respaldo.
