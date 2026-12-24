# ADR 058: Show products and categories as visitors see them while editing, and keep their SEO on the record

## Status

Accepted (2026-12-24). Amends [ADR 053](053-catalog-model-after-sulu-product-bundle.md): the roles *SEO title* and *SEO
description* of a product type are replaced by SEO on the record.

## Context

- An editor fills in a product as a form and sees the result only on the website, after saving, on a site that routes
  product pages. Sulu shows pages and articles beside their form, live, before saving; the catalogue does not.
- Search engines get a title and a description only through roles on the product type: a property is chosen as *SEO
  title* or *SEO description* in the catalogue setup. An editor looks for search engine texts on the product, not in
  the setup (ADR 056), and a site builder cannot set them without first adding properties for them.
- The product and category pages have no canonical link, no links to their other languages, no Open Graph or
  structured data, and no way to keep a page out of search engines or the sitemap. A variant's page
  (`?variant=<id>`) is a second URL for the same product.
- The URL part of a product follows its name in each language and cannot be changed; a category's can.
- 0.9.0 is released with the roles, so replacing them is a break from that release (ADR 030, ADR 038).

## Decision

1. **A live preview beside the product and category form.** Their edit views are Sulu preview form views
   (`PreviewFormViewBuilder`) with a `PreviewDefaultsProviderInterface` per resource key. The provider renders the
   website's own templates (`catalog/product.html.twig`, `catalog/category.html.twig`), in the host's page template
   when it has one and the bundle's standalone page otherwise, so the preview is what visitors get. The unsaved form
   is applied with the product writer inside a database transaction that is always rolled back and never flushed:
   no row, event, activity, index update or route is written by a preview. Sulu's preview toolbar opens it in a
   window and on other screen sizes; nothing of the catalogue's own is added for that.
2. **SEO is part of the record, per language.** Products get a row per language in `hive_catalog_product_seo`
   (`title`, `description`, `slug`, `no_index`, `hide_in_sitemap`); categories get the same columns on their
   translation rows. They are filled in in a section *Search engines* on the product and category page, with a search
   result preview and a character count. Empty falls back: the title to the name, the description to the record's
   first text property (the product's *Description* when it has one), the URL part to the name.
3. **The roles go.** `AttributeRole::SeoTitle` and `AttributeRole::SeoDescription`, the fields `role_seo_title` and
   `role_seo_description` of the product type and its section *On the product page* for them are removed; the role
   *Picture* stays. The 0.10 release migration copies, per product and language, the text of a property that had one
   of these roles into the new SEO row, then removes the role rows. `ProductView::seoTitle()` and `seoDescription()`
   keep their names and read the SEO row with its fallback, so templates do not change.
4. **The page head is written for the editor.** A partial `catalog/_seo.html.twig`, rendered in the pages' `meta`
   block, prints the title and description, `robots` `noindex` when chosen, a canonical link (a variant's page points
   to its product), `hreflang` links to the languages the product or category is shown in, Open Graph and Twitter
   card tags with the product's picture, and schema.org `Product` as JSON-LD (name, article number, picture,
   description, and availability from the stock of ADR 057; the price is added by the shop). A host overrides the
   partial like any template.
5. **The sitemap and the routes follow it.** The sitemap leaves out what is hidden from it or not indexed. A product's
   URL part comes from its SEO row and else from its name; changing it moves the route, and Sulu's route history
   keeps the old URL redirecting.

## Consequences

*Positive.* An editor sees the product as visitors will while typing, and finds the search engine texts on the
product. Every product and category page has the head search engines and social networks read, without the editor
knowing it exists. The setup loses two roles that only site builders understood.

*Negative.* A break from 0.9.0: hosts that set the roles in code or read `role_seo_*` follow an UPGRADE.md step, and
the 0.10 migration moves data. The preview depends on Sulu's preview bundle and renders the website in the admin, so
a host's page template must render without a live request context it does not get in a preview.

## Alternatives considered

- **A product card drawn by the admin.** Shows how the admin imagines the product, not the website; a host's
  template would never match it.
- **A *Preview* button that opens the saved page.** Needs a save first and a site that routes products; Sulu's
  preview does both better and is what editors know from pages.
- **Keep the roles beside the new fields.** Two places for one text; the editor would not know which one wins.
- **SEO as properties made by the migration.** Keeps everything a property, but puts technical fields among the
  product's details and in every product type.

## Affected contexts

`Catalog` (Domain: product SEO rows, category translations; Application: view, writer, preview application;
Infrastructure: Sulu preview, sitemap, routes, migration; UserInterface: templates).

## Enforcement

- A functional test renders a product preview from unsaved input and asserts that nothing was stored and no message
  was dispatched.
- A functional test asserts the head of a product, a variant and a category page (canonical, `hreflang`, `noindex`,
  JSON-LD).
- `MySqlMigrationTest` covers the copy from the roles into the SEO rows.
- Code review for the rest: no SEO text as a property or role.
