# Styling

> **Who is this for:** site builders who make the form look like the rest of their site.
> **What you will know:** which colours and sizes you can change, how your CSS wins over the bundle's, and what stays
> stable when you upgrade.

The bundle's stylesheet `assets/styles/hive.css` is optional. Load it for the default look, then change that look
with a few CSS custom properties (tokens). If you use a CSS framework instead, leave the stylesheet out and add your
framework's classes per element with `theme.classes` (see [Configuration](configuration.md)).

## Change the look with tokens

Set the tokens in your own stylesheet:

```css
:root {
    --hive-primary: #0057b8;
    --hive-primary-dark: #00458f;
    --hive-primary-soft: rgba(0, 87, 184, 0.12);
    --hive-radius-md: 6px;
}
```

To change one form only, give it a [look](configuration.md#a-look-for-one-event): colours, fonts and tokens in a few lines of configuration that an
editor chooses for a form. Its tickets and mails follow.

| Token | Default | What it changes |
|---|---|---|
| `--hive-bg` | `#f8fafc` | Background behind the form and of the payment pages |
| `--hive-card` | `#ffffff` | Background of the form card, fields and choice cards |
| `--hive-text` | `#0f172a` | Text colour |
| `--hive-muted` | `#64748b` | Secondary text: help, step count, receipt headings |
| `--hive-border` | `#e2e8f0` | Borders and dividers, open progress segments |
| `--hive-primary` | `#a3c644` | Main buttons, progress, selected choices, totals |
| `--hive-primary-dark` | `#8fb134` | Main button when hovered |
| `--hive-primary-soft` | `rgba(163, 198, 68, 0.12)` | Background of a selected or hovered choice |
| `--hive-primary-text` | `#4d7c0f` | Text in the primary colour: current step number, mobile total |
| `--hive-on-primary` | `#0f172a` | Text on a `--hive-primary` background, such as the main button |
| `--hive-danger` | `#be123c` | Error text and the remove buttons |
| `--hive-danger-bg` | `rgba(190, 18, 60, 0.08)` | Background of error messages |
| `--hive-danger-border` | `rgba(190, 18, 60, 0.25)` | Border of error messages |
| `--hive-success` | `#166534` | Good news: a product is available, a part fits. Stays green when your own colour is red |
| `--hive-success-bg` | `rgba(21, 128, 61, 0.1)` | Background of good news |
| `--hive-font-body` | `"Inter", system-ui, …, sans-serif` | Font of the form |
| `--hive-font-heading` | `var(--hive-font-body)` | Font of the step title |
| `--hive-radius-xl` | `24px` | Corners of the form card |
| `--hive-radius-lg` | `16px` | Corners of repeated groups, the summary and the payment page card |
| `--hive-radius-md` | `12px` | Corners of fields, choice cards and every button, in the shop too |
| `--hive-shadow-lg` | `0 20px 25px -5px rgba(0, 0, 0, 0.05)` | Shadow of the form card |
| `--hive-target-min` | `24px` | Smallest height of a button or link, so it is easy to tap |

`--hive-radius`, `--hive-gap` and `--hive-padding` are defined for older overrides but no rule uses them; setting them
changes nothing.

Text needs a contrast of at least 4.5:1 against its background (WCAG 2.2 AA). When you change `--hive-primary`, check
`--hive-on-primary` against it and `--hive-primary-text` against white; the defaults pass.

## What is for sale

A question can show its options as cards, as small tiles, in a calendar, or with a number beside each: *How they are shown* on the
question, or *How people fill it in* on a group. Out of the box they follow the house style. To give one event a face of its own, set
a few tokens, on `:root` or in the [look](configuration.md#a-look-for-one-event) of one form:

| Token | Default | What it changes |
|---|---|---|
| `--hive-offer-bg`, `--hive-offer-text` | card and text | A card that is not chosen |
| `--hive-offer-chosen-bg`, `--hive-offer-chosen-text` | a wash of the primary colour | A card that is |
| `--hive-offer-border` | `1px solid` border colour | The line around it; `0` for none |
| `--hive-offer-radius` | `--hive-radius-lg` | Its corners; `0` for a paper ticket |
| `--hive-offer-tear` | `2px dashed` border colour | The line to the price, where a ticket is torn |
| `--hive-offer-font`, `--hive-offer-size`, `--hive-offer-weight`, `--hive-offer-case` | heading font, `1.25rem`, `700`, `none` | The name, such as `uppercase` for a concert |
| `--hive-offer-gap` | `12px` | Between two cards |
| `--hive-count-bg`, `--hive-count-text`, `--hive-count-border`, `--hive-count-radius` | round, no fill | The buttons beside a number |
| `--hive-day-bg`, `--hive-day-dearer-bg` | washes of the primary colour | A day, and one that costs more than the cheapest |
| `--hive-day-chosen-bg`, `--hive-day-chosen-text`, `--hive-day-radius` | text on card, reversed | The day somebody chose |

Every card says its name in `data-offer` and every page its look in `data-hive-look`, so one ticket can have a colour of its own without touching a
template:

```css
[data-hive-look="night_tide"] [data-offer="floor"] { --hive-offer-bg: #d7ff3e; --hive-offer-text: #0b0a12; }
[data-hive-look="night_tide"] [data-offer="balcony"] { --hive-offer-bg: #ff8fbf; --hive-offer-text: #0b0a12; }
```

For other HTML, override one block of `submission/form/offers.html.twig`, such as `hive_offer_words`
([Templates and styling](../developer/extending/templates.md)).

## Tickets

The page with the ticket follows the house style, or the look of the form. These tokens change the ticket alone:

| Token | Default | What it changes |
|---|---|---|
| `--hive-ticket-bg`, `--hive-ticket-text` | the primary colour and the text on it | The head with the event, and a stamp |
| `--hive-ticket-size` | `clamp(2rem, 9vw, 3rem)` | The name of the event |
| `--hive-ticket-tear` | `3px dashed` border colour | The line above the code |
| `--hive-ticket-radius` | `--hive-radius-xl` | Its corners |

## Order summary

The cost overview next to the form, on the payment page and after sending uses the same tokens:

| Token | Used for |
|---|---|
| `--hive-text`, `--hive-muted` | Lines and totals; subtotal, VAT lines and the reverse-charge note |
| `--hive-border` | Dividers between lines, groups and the total; border of a message |
| `--hive-primary-text` | Discount lines |
| `--hive-bg` | Background of a message such as "A price changed" |
| `--hive-danger`, `--hive-danger-bg`, `--hive-danger-border` | Messages the visitor must act on: sold out, VAT number not valid |
| `--hive-radius-md` | Corners of a message |

To change its wording or layout, override one of its Twig blocks (`order_summary_lines`, `order_summary_tax_lines`,
`order_summary_total` and others); the list is in
[Templates and styling](../developer/extending/templates.md#order-summary).

## The house style

Editors set colours, fonts, corners and logo under *Hive settings > House style*, and a form's own main colour and logo
under *Appearance* on its *Settings* tab (see [Brand](../developer/extending/brand.md) for the order of the
sources). The form then links a small stylesheet that sets only the tokens that differ, on the form's own element, so
they win over tokens you set on `:root`. A site that styles the form with its own CSS leaves the house style empty.

## Your CSS wins

The stylesheet sits in three cascade layers, `yiggle.tokens`, `yiggle.base` and `yiggle.components`. CSS outside a
layer always wins over CSS inside one, so a rule like `.hive-btn-primary { border-radius: 0; }` in your own stylesheet
works without `!important` or long selectors. If your site puts its own CSS in layers too, declare the order once,
before any stylesheet loads, with yours last:

```css
@layer yiggle.tokens, yiggle.base, yiggle.components, site;
```

One exception: the colour and underline of a link that looks like a button. A site often gives every link a colour, which would
make the text of such a button unreadable, so there the bundle holds on. Change that colour with `--hive-on-primary` or
`--hive-text`.

## What stays stable

The tokens in the table above and the `hive-*` classes listed in
[Templates and styling](../developer/extending/templates.md#element-keys-and-hook-classes) are covered by the backward
compatibility promise: a minor release only adds to them. Other selectors in the stylesheet, such as which element a
rule targets, can change in any release, so style the `hive-*` classes and set tokens instead of copying the bundle's
selectors.

## Built in

- Visitors who ask their system for less motion get no transitions or animations.
- Buttons and links are at least `--hive-target-min` high.
- Screen readers hear the new total when the receipt changes; the amounts use equal-width digits, so the receipt
  does not jump.
- Amounts are formatted on the server in the form's language, so a Dutch form shows `€ 12,50` and an English one
  `€12.50`.
- The stylesheet and the bundle's scripts need no inline styles or scripts, so they work under a strict
  Content Security Policy. The house style comes as a stylesheet from your own site, so it does too.
