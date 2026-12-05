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
| `css/estilos.css` | Estilos del sitio. |
| `datos/productos.json` | Archivo de datos. Lo crea la aplicacion sola, no se sube al repositorio. |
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
