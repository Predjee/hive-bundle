# yiggle/hive-catalog

A product catalogue for Sulu 3: types, variants, categories, stock, import, search and filters.

> **This repository is a copy**, made at every change. The code, the documentation, the issues and the pull requests are in [Predjee/hive-bundle](https://github.com/Predjee/hive-bundle).

## Install

```bash
composer require yiggle/hive-catalog
bin/console yiggle:hive:install
```

It switches the part on, which is `yiggle_hive.catalog.enabled: true` in `config/packages/yiggle_hive.yaml`. Then follow the [installation guide](https://github.com/Predjee/hive-bundle/blob/main/docs/user/installation.md).

1.0 is in development on `main`. Until its first release, Composer needs `:1.0.x-dev` behind the name.

## What comes along

Composer gets [`yiggle/hive-core`](https://github.com/Predjee/hive-core) with it, and nothing else of Hive. `yiggle/hive-bundle` installs every part at once.

## For who builds or runs the site

| Page | What you will know |
|------|--------------------|
| [Setting up the catalogue](https://github.com/Predjee/hive-bundle/blob/main/docs/user/catalog/setting-up.md) | How to make tabs, properties and product types, and what each choice means. |
| [Products and variants](https://github.com/Predjee/hive-bundle/blob/main/docs/user/catalog/products.md) | How to add a product, fill in each language, and make and change its variants. |
| [Categories](https://github.com/Predjee/hive-bundle/blob/main/docs/user/catalog/categories.md) | How to build the category tree, order its products and put a product in categories. |
| [Search and filters](https://github.com/Predjee/hive-bundle/blob/main/docs/user/catalog/search.md) | How to give the catalogue a search index, keep it up to date, and what visitors get. |
| [Import and export](https://github.com/Predjee/hive-bundle/blob/main/docs/user/catalog/import-export.md) | How to export products, change them in a spreadsheet and import them again. |
| [Examples: how to set up your catalogue](https://github.com/Predjee/hive-bundle/blob/main/docs/user/catalog/examples.md) | Which product types and properties to make for common shops, and what visitors get from them. |

## For developers

| Page | What you will know |
|------|--------------------|
| [Property types](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/property-types.md) | How to write, register and translate a property type and a measurement family. |
| [The finder: what fits what a visitor has](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/finder.md) | The Twig function, the lookup interface, the addresses, and what the browser remembers. |
| [Catalogue file formats](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/catalog-formats.md) | How to write and register a format. |
| [Products from another system](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/products-from-elsewhere.md) | How to bring them in, who may change what afterwards, and what happens when one disappears. |

## License

MIT, see [LICENSE](LICENSE).
