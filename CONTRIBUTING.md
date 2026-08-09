# Development

Stillgrey Design Product Studio does not use generated, minified, bundled, or obfuscated JavaScript or CSS.

The files distributed in the plugin are the original human-readable sources loaded directly by WordPress:

- `assets/admin.js` — administration interface behaviour.
- `assets/admin.css` — administration interface styles.
- `views/app.php` — administration interface markup.

No build command is required to run or distribute the plugin. Contributors may optionally format the source with Prettier 3:

```sh
prettier --write assets/admin.js assets/admin.css
```

The formatter does not generate separate production files. The formatted source files themselves are shipped in the plugin.
