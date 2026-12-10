# api-github — API de repositorios para mi portafolio

API REST desarrollada en **Laravel** que consume la **API de GitHub**, almacena los repositorios de un usuario y expone los datos en JSON. Ese JSON alimenta dinámicamente la sección de proyectos de mi portafolio personal, desplegado en GitHub Pages.

El proyecto demuestra el ciclo completo: **consumo de una API externa → persistencia → exposición como API propia → consumo desde un frontend estático**.

- **Portafolio que la consume:** [jordy-d-parra.github.io/portafolio](https://jordy-d-parra.github.io/portafolio/)
- **Repo del portafolio:** [github.com/jordy-D-parra/mi-portafolio](https://github.com/jordy-D-parra/mi-portafolio)

---

## ¿Cómo funciona?

```
GitHub API  ──►  Laravel (sync)  ──►  SQLite  ──►  JSON estático  ──►  GitHub Pages
                 github:repositorio              export:portfolio-json    (portafolio)
```

1. `php artisan github:repositorio` consulta la API de GitHub y sincroniza los repositorios del usuario (nombre, descripción, estrellas, forks, lenguaje principal y desglose de lenguajes) en SQLite.
2. `php artisan export:portfolio-json` lee la base de datos y genera `data/repos.json` con lenguajes anidados por repositorio.
3. `php artisan portfolio:sync` orquesta todo: sincroniza, exporta el JSON, hace `git add` + `commit` + `push` al repo del portafolio.
4. GitHub Pages sirve el portafolio estático, que hace `fetch('./data/repos.json')` y pinta las tarjetas de proyectos.

Este diseño permite tener datos dinámicos en un hosting **solo estático** (GitHub Pages) sin necesidad de mantener la API desplegada 24/7.

---

## Stack técnico

| Capa | Tecnologías |
| :--- | :--- |
| **Backend** | PHP 8.x · Laravel |
| **Base de datos** | SQLite (desarrollo y export) |
| **Consumo externo** | GitHub REST API v3 (con token personal) |
| **Salida** | JSON estático (`data/repos.json`) + endpoint REST (`/api/repositorios`) |
| **Testing** | PHPUnit (Feature tests) |
| **Consumo** | HTML + CSS + JavaScript vanilla (`fetch`) |

---

## Endpoints

### `GET /api/repositorios`

Devuelve la lista de repositorios sincronizados, con sus lenguajes anidados.

**Ejemplo de respuesta:**

```json
{
  "data": [
    {
      "nombre": "back-laravel",
      "descripcion": "Sistema de gestión de inventario, préstamos y soporte técnico (Laravel + PostgreSQL).",
      "estrellas": 1,
      "forks": 0,
      "lenguaje_principal": "PHP",
      "url": "https://github.com/jordy-D-parra/back-laravel",
      "actualizado": "2024-11-29T21:02:49+00:00",
      "lenguajes": [
        { "nombre": "PHP", "porcentaje": 36.42 },
        { "nombre": "Blade", "porcentaje": 30 },
        { "nombre": "JavaScript", "porcentaje": 20.59 },
        { "nombre": "CSS", "porcentaje": 13 }
      ]
    }
  ],
  "meta": {
    "total": 3,
    "generado": "2024-12-10T02:24:21+00:00",
    "fuente": "API Laravel + GitHub API"
  }
}
```

---

## Comandos Artisan

### `php artisan github:repositorio`

Sincroniza los repositorios del usuario configurado consultando la API de GitHub.

```bash
php artisan github:repositorio
```

```
Sincronizando repositorios de: jordy-D-parra...
Repositorios encontrados: 3
  ✓ api-github
  ✓ back-laravel
  ✓ mi-portafolio
¡Sincronización completada!
```

### `php artisan export:portfolio-json`

Genera el archivo `data/repos.json` que consume el portafolio.

```bash
php artisan export:portfolio-json
```

```
✓ JSON exportado (3 repos) → /home/user/Proyectos/portafolio/data/repos.json
```

### `php artisan portfolio:sync`

Orquesta todo el flujo: sincroniza desde GitHub, exporta el JSON, hace commit y push al repo del portafolio.

```bash
php artisan portfolio:sync
```

```
→ [1/4] Sincronizando repositorios desde GitHub...
→ [2/4] Exportando JSON...
✓ JSON exportado (3 repos) → .../portafolio/data/repos.json
✓ [3/4] Commit creado: chore: actualizar repos desde API (2024-12-10 02:24)
→ [4/4] Haciendo push a GitHub Pages...
✓ [4/4] Push completado. GitHub Pages se actualizará en ~1 min.
```

Opciones:

```bash
php artisan portfolio:sync --no-push           # genera y commitea, sin push
php artisan portfolio:sync --message="..."     # mensaje de commit personalizado
```

---

## Instalación local

### Requisitos previos
- PHP >= 8.2 con extensiones `pdo_sqlite`, `sqlite3`, `mbstring`, `xml`, `curl`
- Composer
- Un **token personal de GitHub** con scope `public_repo` (o `repo` si tus repos son privados)

### 1. Clonar e instalar dependencias

```bash
git clone https://github.com/jordy-D-parra/api-github.git
cd api-github
composer install
```

### 2. Configurar entorno

```bash
cp .env.example .env
php artisan key:generate
```

Configura en `.env`:

```env
GITHUB_USERNAME=jordy-D-parra
GITHUB_TOKEN=tu_token_personal_de_github
```

> El token es necesario para evitar el límite de 60 peticiones/hora de la API de GitHub sin autenticar. Con token el límite sube a 5000/hora.

### 3. Crear la base de datos y sincronizar

```bash
touch database/database.sqlite
php artisan migrate
php artisan github:repositorio
```

### 4. Levantar la API

```bash
php artisan serve
```

La API quedará disponible en `http://localhost:8000/api/repositorios`.

---

## Tests

El proyecto incluye tests de feature para los componentes críticos:

```bash
php artisan test
```

```
PASS  Tests\Feature\ReposApiTest
  ✓ el endpoint devuelve repositorios

PASS  Tests\Feature\SyncCommandTest
  ✓ el comando guarda repositorios

Tests:    2 passed
```

---

## Flujo de actualización

Cuando hagas cambios importantes en GitHub y quieras reflejarlos en el portafolio:

```bash
cd ~/Proyectos/api-github
php artisan portfolio:sync
```

Eso es todo. GitHub Pages tarda ~1 minuto en reflejar el cambio.

---

## Contexto y Autoría

Proyecto personal desarrollado para demostrar el ciclo completo de una API REST: consumo de una API externa (GitHub), persistencia en base de datos, exposición como API propia y consumo desde un frontend estático desplegado en GitHub Pages.

- **Autor:** Jordanys Parra
- **GitHub:** [github.com/jordy-D-parra](https://github.com/jordy-D-parra)
- **LinkedIn:** [linkedin.com/in/alejandro-parra-tigrera-1510bb44a](https://linkedin.com/in/alejandro-parra-tigrera-1510bb44a)
- **Portafolio:** [jordy-d-parra.github.io/portafolio](https://jordy-d-parra.github.io/portafolio/)

Desarrollado por Jordanys Parra · [GitHub](https://github.com/jordy-D-parra)