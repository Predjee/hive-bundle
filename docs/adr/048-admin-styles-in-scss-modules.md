# ADR 048: Keep admin styles in a SCSS module next to each component

## Status

Accepted (2026-12-17). Says *how* the look of [ADR 040](040-own-admin-look.md) is written down; what it looks like is
unchanged.

## Context

- The Yiggle Hive admin screens put their CSS into the page as JavaScript strings, added by `ensureStylesheet` on first
  render, and pass the rest as React `style` objects. That CSS has no linting, no minification of its own and no source
  map, and grows with every fix.
- A `style` object cannot express hover, focus, `:has()`, media or container queries, so a screen ended up with both:
  a CSS string for the states and a style object for the layout.
- Global class names (`yh-input`, `yh-label`) were shared across contexts as an implicit contract; a screen in one
  context restyled a component of another through a descendant selector.
- Sulu's admin build (`vendor/sulu/sulu/webpack.config.js`) already compiles every imported `.scss` file as a CSS module
  into the admin's CSS file: `css-loader` with `modules` and `postcss-loader` with `postcss-import`, `postcss-nested`
  and `postcss-simple-vars`. Sulu's own bundles style their components that way, and a host builds the admin with that
  configuration.

## Decision

1. **One SCSS module per component.** A component's styles live in `<Component>.scss` next to `<Component>.js` and are
   imported as a CSS module (`import styles from './Button.scss'`); the component sets `className: styles.<name>`.
   Class names are local to their module. Several components of one kind may share a module (`field.scss` for the
   inputs, `Popover.scss` for the popover and `MenuGroup`).
2. **Tokens are SCSS variables.** `assets/admin/shared/ui/tokens.scss` holds the colours, type sizes, spacing, radii,
   control heights, shadows, motion and the focus ring of ADR 040; each module starts with
   `@import '<path>/shared/ui/tokens.scss';`. `tokens.js` keeps the same values for JavaScript that needs them at
   runtime (an SVG fill, the contrast table `textOn`).
3. **The syntax is what Sulu's PostCSS pipeline reads:** `$variables`, nesting with `&`, `calc()`, `@media`,
   `@container`, `@keyframes`, and `/* */` comments. No Sass functions, mixins or `//` comments: the pipeline has no
   Sass compiler.
4. **A runtime value is one CSS custom property.** A value only known while the screen runs (a column span from the
   field definition, a width from a drag, a colour the editor picked) is passed as `style: { '--hive-<name>': value }`
   and read with `var(--hive-<name>)` in the module. No other `style` object, no `element.style.<property> =`.
5. **Components are the contract between contexts, not class names.** A screen that needs a field, label, hint, unit
   input or menu heading uses `TextInput`, `TextArea`, `FieldLabel`, `Hint`, `AffixInput` or `MenuGroup` from
   `shared/ui`, and passes `className` where a component accepts it for its own layout. It never targets another
   module's classes.
6. **Sulu's chrome stays Sulu's** (ADR 040 point 2): a module styles only elements its component renders. Selecting a
   Sulu element from inside a Hive component goes through an attribute selector on Sulu's class name
   (`[class*="addButtonContainer"]`), never a global override.

## Consequences

**Positive**

- The admin CSS is built, minified and source-mapped with the rest of Sulu's admin, and nothing is added to the page at
  render time.
- Hover, focus, reduced motion and narrow screens sit next to the layout they change, in one file per component.
- Class names cannot collide with Sulu's or a host's, and a change to one component cannot restyle another by accident.

**Negative**

- The token values live twice, in `tokens.scss` and `tokens.js`; a test keeps them equal.
- Node tests cannot import a component that imports a `.scss` file, so logic a test needs stays in a module free of
  styles (as `components.js` and the `*State.js` modules already are).
- Contributors write the PostCSS dialect Sulu uses, not full Sass.

## Alternatives considered

- **Keep CSS in JavaScript strings:** no tooling, CSS added at render time, and it kept growing.
- **A CSS-in-JS library (styled-components, emotion):** a new runtime dependency in every host's admin build for what
  Sulu's build already does.
- **Plain global CSS files with a `yh-` prefix:** compiled, but class names stay a global contract between contexts.
- **Our own Sass build:** hosts would need an extra loader and a second CSS file.

## Affected contexts

`Shared` (`assets/admin/shared/ui`, `assets/admin/shared/settings`); the admin screens of every context.

## Enforcement

- `tests/js/inline_styles.test.mjs` fails on `ensureStylesheet`, on a CSS rule in a JavaScript string, on an
  `element.style` assignment and on a `style` object in a React module that holds more than CSS custom properties, beyond `tests/Fixtures/admin-inline-styles-allowlist.json`; the
  allowlist only goes down until it is empty.
- `tests/js/admin_tokens.test.mjs` fails when `tokens.scss` and `tokens.js` name different values.
