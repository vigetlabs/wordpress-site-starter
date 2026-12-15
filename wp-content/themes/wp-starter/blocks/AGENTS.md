# Blocks

How to build and change custom ACF blocks in this theme. Read the repo root `AGENTS.md` first for project conventions, commands, accessibility and sourcing rules.

The live blocks in this folder are the source of truth. If they differ from this guide, follow the blocks and flag the difference to the developer.

---

## Block architecture

Every block lives at `blocks/<block-slug>/` and contains:

| File | Always? | Purpose |
|---|---|---|
| `block.json` | yes | Block metadata, supports, attributes, ACF config |
| `style.css` | yes | Front-end + editor styles (Tailwind, scaffold empty) |
| `template.json` | most blocks | Default inner block structure |
| `render.twig` | custom render, Twig on | Output template. Runs instead of `render.php` when it exists |
| `render.php` | custom render | Output template for Twig-off projects, kept in sync with `render.twig` |
| `block.php` | when needed | PHP helpers registered as Twig functions, block styles, filters |
| `editor.css` | when needed | Editor-only styles |
| `view.css` | when needed | Front-end-only styles |
| `script.js` | when needed | Alpine component registered from the theme's `src/_main.js` |
| `group_*.json` | rarely | ACF field group for fields scoped to this block |

Child blocks get their own subdirectory inside the parent's folder, with the same set of files.

### Two rendering modes

1. **InnerBlocks-only** (most blocks): `block.json` + `style.css` + `template.json`, and **no render file**. Viget Blocks Toolkit renders any block with `"supports": { "jsx": true }` and no render file through its own `views/jsx.php`. See [`cta/`](cta/), [`logo-grid/`](logo-grid/), [`page-header/`](page-header/) and [`text-image/`](text-image/). An empty passthrough `render.php` is the most common mistake here.
2. **Custom render**: the block needs ACF fields, a query, or markup the toolkit wrapper can't produce. See [`alert-banner/`](alert-banner/) and [`breadcrumbs/`](breadcrumbs/).

To change the toolkit wrapper without a render file, set `supports.tagName` (defaults to `section`) or `supports.innerContainer: false` (drops the `.acf-block-inner__container` div).

### How custom render works

When `render.twig` exists and Timber is active, the toolkit renders it directly and `render.php` never runs. The Twig context already has:

- `block` - the block array
- `fields` - `get_fields()` for the block
- `post_id` - the current post, or the looped post inside a `core/post-template`
- `is_preview`, `content`, `context`, plus the Timber context (`post`, `site`, etc.)

Twig-off projects delete every `*.twig` file, and then `render.php` runs with the same values as ACF globals (`$block`, `$post_id`, `$is_preview`, `$content`). That's why both files exist and stay in sync. When the logic is more than a line or two, put it in a `block.php` function and call it from both templates.

---

## Steps

1. Detect conventions: slug, text domain, namespace, function prefix, Twig on/off (root `AGENTS.md`).
2. Read at least one existing block that's close to the request.
3. Choose the rendering mode. Use InnerBlocks-only unless the block needs PHP data or custom markup.
4. Decide whether it needs ACF fields (see "ACF field groups").
5. Write the files into `blocks/<block-slug>/`. Skip `render.twig` when Twig is off. Skip both render files for InnerBlocks-only blocks.
6. Run the build, and lint any PHP you wrote (root `AGENTS.md`, "Commands").
7. Reply with a short summary of the files and any manual steps left for the developer.

If you can't write files, output each one in a code block preceded by its path from the repo root.

---

## `block.json`

```json
{
  "name": "<block-slug>",
  "title": "<Block Title>",
  "description": "Displays the <Block Title> Component.",
  "icon": "<dashicon-slug>",
  "category": "components",
  "textdomain": "<text-domain>",
  "keywords": ["keyword1", "keyword2"],
  "allowedBlocks": ["acf/<child-slug>"],
  "attributes": {
    "align": {
      "type": "string",
      "default": "full"
    }
  },
  "supports": {
    "jsx": true,
    "mode": false,
    "alignWide": true,
    "layout": {
      "default": {
        "type": "constrained"
      },
      "allowOrientation": false,
      "allowCustomContentAndWideSize": false
    }
  },
  "acf": {
    "mode": "preview"
  }
}
```

- `"name"` is the bare slug (`"my-block"`). The toolkit adds the `acf/` prefix at registration.
- `"category": "components"` groups theme blocks in the inserter. The category is registered in `inc/blocks.php`.
- `"supports.mode": false` and `"acf": { "mode": "preview" }` keep the block in preview, so editors work in the inner blocks instead of ACF's field form.
- `"supports.jsx": true` enables InnerBlocks. Use `false` for pure data blocks like breadcrumbs.
- Remove `allowedBlocks` if the block has no children. Child blocks add `"parent": ["acf/<parent-slug>"]`, so they only show up inside the parent.
- Common `supports.layout` types are `"constrained"`, `"grid"` and `"flex"`. Grid parents (card containers) use `"type": "grid"` with `"columnCount"` and `"minimumColumnWidth": null`.
- `"color": { "background": true }` adds background color switching. `"spacing": { "padding": ["top","bottom"] }` adds padding controls.
- `"autoId": true` renders a generated html `id` on the wrapper, for anchor targets or scoped styles. It defaults to `false` as of Viget Blocks Toolkit 1.1.8. Core's `anchor` support is separate and needs no declaration.
- `"styles": [...]` adds block style variations.
- `"lock": { "move": true, "remove": false }` under `supports` sets the default lock state.
- `"templateLock": "contentOnly"` (or `"all"`) under `attributes` locks the inner block structure. See [`cta/block.json`](cta/block.json).
- A top-level `"settings"` key sets theme.json settings scoped to this block. The build merges it into `settings.blocks["acf/<slug>"]`, and it wins over `src/theme-json/settings/blocks.js` on conflicts. Palette entries may be slugs (resolved against the theme palette, `dark-` prefix included) or full preset objects. A flat `"settings": { "palette": [...] }` is normalized to `color.palette`.

  ```json
  "settings": {
    "color": {
      "custom": false,
      "palette": [ "primary", "white" ]
    }
  }
  ```

## `style.css`

```css
.acf-block-<block-slug> {
	/* Styles go here */
}
```

Leave the body empty. A developer or designer will style it. Child blocks use their own `.acf-block-<child-slug>` selectors. Tailwind v4 is available through `@apply`.

## `template.json`

Default inner block structure, as `["block/name", {attrs}, [innerBlocks]]` tuples:

```json
{
  "template": [
    ["core/heading", { "level": 2, "placeholder": "Heading..." }],
    ["core/paragraph", { "placeholder": "Text..." }]
  ]
}
```

Headings default to `h2` (see [`cta/template.json`](cta/template.json)).

`template.json` only applies when a block is inserted, or while its inner area is empty. Editing it doesn't change blocks already saved in posts. Structure that may change after launch belongs in the render templates, which deploy with the theme.

## `render.twig` and `render.php`

Custom render blocks with inner blocks keep the toolkit's wrapper markup: `block_attrs()` on the outer element and `inner_blocks()` inside `.acf-block-inner__container`.

**With ACF fields:**

```twig
{#
  Block: <Block Title>
#}

{% set inner = {
	template: block.template ?? [],
} %}

<section {{ block_attrs( block ) }}>
	<div class="acf-block-inner__container">
		{% if fields.my_field %}
			<p>{{ fields.my_field }}</p>
		{% endif %}
		{{ inner_blocks( inner ) }}
	</div>
</section>
```

```php
<?php
/**
 * Block: <Block Title>
 *
 * @global array $block
 *
 * @package <Namespace>
 */

$my_field = get_field( 'my_field' ); // phpcs:ignore
$inner    = [ // phpcs:ignore
	'template' => $block['template'] ?? [],
];
?>
<section <?php block_attrs( $block ); ?>>
	<div class="acf-block-inner__container">
		<?php if ( $my_field ) : ?>
			<p><?php echo esc_html( $my_field ); ?></p>
		<?php endif; ?>
		<?php inner_blocks( $inner ); ?>
	</div>
</section>
```

**With PHP data** (queries, terms, anything beyond a field read): put the logic in a `block.php` function, register it for Twig, and call it from both templates. [`breadcrumbs/`](breadcrumbs/) and [`alert-banner/`](alert-banner/) work this way.

```twig
{% set items = <function-prefix><blockslugnodashes>_get_items() %}

{% if not items %}
	{% set items = [
		{ name: 'Item One', icon: 'https://placehold.co/240x240' },
		{ name: 'Item Two', icon: 'https://placehold.co/240x240' },
	] %}
{% endif %}
```

Blocks that pull dynamic data (taxonomies, CPT queries) get a placeholder fallback like the one above, so the block looks right in the editor before real content exists.

**Reading the current post:** ACF adds `postId` to every block's `uses_context`, so a block inside a `core/post-template` gets the looped post as `post_id` / `$post_id`. Card blocks can render post data this way without declaring any fields.

## `block.php`

Use it for Twig functions, `register_block_style()` calls, and block-specific filters.

```php
<?php
/**
 * Block: <Block Title>
 *
 * @package <Namespace>
 */

namespace <Namespace>\<PascalCaseBlockName>;

/**
 * Get the items for the block.
 *
 * @return array
 */
function get_items(): array {
	$terms = get_terms( [ 'taxonomy' => 'my-taxonomy', 'hide_empty' => false ] );

	return array_map(
		fn( $term ) => [
			'name' => $term->name,
			'icon' => get_field( 'icon', $term ),
		],
		is_array( $terms ) ? $terms : []
	);
}

// Make functions available in Twig.
add_filter(
	'timber/twig/functions',
	function ( array $functions ) {
		$functions['<function-prefix><blockslugnodashes>_get_items'] = [
			'callable' => '\\<Namespace>\\<PascalCaseBlockName>\\get_items',
		];

		return $functions;
	}
);
```

Twig function names are `<function-prefix><blockslugnodashes>_<function>`, e.g. `wpstarter_alertbanner_get_id`. See [`alert-banner/block.php`](alert-banner/block.php).

---

## ACF field groups

Check whether the block needs fields at all first. Most blocks here are inner blocks, or read data from the post they render in (see "Reading the current post").

Where the JSON goes depends on what the fields attach to:

- **Fields scoped to one block** go in that block's folder as `group_<8hex>.json`. The toolkit adds each block folder to ACF's JSON load/save paths, so they sync with no import.
- **Fields on a post type, page template or options page** go in the theme's `acf-json/` folder. Most project field groups end up here.

```json
{
    "key": "group_<8hex>",
    "title": "Block: <Block Title>",
    "fields": [
        {
            "key": "field_<8hex>",
            "label": "Field Label",
            "name": "field_name",
            "type": "text",
            "required": 0,
            "conditional_logic": 0,
            "wrapper": { "width": "", "class": "", "id": "" },
            "allow_in_bindings": 1
        }
    ],
    "location": [
        [
            {
                "param": "block",
                "operator": "==",
                "value": "acf\/<block-slug>"
            }
        ]
    ],
    "menu_order": 0,
    "position": "normal",
    "style": "default",
    "label_placement": "top",
    "instruction_placement": "label",
    "hide_on_screen": "",
    "active": true,
    "description": "",
    "show_in_rest": 0
}
```

Extra properties for common field types:

- `textarea` - `"rows": 4, "new_lines": "wpautop"`
- `image` - `"return_format": "array", "preview_size": "medium", "library": "all"`
- `post_object` - `"post_type": ["..."], "post_status": ["publish"], "return_format": "object", "multiple": 0, "allow_null": 1, "ui": 1`
- `relationship` - `"post_type": [...], "filters": ["search"], "return_format": "object", "elements": []`
- `true_false` - `"message": "", "default_value": 0, "ui": 1`
- `select` - `"choices": {"value": "Label"}, "default_value": "", "allow_null": 0, "multiple": 0, "ui": 1, "return_format": "value"`
- `repeater` - `"sub_fields": [...], "min": 0, "max": 0, "layout": "table", "button_label": "Add Row"`
- `link` - `"return_format": "array"`
- `wysiwyg` - `"tabs": "all", "toolbar": "full", "media_upload": 1`

For other types, check the [ACF field type reference](https://www.advancedcustomfields.com/resources/#field-types).

---

## Alpine in blocks

- Pass Alpine attributes (`x-data`, `x-show`, `x-bind`, etc.) through the `$attrs` array of `block_attrs()`. See [`alert-banner/render.php`](alert-banner/render.php).
- Add them only when `! is_admin()`. In the editor preview, `x-show` and friends would hide or change content editors need to see.
- `$persist()` stores state in localStorage, like the dismissed state in alert-banner.
- Prefer an `x-ref` over an html `id` for scripting. Blocks don't render an `id` unless they declare `"supports": { "autoId": true }` or pass one, as in `block_attrs( $block, '', [ 'id' => $id ] )`.

---

## Helpers

PHP:

- `block_attrs( $block, $class = '', $attrs = [] )` - outputs the block wrapper attributes.
- `inner_blocks( $args )` - outputs ACF inner blocks. Accepts `template`, `allowedBlocks` and `templateLock`.
- `get_block_id( $block )` - a unique ID for the block instance. It returns a value whether or not the block declares `supports.autoId`. The support only controls whether `block_attrs()` renders it.

Twig:

- `{{ block_attrs( block ) }}` and `{{ inner_blocks( inner ) }}`
- `{{ function( 'any_php_function', arg ) }}` calls any PHP function.

Project-specific helpers (singletons, icon registries, taxonomy accessors) aren't listed here. Find them in existing blocks and `inc/`.

---

## Naming

| Thing | Convention | Example (theme = `wp-starter`) |
|---|---|---|
| Block slug | `kebab-case` | `my-new-block` |
| Block name in `block.json` | slug only | `"name": "my-new-block"` |
| Block name in ACF/WP refs | `acf/<slug>` | `"acf/my-new-block"` |
| PHP namespace | `<Namespace>\PascalCase` | `WPStarter\MyNewBlock` |
| `@package` tag | `<Namespace>` | `WPStarter` |
| CSS selector | `.acf-block-<slug>` | `.acf-block-my-new-block` |
| Twig function names | `<function-prefix><slugnodashes>_<fn>` | `wpstarter_mynewblock_get_id` |
| ACF field group key | `group_<8hex>` | `group_a1b2c3d4` |
| ACF field key | `field_<8hex>` | `field_e5f6a7b8` |

---

## Manual steps to report

After writing a block, tell the developer about anything you couldn't do:

- Registering a taxonomy or post type the block depends on.
- Colors they need to choose for the block to pass WCAG AA.
- Anything the build or lint reported that you didn't fix.
