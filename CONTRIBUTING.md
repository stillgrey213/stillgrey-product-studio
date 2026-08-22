# Development

Stillgrey Design Product Studio does not use generated, minified, bundled, or obfuscated JavaScript or CSS.

The files distributed in the plugin are the original human-readable sources loaded directly by WordPress:

- `assets/admin.js` — administration interface behaviour.
- `assets/admin.css` — administration interface styles.
- `assets/frontend-editor.js` — storefront product-editor behaviour.
- `assets/frontend-editor.css` — storefront product-editor styles.
- `views/app.php` — administration interface markup.
- `views/frontend-editor.php` — storefront product-editor markup.

No build command is required to run or distribute the plugin. Contributors may optionally format the source with Prettier 3:

```sh
prettier --write assets/admin.js assets/admin.css assets/frontend-editor.js assets/frontend-editor.css
```

The formatter does not generate separate production files. The formatted source files themselves are shipped in the plugin.
