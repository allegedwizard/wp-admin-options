# Vendored third-party libraries

These files are loaded from this package's own URL (never from a CDN), so
admin screens built on wp-admin-options make no request to a third-party
host. Each file is an unmodified copy taken from the package published on
the npm registry. They were fetched with `npm install <name>@<version>`,
which verifies the downloaded tarball against the integrity hash the
registry publishes for that version (listed below); nothing was rebuilt or
edited afterwards.

There is no build step. To update a library, install the new version from
npm into a scratch folder, copy the same files over these, update this
table, the versions in `Bootstrap\WPAdminOptions::vendor_assets()` and
`src/version.php`, and add a CHANGELOG entry.

| Library | Version | npm package | License | Handle | Files |
|---|---|---|---|---|---|
| Vue.js | 3.5.22 | `vue@3.5.22` | MIT | `vue` (script) | `vue/vue.global.prod.js` (from `dist/vue.global.prod.js`), `vue/LICENSE` |
| Select2 | 4.0.13 | `select2@4.0.13` | MIT | `select2` (script and style) | `select2/js/select2.min.js` (from `dist/js/`), `select2/css/select2.min.css` (from `dist/css/`), `select2/LICENSE.md` |
| Spectrum Colorpicker | 1.8.1 | `spectrum-colorpicker@1.8.1` | MIT | `color-picker-spectrum` (script and style) | `spectrum/spectrum.js`, `spectrum/spectrum.css`, `spectrum/LICENSE` |

## Notes

- Vue: `vue.global.prod.js` is the minified production global build that Vue
  itself publishes. (cdnjs served a re-minified copy of the same file as
  `vue.global.prod.min.js`.)
- Select2: byte-identical to the files cdnjs served for 4.0.13.
- Spectrum: the npm package ships only the unminified `spectrum.js` and
  `spectrum.css`; cdnjs minified them itself. The original files are shipped
  here as published. They load only on screens that render a color picker in
  `spectrum` mode. Spectrum bundles TinyColor (MIT, same author), noted in
  its source header.

## npm registry integrity (sha512) of the source tarballs

- `vue@3.5.22`: `sha512-toaZjQ3a/G/mYaLSbV+QsQhIdMo9x5rrqIpYRObsJ6T/J+RyCSFwN2LHNVH9v8uIcljDNa3QzPVdv3Y6b9hAJQ==`
- `select2@4.0.13`: `sha512-1JeB87s6oN/TDxQQYCvS5EFoQyvV6eYMZZ0AeA4tdFDYWN3BAGZ8npr17UBFddU0lgAt3H0yjX3X6/ekOj1yjw==`
- `spectrum-colorpicker@1.8.1`: `sha512-x1picQ5giVso71ESII7jZ3+ZFdit8WthNkzwJqLNdPDPzrltKUQGpTohWyPfSAID+bK1zGdO6bDbSh1S6GoLYA==`

## SHA-256 of the vendored files

```
dae9c178e86e09240e58721cdb46a81ac96ae1dc6a870d1b1bb9ffaee3c6d3fe  vue/vue.global.prod.js
00501810e93307a8882a74d864e7547fd1458deea539361dc1124ac133799a4b  select2/js/select2.min.js
15d6ad4dfdb43d0affad683e70029f97a8f8fc8637a28845009ee0542dccdf81  select2/css/select2.min.css
04983288438b013b7dc947e474ca2ed5320e7826d24b11015465163b3ce4cd2d  spectrum/spectrum.js
f9f0e42fe86bcc0636754f04d492bd5c38416329f9aebdf2ce4f5b6d2fe03b85  spectrum/spectrum.css
```

## License notices

All three libraries are MIT licensed. The full license text of each is in
its folder: `vue/LICENSE` (Copyright (c) 2018-present, Yuxi (Evan) You),
`select2/LICENSE.md` (Copyright (c) 2012-2017 Kevin Brown, Igor Vaynberg,
and Select2 contributors), `spectrum/LICENSE` (Copyright (c) Brian
Grinstead). Keep these files with any copy of the package you distribute.

Everything else the fields use (jQuery, the Iris color picker behind
`wp-color-picker`, CodeMirror, TinyMCE, the media library) is the copy
WordPress itself ships, loaded through WordPress's own script handles.
