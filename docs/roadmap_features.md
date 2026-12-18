# Roadmap de funcionalidades — `laravel-rich-text`

Documento de ideas y posibles evoluciones para **`laravel-rich-text`** (actualmente centrado en saneamiento con `symfony/html-sanitizer`, perfiles de configuración, regla `NotBlankRichText`, fachada `RichText` y directiva `@richText`).

---

## 1. Integración con Eloquent (Casts)

Permitir sanear automáticamente el HTML al guardar en base de datos y/o al leerlo, evitando tener que llamar a `RichText::sanitize()` en cada controlador o servicio.

**Ejemplo de uso:**
```php
use Vendor\RichText\Casts\SanitizedRichText;

class Post extends Model
{
    protected function casts(): array
    {
        return [
            'body' => SanitizedRichText::class,
            // O especificando un perfil concreto:
            'summary' => SanitizedRichText::class . ':comments',
        ];
    }
}
```

---

## 2. Presets / Perfiles integrados de fábrica

Ofrecer perfiles listos para usar sin obligar al usuario a configurar desde cero las listas blancas de cada editor popular.

**Posibles perfiles:**
* `quill` (actual): listas `data-list`, colores inline, etc.
* `tiptap` / `prosemirror`: marcas, nodos de código, tablas o menciones.
* `trix`: soporte para `<figure>`, `<figcaption>` y estructura de adjuntos.
* `comments`: perfil ultra restrictivo (`p`, `strong`, `em`, `a`, `br`, sin estilos inline).

**Ejemplo de uso:**
```php
$clean = RichText::profile('comments')->sanitize($input);
```

---

## 3. Utilidades de texto y lectura

Al trabajar con contenido enriquecido de usuarios, suele hacer falta derivar información en texto plano a partir del HTML saneado.

**Funciones útiles:**
* **`toPlainText(?string $html): string`** — Elimina etiquetas preservando saltos de línea legibles (`<p>`, `<br>`, `<li>`).
* **`excerpt(?string $html, int $limit = 160, string $end = '...'): string`** — Genera un resumen seguro en texto plano para listados o meta descriptions.
* **`readingTime(?string $html, int $wordsPerMinute = 200): int`** — Estima los minutos de lectura a partir del texto visible.
* **`wordCount(?string $html): int`** — Cuenta palabras reales ignorando etiquetas y entidades HTML vacías.

**Ejemplo de uso:**
```php
$plain   = RichText::toPlainText($post->body);
$excerpt = RichText::excerpt($post->body, 140);
$minutes = RichText::readingTime($post->body);
```

---

## 4. Nuevas reglas de validación

Ampliar el ecosistema de validación más allá de `NotBlankRichText`.

**Posibles reglas:**
* **`MaxPlainTextLength`** — Limita la longitud real visible (no los caracteres de etiquetas HTML).
* **`MinPlainTextLength`** — Exige un mínimo de texto real redactado.
* **`NoDisallowedTags`** — Alternativa opcional al saneamiento silencioso cuando se prefiere rechazar el envío si trae etiquetas no permitidas.

**Ejemplo de uso:**
```php
use Vendor\RichText\Rules\NotBlankRichText;
use Vendor\RichText\Rules\MinPlainTextLength;
use Vendor\RichText\Rules\MaxPlainTextLength;

$request->validate([
    'body' => [
        'required',
        new NotBlankRichText('quill'),
        new MinPlainTextLength(20),
        new MaxPlainTextLength(5000),
    ],
]);
```

---

## 5. Mejoras en la directiva Blade y componentes

Dar más flexibilidad al renderizar en plantillas sin perder seguridad.

**Ideas:**
* Aceptar un segundo argumento opcional en `@richText` para el perfil: `@richText($post->body, 'comments')`.
* Componente Blade opcional `<x-rich-text :content="$post->body" profile="quill" class="prose" />` que encapsule clases tipográficas.

**Ejemplo de uso:**
```blade
@richText($post->body)
@richText($comment->body, 'comments')

<x-rich-text :content="$post->body" profile="quill" class="prose max-w-none" />
```

---

## 6. Ampliación de `SafeStyleAttributeSanitizer`

Actualmente valida únicamente propiedades de color (`color`, `background-color`). A futuro podría admitir otros estilos seguros y configurables mediante validadores por propiedad.

**Propiedades seguras habituales en editores:**
* `text-align` (`left`, `center`, `right`, `justify`).
* `font-weight` (`normal`, `bold`, `400`–`700`).
* `text-decoration` (`underline`, `line-through`).

**Ejemplo de configuración:**
```php
'style_properties' => [
    'color',
    'background-color',
    'text-align',
],
```

---

## 7. Control avanzado de enlaces y medios

* **Restricción de hosts permitidos** en `<a>` o `<img>` (p. ej. solo dominios propios o embeds de YouTube/Vimeo si algún perfil admite `iframe`).
* **Detección de enlaces externos vs internos** para aplicar `target="_blank"` y `rel="noopener noreferrer"` únicamente a enlaces externos.

**Ejemplo de configuración:**
```php
'allow_relative_links' => true,
'force_target_blank'   => 'external', // true | false | 'external'
'allowed_link_hosts'   => null,       // null = todos, o ['midominio.com']
```

---

## 8. Helper de `Stringable` / Macros en `Str`

Integración fluida con el estilo idiomático de Laravel (`Illuminate\Support\Str`).

**Ejemplo de uso:**
```php
use Illuminate\Support\Str;

$clean = Str::of($html)->sanitizeRichText('quill')->toString();
```

---

## 9. Comando Artisan de verificación / mantenimiento

Útil en proyectos con datos heredados o al endurecer reglas de seguridad en una migración.

**Ejemplo de uso:**
```bash
php artisan rich-text:sanitize-model App\\Models\\Post body --profile=quill --dry-run
```