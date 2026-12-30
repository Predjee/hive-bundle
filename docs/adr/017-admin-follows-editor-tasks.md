# ADR 017: Show the state first and open details on demand, in tabs that follow the editor's tasks

## Status

Accepted (2026-12-02). How the sections are drawn is in [ADR 024](024-own-settings-screens.md): nothing collapses.

## Context

Most people who manage forms are not technical: a neighbourhood association that takes registrations for an event,
a club secretary who wants a mail per sign-up. Larger organisations also use webhooks, payment providers, mail
templates and retention rules. The bundle offers all of that, and since ADR 015 and ADR 016 every setting has a
clear place. The screens are still hard to use:

- **Everything is always open.** Every section of a tab is open at full width, so the form title looks as important
  as the mail template or the retention period. Editors change a few settings often (title, who gets a mail, places,
  closing date) and the rest once or never.
- **Tabs follow contexts, not tasks.** *Integrations* exists because `Webhook` is a context; it holds one section
  that most editors never need. Payment mails live on *Emails* although they belong to the payment task.
- **Text replaces clarity.** Help text is everywhere: *Registering* has six help lines for five fields. Most of it
  explains what the layout and the values could show by themselves.
- **Two switches, one question.** *Published* and *Enabled* sit next to each other. Only `published` has an effect
  (`SubmissionFlow` shows unpublished forms only as preview); `enabled` is stored and shown in the forms list, but
  nothing reads it.
- **No place to see how a form stands.** To find out whether a form is open, how many people registered and whether
  mails go out, an editor opens three tabs.

Constraints:

- Sulu form sections cannot collapse: Sulu's form `Section` renders a title, a width and a `visibleCondition`, nothing
  more. Collapsing needs our own admin code.
- Admin code stays plain JavaScript in the Sulu admin package ([ADR 013](013-frontend-assets-per-context.md)); no
  separate settings application ([ADR 015](015-settings-screens-for-editors.md), alternatives).
- No schema change for layout alone; stored values and admin payload keys keep their meaning
  ([ADR 012](012-bundle-owned-migrations.md), [ADR 016](016-settings-sections-in-php.md)).
- Permissions stay per task ([ADR 006](006-security-model.md)): moving a section to another tab must not widen
  who may see or change it.
- Before 1.0 a BC break in an admin URL or tab key is acceptable when UPGRADE.md shows it and the old URL forwards.

## Decision

1. **The state comes first.** An existing form opens on an *Overview* tab: status, registrations against the
   maximum, closing date, the latest submissions, warnings an editor can act on (for example "nobody receives the
   mail to your organisation") and one summary line per settings section, each with *Change* linking to its tab.
   The overview only reads; it shows a block only when the user may see that task.
2. **Tabs follow tasks.** In this order: *Overview*, *Steps & fields*, *Settings*, *Emails*, *Payment* (only with `commerce`), *Submissions*, *Results*, *Insights* and *Permissions*. A context adds
   sections to the tab of the task they serve, and gets a tab of its own only for a task an editor does on its own. So connections are a section on *Settings*, and mails about paying are
   on *Payment*.

3. **Every section says in one line how it stands** ("Max. 200 places · closes on 1 March"), in the index beside the settings and on the overview. The server makes that line with
   `FormSettingsSummaryInterface` (`@api`, a translation key and its parameters), so it is translated, tested and the same in both places.

4. **Use the width.** Two short sections may share a row (`SettingsSectionBuilder::colspan(6)`); a switch and the
   value it enables share a row; rich text, mail text and blocks stay full width.
5. **Text budget.** One help line per section. A field gets help text only when its label and value cannot say it;
   units and empty states go into the field ("places", "days", "never closes") instead. Technical words stay out of
   everything an ordinary editor sees, including summaries ("2 connections active", not "2 webhooks").
6. **One status.** A form is a *Draft* or *Online*. There is no second switch beside it.

```mermaid
flowchart LR
    Overview[Overview<br/>state + summaries] -->|Change| Settings
    Overview -->|Change| Emails
    Overview -->|Change| Payment
    subgraph Settings
        G[General · open]
        R[Registering · open]
        P[Privacy · collapsed + summary]
        C[Connections · collapsed + summary]
    end
```

## Consequences

*Positive.* An editor sees how a form stands without opening anything and only opens what they want to change. Small organisations never run into webhooks or mail templates; larger ones find
them one click away. Summaries make settings testable as sentences.

*Negative.* The overview and a summary per section are code to maintain, in PHP and in two languages. The metadata fixtures of [ADR 016](016-settings-sections-in-php.md) change with every layout.

## Alternatives considered

- **Collapse every section.** Rejected: it hides the clutter instead of solving it; editors would open every block to
  see how a form stands.
- **Accordion without a summary.** Rejected for the same reason: a closed block that does not tell its state forces a
  click to find out.
- **A custom React settings application.** Rejected again for ADR 015's reasons: it duplicates Sulu's save, dirty
  state, validation and permissions.
- **Keep the tabs and only add columns.** Rejected: shorter screens, but the editor still has to visit every tab to see
  how a form stands.
- **A "show advanced settings" switch per tab.** Rejected: one switch for everything technical is coarse, it has to
  be stored or reset per visit, and it does not show the state of what it hides.

## Affected contexts

Every context with settings on a form, and `Submission` for the latest submissions and counts on the overview.

## Enforcement

- `SettingsSectionsRegistrationTest`: every section that should have a summary has one.
- Unit tests per summary (state in, sentence out, both locales present).
- `SettingsFormMetadataParityTest` fixtures are regenerated deliberately per layout change; a diff shows any layout change.
- Functional tests: the overview hides blocks the user may not see.
- Code review for the text budget and for jargon in the editor's screens; a test cannot judge whether help text is
  needed.
