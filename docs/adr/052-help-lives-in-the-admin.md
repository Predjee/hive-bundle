# ADR 052: Build each screen's help from its own metadata and from facts the contexts report

## Status

Accepted (2026-12-22).

## Context

Yiggle Hive has grown from a form builder into forms, mails, payments, discount codes, invoices, an invoice layout,
a house style and e-invoices. Running 0.8 on a real site showed that editors, and the maintainer, miss how the parts
work together: the house style is set in one screen and used in four others, a form's mail footer and the invoice
footer are different texts, an invoice takes the house style when it is issued, the invoice needs details from the
shop settings.

What exists does not reach an editor:

- `docs/user` is English, written for the developer who installs the bundle, and lives in the repository.
- Field help (`->help()`) explains one field, not a screen or how screens relate.
- The *Admin UX rule* in AGENTS.md asks for no technical terms and for EN and NL for every text an editor reads.
- No font, script or asset may come from a third-party host, and a new DOM sink needs a reviewed allowlist entry
  (ADR 006).

Help written by hand per screen would be correct the day it is written: every topic twice (EN and NL), drifting from
the screen it explains, and no test can tell. Most of what an editor misses is not prose but facts the code already
knows: which forms follow the house style, which invoice version took it, what the shop settings still lack. A help
system decided now is used by every screen after it, so its shape is decided before the first topic.

## Decision

Help has three layers. The first two are built, not written; the third is the only prose, and kept small.

```mermaid
flowchart LR
    S[Section titles and help<br/>from the screen's metadata] --> P[Help panel]
    F[Facts from tagged<br/>HelpFactsProviderInterface] --> P
    T[One written topic:<br/>how style works together] --> P
```

### 1. What is on this screen: from its metadata

The panel lists the sections of a settings document with their title and help text, as the screen's settings schema
already holds them (`SettingsSectionBuilder::title()` and `->help()`), in the order the screen shows them; a section
the user may not see is left out because the schema leaves it out. Choosing one scrolls to it. Nothing new is written
or translated: the overview cannot drift from the screen, because it is the screen's own metadata.

Views that are not settings documents (the invoice layout editor, lists) have no such overview; their panel starts
at the facts.

### 2. What it is connected to: facts the contexts report

`Yiggle\Hive\Shared\Application\Admin\Help\HelpFactsProviderInterface` (`@internal`, `#[AutoconfigureTag]`):

```php
public function views(): array;                         // the view names it reports on
public function facts(string $view, HelpSubject $subject): array;  // list<HelpFact>
```

`HelpSubject` carries the route attributes the view was opened with (the form id, for a form's tabs). A `HelpFact`
(`final readonly`) is a translation key with its parameters, an optional colour swatch, and an optional view to open
with its attributes. Each context reports on its own concepts, through its own repositories:

| Context | Reports on | Example |
|---------|-----------|---------|
| `Shared` | *House style* | how many forms follow it and which set a colour of their own |
| `Form` | a form's *Settings* | whether it follows the house style, with the colour in use |
| `Notification` | a form's *Emails* | the colour and logo its mails take, and from where |
| `Invoicing` | *Invoice layout*, *Invoices* | the version in use, when the house style last reached an invoice |
| `Ordering` | *Shop settings*, *Invoice layout* | which details invoices still lack |

`HelpFacts` (`Shared/Application`) collects the providers for a view. The route
`GET /admin/api/hive/help/{view}` answers with the facts when the panel opens, never on page load, and leaves out a
link to a view the user may not open. A fact is a sentence with values, so a unit test can assert that it is true.

### 3. Why: one written topic

Where the reason is not a fact, a short text explains it. For 0.8 there is one topic, *How style works together*,
in the `admin` translations (EN and NL) under `yiggle_hive.help.style.*`: four numbered steps, configuration →
house style → form → mail and invoice, shown on the screens that take part in it. Plain text, a blank line starts a
paragraph; no markup, no field names, no configuration keys.

### 4. Hung on the screens by one admin class, as a decoration

`HelpAdmin` (`Shared/Infrastructure/Sulu`) runs after every other admin (`getPriority()` below Sulu's 0; Sulu's
`sulu.admin` iterator orders by it) and extends views others registered, instead of each admin class adding a
button. For every view a provider or the written topic covers, it reads the view's toolbar actions and writes them
back with a `yiggle_hive.help` action added (`ViewCollection::get()`, `setOption('toolbarActions', …)`). The admin
classes of `Form`, `Notification`, `Invoicing` and `Ordering` do not change. Hive's own view types (the settings
document and the invoice layout editor) render the action from the same option.

The same mechanism can later hang help on a host's views, or on Sulu's: a host gets that by an `@api` provider
interface when one asks for it, in a new ADR.

### 5. The panel

`HelpPanel` in `assets/admin/shared/ui`, on the right beside the screen, not over it, so the editor reads while
working. It opens and closes by keyboard (*Escape* closes), takes focus to its title when it opens and gives it back
to the button when it closes, and is a complementary region. Facts with a view are buttons that navigate through
Sulu's router. Text is rendered as text; no DOM sink.

### 6. First screens, for 0.8

*House style*, *Invoice layout*, *Shop settings*, *Invoices*, a form's *Settings* and *Emails* tabs. Other screens
get help in later tickets, by a provider in their context.

## Consequences

**Positive**

- Almost no new text to write and translate; what exists (section titles and help) is reused, and can never disagree
  with the screen.
- An editor sees how screens relate in numbers and colours from their own site, with a way to the related screen.
- Facts are testable: a unit test per provider asserts what it reports.
- One admin class adds help everywhere; the context admins stay as they are, and hosts can be given the same later.
- No new dependency, host or DOM sink.

**Negative**

- A provider per context is more code than a translation key.
- Opening the panel costs a few counting queries; they run only when it opens.
- The reason behind a rule can only be told in the one written topic; more of those are added only when a fact
  cannot say it.
- `HelpAdmin` depends on view names other contexts register. A renamed view loses its help; the enforcement below
  catches it.

## Alternatives considered

- **Written topics per screen in the translations** (the first draft of this ADR): every topic twice, drifting from
  the screen, no test for its truth, a button per admin class.
- **Link to `docs/user`:** English, written for developers, outside the admin.
- **Markdown or HTML files rendered in the panel:** a parser or an HTML sink in the admin and a second translation
  workflow.
- **Longer field help:** explains fields, not screens and how they relate.
- **Sulu's `Dialog`:** modal, so the editor cannot read and act at the same time.
- **A service decorator (`#[AsDecorator]`) around the screens:** no single service builds a screen; Sulu's views are
  the place where a screen can be extended, so the decoration happens there.
- **A guided tour over the screen:** costly to keep in step with every layout change, and in the way of an editor who
  knows the screen.

## Affected contexts

`Shared` (Application: `HelpFactsProviderInterface`, `HelpFact`, `HelpSubject`, `HelpFacts`, the *style* topic;
Infrastructure: `HelpAdmin`; UserInterface: the help route; `assets/admin/shared/ui`: `HelpPanel` and the toolbar
action), and a provider each in `Form`, `Notification`, `Invoicing` and `Ordering` (Application layer).

## Enforcement

- A test builds the admin with every Hive admin and fails when a view a provider names does not exist or has no help
  action.
- A unit test per provider asserts the facts it reports for a given state.
- A test fails when a key of the *style* topic is missing in `admin.en.yaml` or `admin.nl.yaml`, or a fact's key in
  either.
- A node test covers the panel model: sections from the schema in order, paragraphs from blank lines, facts with and
  without a link.
- `tests/js/dom_sinks.test.mjs` keeps the panel free of DOM sinks.
- deptrac keeps providers in their own context's Application layer.
