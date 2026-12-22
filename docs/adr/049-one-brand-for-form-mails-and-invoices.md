# ADR 049: Read one Brand in the form, the mails and the invoices

## Status

Accepted (2026-12-18). Amends [ADR 046](046-invoices-get-their-own-context.md): a layout version takes its
colour, fonts and logo from the brand, and the seller's details sit in the footer.
Amended by [ADR 051](051-invoices-take-the-house-style-when-issued.md): a layout version takes the brand when an
invoice is issued, not only when the layout is saved.

## Context

A shop's house style is set in three places today, each with its own names and its own reach:

- **The form** is styled by the host's CSS: the custom properties `--hive-*` in `assets/styles/hive.css` (colours,
  radii, spacing), cascade layers, `yiggle_hive.theme.classes` and Twig blocks. Nothing in the bundle's
  configuration or the admin sets them.
- **Mails** take `yiggle_hive.mail.brand_color`, `mail.logo_url`, `mail.footer_text` and thirteen
  `mail.theme.<token>` values (`MailBrandingResolver::THEME`), and per form a colour, a logo from the media library, a
  footer text and a template (`MailBranding`, the `mail_branding` column). `form_mail.html.twig` has no Twig blocks:
  a host who wants a different header copies the whole template.
- **Invoices** take an accent colour, a font (`InvoiceFont`: `sans`, `serif`, both DejaVu from dompdf) and a logo from
  the layout editor (`InvoiceStyle`, `InvoiceLayoutVersion`). An issued invoice is rendered again from the layout
  version it was issued with, so what a version holds must not change.

The same colour is typed three times under three names (`--hive-primary`, `brand_color`, `accentColor`), a mail and
an invoice cannot be extended the way the form can, and a host with its own design system has no single place to
plug it in. The invoice layout is new in 0.8 and not released, and the `@api` surface of 0.8 should stay stable
from 1.0, so the names and extension points are decided now.

Two layout problems on the invoice belong to the same question. The header is a fixed 25 mm on every page; the seller
block with address, VAT number, chamber of commerce number and bank account is taller than that and runs into the
address window. And nothing tells an editor that blocks do not fit a zone.

## Decision

### 1. One `Brand`, read by three channels

`Yiggle\Hive\Shared\Domain\Brand\Brand` (`@api`, `final readonly`) is the house style. It is built only through
`BrandResolver` and holds value objects that validate themselves, because every value ends up in a style attribute,
a stylesheet or a PDF:

| Part | Holds | Rule |
|------|-------|------|
| `BrandColors` | `primary`, `onPrimary`, `primaryText`, `text`, `muted`, `border`, `surface`, `background`, `danger` | `#rrggbb` only |
| `BrandTypography` | `body` and `heading`, each a `BrandFont` | see 3 |
| `BrandRadii` | `small`, `medium`, `large` | whole pixels, 0–40 |
| `BrandLogo` | a media id or a public path, and an alt text | an image Sulu or the host serves |

The bundle's defaults are today's form values (`#a3c644` primary, `#0f172a` text, …) in `BrandDefaults`. Each channel
maps the same names, and the mapping is part of the `@api`:

| Brand | Form (`--hive-*`) | Mail (`theme.*` in Twig) | Invoice (`invoice.css.twig`) |
|-------|-------------------|--------------------------|------------------------------|
| `colors.primary` | `--hive-primary` | `primary` | – |
| `colors.onPrimary` | `--hive-on-primary` | `on_primary` | – |
| `colors.primaryText` | `--hive-primary-text` | `primary_text` | the accent: rules, headings, totals |
| `colors.text`, `muted`, `border` | `--hive-text`, `--hive-muted`, `--hive-border` | `text`, `muted`, `border` | body text, muted text, rules |
| `colors.surface`, `background` | `--hive-card`, `--hive-bg` | `surface`, `background` | – (paper is white) |
| `colors.danger` | `--hive-danger` | `danger` | – |
| `typography.body`, `heading` | `--hive-font-body`, `--hive-font-heading` | `font_body`, `font_heading` | body and `h1` font |
| `radii.small`, `medium`, `large` | `--hive-radius-sm`, `-md`, `-lg` | `radius_sm`, `radius_md`, `radius_lg` | – |
| `logo` | – (the page has its own) | the header image | the `logo` block |

Tokens that follow from others are not part of `Brand`: the brand stylesheet derives `--hive-primary-dark`,
`--hive-primary-soft`, `--hive-danger-bg`, `--hive-danger-border` and `--hive-radius-xl` only when their source
differs, so the defaults in `hive.css` stay exactly as they are; mails derive their lighter text and stronger border
the same way in `BrandMailTheme`. The form has no small corners: fields and buttons share the medium radius.

**The form** links a stylesheet of its brand from the site's own origin, `/_hive/brand/<form>.css`, with the
custom properties scoped to its root element (`data-hive-brand`) and the `@font-face` rules of its fonts. It holds only
the tokens that differ from the stylesheet's defaults, so a form without a configured brand links nothing and renders
exactly as today. A file and not a `style` attribute, because the form promises to run under `style-src 'self'`, which
blocks style attributes and inline `<style>`; the link carries the brand's version, so the file is cached until the
brand changes. A token set through the brand wins over a host's CSS for the same token; a host that styles with CSS
leaves the brand unset.

**Mails** get the resolved values as the Twig variable `theme`, as today, under the names above.

**Invoices** take the brand when a layout version is published (see 5).

### 2. Where the brand comes from

`BrandResolver` (`@internal`) starts from `BrandDefaults` and lays partial `BrandOverrides` (`@api`, every value
nullable) over it, later ones winning:

```mermaid
flowchart LR
    D[BrandDefaults] --> C[yiggle_hive.brand<br/>host configuration]
    C --> P[BrandProviderInterface<br/>by priority]
    P --> S[House style screen<br/>shop-wide, editor]
    S --> F[Form settings<br/>per form, editor]
    F --> B[Brand]
```

- **`yiggle_hive.brand`** in the bundle configuration: `colors.*`, `fonts.*`, `radii.*`, `logo`. Validated when the
  container is built, so a wrong value fails the deploy, not the mail.
- **`BrandProviderInterface`** (`@api`, `#[AutoconfigureTag]`, order by `#[AsTaggedItem(priority: …)]`):
  `overrides(BrandContext $context): BrandOverrides`. `BrandContext` names the webspace, the form if there is one, and
  the channel (`BrandChannel::Form`, `Mail`, `Invoice`). A host derives the brand from its design system or per
  webspace here.
- **The *House style* screen** in the admin settings: what an editor sets for the whole site. It is part of `Shared`,
  stored in one row of `hive_brand`, and exists without commerce. A host that wants to keep the brand in code takes
  away the security context `yiggle.hive.brand`; the screen is then read-only.
- **Per form**, on the form's settings: only `colors.primary` and `logo`. The colour and logo a form's mail can set
  today move here and reach the form as well. Fonts, the other colours and radii are never set per form, so a site
  keeps one typography.

Editor values come after providers on purpose: what an editor sets is what they see. Invoices never read the per-form
layer: an invoice belongs to the shop, not to a form.

### 3. Fonts

A `BrandFont` (`@api`) is a family name, a CSS fallback (`sans-serif`, `serif`, `monospace`) and optional files for
the regular and bold weight. Files are paths under the host's `public/` directory, configured in
`yiggle_hive.brand.fonts.<name>`; the form loads them with `@font-face` from their public URL, the invoice registers
the same files with dompdf, mails name the family with its fallback (mail clients load no fonts). No font is loaded
from a third-party host.

Two fonts are built in and need no files, because dompdf ships them: `modern` (DejaVu Sans, fallback `sans-serif`)
and `classic` (DejaVu Serif, fallback `serif`). They replace `InvoiceFont`. The default brand uses `modern` on the
invoice and the system font stack (`system`, no files) in the form and mails, as today.

### 4. Templates per channel, overridable like the form

- **Mails:** `form_mail.html.twig` gets named blocks, `@api` from 0.8: `hive_mail_head`, `hive_mail_header`
  (logo), `hive_mail_intro`, `hive_mail_answers`, `hive_mail_receipt`, `hive_mail_actions`, `hive_mail_footer`. The
  template registry (`yiggle_hive.mail.templates`) stays the way to offer whole alternative templates per form; an
  alternative template extends the bundle's and overrides blocks.
- **Invoices:** the zones and blocks of ADR 046 stay the extension point for content. `page.html.twig` gets the
  `@api` blocks `hive_invoice_head` and `hive_invoice_styles`; the stylesheet stays in its own file
  (`invoice.css.twig`) and reads only `brand` values.
- **The form:** unchanged; its tokens gain `--hive-font-body`, `--hive-font-heading` and `--hive-radius-sm`.

### 5. Invoices keep their look once issued

Publishing an invoice layout version stores the brand values the invoice uses in the version: the accent colour, the
body and heading font, and the logo's bytes (the logo column exists). An issued invoice therefore renders the same
after the house style changes; a new look reaches new invoices once the editor publishes the layout again, and the
layout editor says so when the brand differs from its last version. `InvoiceStyle` keeps only `footerText`;
`AccentColor`, `InvoiceFont` and the layout's own logo upload go. The layout editor shows the colour, font and logo
read-only from the house style, with a link to it.

The invoice's accent colours headings and totals as text on white paper, so it is the brand's `primaryText`, the
colour made for text in the primary colour, and it must reach 4.5:1 against white; a version cannot be published
while it does not. The primary colour itself is often too light for that.

### 6. The seller's details go to the footer

The header holds the logo and the seller's name. The full seller details move to the footer zone, in three columns
(address and contact; VAT and chamber of commerce number; bank account), as on most Dutch and Belgian invoices; the
footer grows from 20 mm to 30 mm and the body starts accordingly. The default layout places the `seller` block in the
`Footer` zone and the header shows only the name and logo.

Every block declares an estimated height in millimetres for its settings
(`InvoiceBlockInterface::estimatedHeight()`), and the layout validator warns, without refusing, when the blocks of a
fixed zone (`HeaderLeft`, `HeaderRight`, `AddressWindow`, `Details`, `Footer`) add up to more than its height. The
warning names the zone and appears in the layout editor next to it.

### 7. Stability

`@api` from 0.8, so a minor release only adds: `Brand` and its parts, `BrandOverrides`, `BrandFont`, `BrandContext`,
`BrandChannel`, `BrandProviderInterface`; the token names in the table of 1; the configuration keys under
`yiggle_hive.brand`; the mail and invoice Twig blocks of 4. The `hive-*` classes and the form's other tokens keep
their status.

### 8. What changes for hosts (0.7 → 0.8)

- `yiggle_hive.mail.brand_color`, `mail.logo_url` and `mail.theme.*` are removed without an alias; UPGRADE.md maps
  each to its `yiggle_hive.brand` key. `mail.footer_text` and `mail.templates` stay: they are mail content.
- The theme variables in mail templates are renamed (`on_brand` → `on_primary`, `body` → `text`, `subtle` and
  `border_strong` become derived, `font_family` → `font_body`); UPGRADE.md lists them for overridden templates.
- The 0.8 migration creates `hive_brand` and `hive_form_brand`, one row per form that sets a brand of its own, and
  moves `brandColor` and `logoMediaId` out of every form's `mail_branding` into it; `footerText` and `template` stay
  there. The form's brand is a table of its own, not columns of `hive_forms`, so `FormInterface` gains no method.
- Invoice layouts are new in 0.8, so their `style` changes without a migration step.

### 9. The installer, later

The installer (not in this ADR) writes the shop-wide brand into `hive_brand`, so an editor can change it afterwards
without a deploy. `yiggle_hive.brand` in configuration stays the developer's place.

## Consequences

**Positive**

- One place, one set of names: a colour is set once and reaches the form, its mails and its invoices.
- A host with a design system plugs it in with one provider instead of three templates.
- Mails become extendable per block instead of per copied template.
- An invoice looks the same years later, as it was sent.
- The seller block fits, and an editor learns when a zone overflows before a customer sees it.

**Negative**

- Hosts on 0.7 that set `mail.brand_color`, `mail.logo_url` or `mail.theme.*`, or override `form_mail.html.twig`,
  have UPGRADE steps.
- A form now shows a colour an editor set for its mails; a host that kept the form's look in CSS only sees a change
  when an editor set a mail colour, and the migration note says so.
- A changed house style reaches invoices only after the layout is published again: one more step for the editor,
  explained in the editor itself.
- The height estimate per block is a rule of thumb; dompdf can still overflow on unusual text, which the preview
  shows.

## Alternatives considered

- **Keep three systems and only align the names:** leaves three admin places for one colour and no extension point
  for mails and invoices; the problem the ticket names stays.
- **Brand only in configuration, no admin screen:** editors of a shop are not developers; changing a colour would
  need a deploy.
- **Providers after the editor:** a host's provider would silently overrule what an editor just saved. A host that
  wants the brand in code takes away the screen's permission instead.
- **Invoices read the live brand:** an issued invoice would change look after the fact, against ADR 046's immutable
  versions.
- **Brand as CSS only, the form's stylesheet as the source:** mails and dompdf cannot read a host's CSS custom
  properties; the values must exist on the server.
- **Fonts from a font service:** sends visitor data to a third party and dompdf reads no remote files.
- **Seller details only on the first page:** leaves the repeated header too small for the logo and name on later
  pages anyway, and Dutch practice puts them in the footer.

## Affected contexts

`Shared` (Domain: `Brand` and its parts, `BrandOverrides`; Application: `BrandProviderInterface`, `BrandResolver`;
Infrastructure: `hive_brand`, the *House style* settings section), `Form` (the per-form brand, the form's root
custom properties), `Notification` (mail theme from the brand, the mail Twig blocks, `MailBranding` without colour
and logo), `Invoicing` (the brand in layout versions, `InvoiceStyle` without accent colour and font, the footer
seller block, block height estimates).

## Enforcement

- `PublicApiTest` keeps the `@api` types of 7 from naming an `@internal` type.
- A unit test maps every `Brand` token to the form, mail and invoice names of the table in 1 and fails when one
  channel misses one.
- `BrandResolverTest` covers the order of 2, including that invoices skip the per-form layer.
- `TwigInlineStyleTest` keeps `invoice.css.twig` and the mail templates free of values that do not come from `brand`.
- A test renders `form_mail.html.twig` and checks the `@api` blocks of 4 exist; removing one fails it.
- `MySqlMigrationTest` covers moving `brandColor` and `logoMediaId` out of `mail_branding`.
- The order of providers against editor values (2) and the per-form restriction to colour and logo are also checked
  by review of the settings section, since a provider can return anything; the resolver ignores what a layer may not
  set.
