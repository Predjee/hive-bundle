# Admin screens

> **Who is this for:** developers adding a Yiggle Hive admin screen, in the bundle or in a slice built on it.
> **What you will know:** which kind of screen to build, which parts to build it from, and the rules every screen
> follows.

Every Hive screen is one of five kinds. Pick the kind from what the editor sets out to do, not from the entities
behind the screen ([ADR 055](../adr/055-four-screen-types-one-action-model.md),
[ADR 056](../adr/056-the-admin-follows-the-task-not-the-model.md)).

```mermaid
flowchart TD
    Start([The editor…]) --> A{"works through records,<br/>one after the other?"}
    A -->|Yes| W["Workspace"]
    A -->|No| B{"looks for a record<br/>to open?"}
    B -->|Yes| L["List"]
    B -->|No| C{"fills in one record?"}
    C -->|Yes| D["Document"]
    C -->|No| E{"puts parts in place?"}
    E -->|Yes| F["Builder"]
    E -->|No| G["Dashboard"]
```

## Pick the kind

| The editor… | Kind | Frame | Examples |
|---|---|---|---|
| works through records one by one, and needs what a row cannot show | Workspace | `WorkspaceFrame` | submissions, invoices, discount codes |
| looks for records to open and manage | List | `ListFrame` | products, categories, catalogue setup |
| edits one record in sections | Document | `DocumentFrame` | form settings, business settings, a category |
| arranges parts on a canvas | Builder | `BuilderFrame` | steps and fields, invoice layout |
| checks what needs attention | Dashboard | `DashboardFrame` | form overview, processing |

The frames are in `assets/admin/shared/ui/frames/Frames.js`. A screen draws inside its frame; nothing else sets page
margins, widths or where the save bar goes.

## Workspaces and lists

Both are built from `assets/admin/shared/workspace`:

- `WorkspaceListStore`: the loaded pages, the view, the search and the filters of one list. Subclass it with
  `fetchPage(query)` and `rowsOf(data)`; add `filterParameters()` and `receive(data)` when the list has filters or more
  to read. It tells an ended login (`failure === 'session'`) apart from a failed load.
- `WorkspaceList`: the search, the *Show* menu of views (when the endpoint answers `counts`), a filter control,
  filter tokens, then the rows or an empty state.
- `WorkspaceRows` and `WorkspaceRow`: the rows as one listbox, with arrow keys, Home, End and Enter. `depth` indents a
  row of a tree.
- A workspace adds `WorkspaceSelection` (the chosen row in a route attribute, a pane beside the list, list or pane on a
  narrow screen), `WorkspacePane` and `RecordSummary` for the chosen record.
- A list uses `OpeningSelection` instead: Enter or a click opens the record.

- **Several at once.** Give `WorkspaceList` a `batch` and keep a `RowMarks` beside the store: *Select* puts a checkbox before
  every row, and a bar with your actions above them. An action opens an address (`href(ids)`) or a dialog (`onClick`). The
  endpoint takes `{ids}` as `Shared\Application\Admin\Input\BatchInput`, checks every record on its own, passes over
  what is gone and answers how many it did.

A list endpoint answers in Sulu's list shape, plus `counts`: one `{key, label, count}` per view, counted within the
search and the filters, with the label in the admin's language. The view arrives as `?chip=`.

## The endpoints

Every admin controller works the same way ([ADR 070](../adr/070-one-way-for-every-admin-controller.md)), with the parts in
`modules/core/src/Shared/UserInterface/Admin`:

- `ListQuery` maps the query of a list (`page`, `limit`, `search`, `chip`, `filter`, `ids`) with `#[MapQueryString]`, and
  `ListAnswer` writes the answer.
- `AdminCommands` sends a change as a message over `sulu_message_bus`.
- `#[RequiresPermission]` names the permission. For the access of one form, ask `GrantedForms` or `GrantedSubmissions`: they
  refuse what the editor may not see.
- A refusal is an exception, not a branch in the controller. Let it implement `MissingRecordInterface` (404) or
  `RefusedChangeInterface` (422, with a message per field); one listener answers it in the language of the admin.

## Documents and the save bar

A document is the view type `yiggle_hive.settings_document`, its sections built in PHP
([ADR 016](../adr/016-settings-sections-in-php.md)). It saves in its save bar; `sulu_admin.save` among its toolbar
actions turns saving on, and is not drawn in the toolbar. A form Sulu renders itself, because its fields depend on the
record or other slices add to it, saves in the same bar through the toolbar action `yiggle_hive.save_bar`. A document
whose view sets the option `preview` shows Sulu's live preview beside a saved record, when the host runs Sulu's
preview; its resource key needs a preview provider tagged `sulu_preview.object_provider`.

## Choice fields create what is missing

A field over records the editor may add offers *New …* through `CreatableChoice` (`assets/admin/shared/ui`). It takes
the options, the value, and an `onCreate(text)` that resolves to the new `{value, label}`. Create through the same
message as the record's own screen, check the right to create it on the server, and only offer *New …* to an editor who
has that right.

## Every screen

- The toolbar holds actions on the whole record, in one order: preview, the record's own actions, delete, help. Help is
  last and present on every Hive view; `HiveScreensTest` checks the order and the Help.
- Every view has a one-line intro under `yiggle_hive.help.views` in English and Dutch. A context can add facts about how
  the screen relates to others with a `HelpFactsProviderInterface`.
- A field with money, tax, privacy or legal consequences says why in its help line.
- Styles live in an SCSS module next to the component; a value known only at runtime passes as one CSS custom property.
- Dates and times go through `interfaceDate()` and `interfaceDateTime()` (`assets/admin/shared/interfaceLocale.js`), so they
  read in the language of the admin and not in that of the browser.
- What a visitor sent is a *submission* on every screen, *inzending* in Dutch.
- Something made to print shows in a `PaperFrame`, which makes the page smaller until its width fits.
- Plain words: no codes, field names or JSON in labels; every choice a dropdown or pills where possible.
