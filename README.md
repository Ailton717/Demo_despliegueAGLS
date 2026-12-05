# Demo_despliegueAGLS - Inventario con despliegue automatico

Aplicacion PHP de inventario (registrar productos y verlos listados) con un pipeline de
GitHub Actions que ejecuta las pruebas y, si pasan, publica el sitio en el hosting
InfinityFree por FTP.

## Contenido del repositorio

| Archivo / carpeta | Para que sirve |
|---|---|
| `index.php` | Pantalla principal: formulario de registro y tabla de productos. |
| `guardar.php` | Recibe el formulario, valida los datos y guarda el producto. |
| `src/inventario.php` | Logica del inventario (leer, validar, guardar, estado). |
| `src/registro.php` | Registro de eventos (logs) y trazas de cada solicitud. |
| `css/estilos.css` | Estilos del sitio. |
| `datos/productos.json` | Archivo de datos. Lo crea la aplicacion sola, no se sube al repositorio. |
| `inventario-logs/eventos.log` | Registro de eventos y trazas. Lo crea la aplicacion sola, no se sube al repositorio. |
| `tests/pruebas-inventario.php` | Pruebas automatizadas que ejecuta el pipeline. |
| `desplegar.ps1` | Script del ejercicio anterior: revisa la sintaxis y copia `Origen` a `Pruebas`. |
| `.github/workflows/despliegue.yml` | Pipeline: job `pruebas` + job `despliegue`. |

## Como funciona el pipeline

```
push / pull request  ->  pruebas  ->  despliegue (solo en push a main)
```

1. **`pruebas`** (windows-latest)
   - Revisa la sintaxis de todos los archivos `.php`.
   - Ejecuta `tests/pruebas-inventario.php` (21 pruebas).
   - Ejecuta `desplegar.ps1`.
   - Guarda la version preparada como artefacto.
2. **`despliegue`** (ubuntu-latest) - `needs: pruebas`
   - Solo corre en `push` a `main`, es decir, despues de hacer merge de un pull request.
   - Copia `index.php`, `guardar.php`, `css/` y `src/` a la carpeta `publicar/`.
   - Sube esa carpeta a `/htdocs/` del hosting con `SamKirkland/FTP-Deploy-Action@v4.4.0`.

Si las pruebas fallan, el job de despliegue no se ejecuta y el sitio no se actualiza.

## Configuracion necesaria (una sola vez)

Los datos del FTP **no van en el codigo**, van en los secrets del repositorio.

1. En el panel de InfinityFree entrar a **FTP Details** y copiar los datos.
2. En GitHub: **Settings -> Secrets and variables -> Actions -> New repository secret**.
3. Crear estos tres secrets:

| Name | Secret |
|---|---|
| `FTP_SERVER` | `ftpupload.net` |
| `FTP_USERNAME` | el usuario FTP (ejemplo: `if0_43535915`) |
| `FTP_PASSWORD` | la contrasena FTP |

## Registros (logs) y trazas

Cada vez que se envia el formulario, `guardar.php` deja constancia en el archivo de registros:

- **Logs**: que paso y cuando.
  - `INFO | Producto registrado correctamente` cuando el producto se guarda.
  - `WARNING | Registro rechazado: ...` cuando la validacion lo rechaza.
  - `ERROR | No fue posible guardar el producto: ...` si falla la escritura.
- **Trazas**: el recorrido de una misma solicitud. Cada solicitud recibe un identificador
  (`$idSolicitud`) y se anota cada etapa con los milisegundos transcurridos desde el inicio:
  `recepcion`, `validacion_correcta`, `inicio_insercion`, `fin_insercion` y `envio_redireccion`.

Ejemplo de un registro correcto y uno rechazado:

```
2026-12-05T06:56:59+01:00 | solicitud=37586a3700d1d2c6 | etapa=recepcion | transcurrido_ms=1.04
2026-12-05T06:56:59+01:00 | solicitud=37586a3700d1d2c6 | etapa=validacion_correcta | transcurrido_ms=3.23
2026-12-05T06:56:59+01:00 | solicitud=37586a3700d1d2c6 | etapa=inicio_insercion | transcurrido_ms=3.67
2026-12-05T06:56:59+01:00 | solicitud=37586a3700d1d2c6 | etapa=fin_insercion | transcurrido_ms=5.69
2026-12-05T06:56:59+01:00 | solicitud=37586a3700d1d2c6 | INFO | Producto registrado correctamente
2026-12-05T06:56:59+01:00 | solicitud=37586a3700d1d2c6 | etapa=envio_redireccion | transcurrido_ms=6.64
2026-12-05T06:56:59+01:00 | solicitud=5f86337c340499ea | etapa=recepcion | transcurrido_ms=0.45
2026-12-05T06:56:59+01:00 | solicitud=5f86337c340499ea | WARNING | Registro rechazado: La cantidad no puede ser negativa.
```

### Donde se guarda

| Entorno | Ruta |
|---|---|
| Equipo local con XAMPP | `C:/xampp/inventario-logs/eventos.log` |
| Hosting u otro equipo | `inventario-logs/eventos.log` dentro del proyecto |
| Pruebas | la que indique la variable de entorno `INVENTARIO_LOGS` |

La carpeta se crea sola la primera vez, junto con un `.htaccess` que impide leer el
registro desde el navegador.

## Probar en local

```powershell
php -S 127.0.0.1:8000 -t .
php tests/pruebas-inventario.php
```

Despues abrir <http://127.0.0.1:8000/index.php>.

## Flujo de trabajo para un cambio

```powershell
git checkout -b cambio/mi-cambio
git add .
git commit -m "Descripcion del cambio"
git push -u origin cambio/mi-cambio
```

Despues abrir el pull request en GitHub, esperar a que el job `pruebas` quede en verde,
hacer **Merge pull request** y comprobar el resultado en el hosting.
