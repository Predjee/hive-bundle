# Building forms

> **Who is this for:** editors building forms in the Sulu admin.
> **What you will know:** how to set up steps, fields, conditions, mails, places and webhooks, and how a visitor moves through the form.
> Prices and payments are in [Payments](payments.md). Shaping the checkout of a shop is in [Your order flow](order-flow.md).

Forms live under *Forms* in the admin menu, a list with each form's completed submissions and whether it is online; *Show*
lists only those online, or only the drafts. Click a form to open it, and delete it from its own page. A form has steps, a step has fields, and every finished form becomes a
submission:

```mermaid
flowchart LR
    Form --> Step --> Field
    Form --> Mail[Mails]
    Form --> Webhook[Webhooks]
    Field -. answers .-> Submission
```

## Creating a form

*Add* asks for the title and what the form is for: an empty form, or an example with its questions in place, for contact, a
registration, a request for a quote or a newsletter. On a site in several languages it also asks the language of the form.
After saving, the form opens on *Steps & fields*, where you change or remove whatever the example put there. The tabs
follow the work: steps and fields, settings, mails, webhooks and submissions.

![A new form: its title, its language and what it is for](../images/new-form.png)

To make a form like one you have, open it and choose **Duplicate** in the toolbar. The copy has every step, field, rule,
mail and setting, and starts as a draft without submissions. A webhook gets a new secret.

## Form settings

The *Settings* tab holds what applies to the whole form, grouped by task, as one page. The list on the left names
every part with a sentence on how it stands, marks parts you changed or that have an error, and jumps to a part when
you click it. The bar at the bottom says how many parts changed; its *Save* is only on while something changed, *Undo
changes* goes back to what was saved, and a refused save
marks the field and its part and puts the cursor in it. Some settings say what they will do beside the field, such
as keeping answers forever or a closing date that has passed. Without edit permission the page only reads.

- **General:** title, **status** (*Draft* or *Online*) and **language**. A new form starts as a draft and can only go
  online once it has a question. A draft form shows nothing on the website and accepts no submissions; submissions stay. A form has one language: everything you type is stored once, not per Sulu
  locale, and mails sent in the background use that language. For a site in two languages, create one form per
  language. Why: [ADR 001](../adr/001-one-language-per-form.md).
- **Registering:** *Limit the number of submissions*, *Open the form on a date* and *Close the form on a date*, each a switch that shows its
  value when you turn it on (the maximum says how many places are taken), and the *Message when full or closed*
  once either is on, see
  [Places and closing date](#places-and-closing-date).
- **After sending:** the success screen (title and message), *Send people to another page after sending* with the page
  to go to, and whether visitors see a summary. Empty texts use standard texts.
- A switch that is on needs its value: saving *Limit the number of submissions* without a maximum tells you what to
  fill in. Turning a switch off removes its value when you save.
- **Privacy & security:** how long submissions are kept, see [Retention](submissions.md#retention-and-purging), and
  *Ask for a captcha*.
- **Advanced** and **Connections** are listed apart, under *For administrators*.
- **Advanced:** the render variant and the text of the submit button. Only needed when your website shows the form
  differently.
- **Connections:** send every submission to another system, see [Integrations](integrations.md). Only shown when
  you may see connections.

### Preview

*Preview* in the toolbar of the *Settings* and *Steps & fields* tabs opens the saved form in a new tab, the way visitors see it
on your site, inside a page with your site's layout, also when it is a draft, is full or closed, or is not on any page yet. A yellow *Preview* bar marks the page. You can click
through every step, conditions and prices included; finishing shows the success screen but stores no submission and
sends no mails, payments or webhooks. Save your changes first: the preview shows the saved form, also what is not live yet. The preview opens on the
website address of the admin's host and stays available in that browser for an hour.

## Building a form

The *Steps & fields* tab is the form builder. The steps form a route of numbered cards at the top, each with its title
and number of fields, and *Add step* as a dashed card at the end; a card shows a warning icon when the step needs your
attention and an eye icon when it has a visibility rule. Everything under the route belongs to the open step:

- on the left, the step itself (*Step 2 of 4* with its title) followed by its fields;
- on the right, the settings of whatever is selected on the left. Their heading names it, for example *Settings of
  step 2* or *Settings of this field*, and they stay in view while you scroll through a long list of fields.

Click the step at the top of the left column, or its card in the route, to return to the step's own settings. Use the
arrow keys to move between steps. Save with the toolbar.

Each field is a card with an icon coloured by its group of field types and its label, on up to two lines. Below it one
line names the type and, where they apply, *Required*, the price (or the lowest and highest price of its choices) and
the number of fields per row of a repeatable group. A visibility rule shows as a badge in words, such as *Only if
Distance is 10 km or 15 km*.

![The form builder: the steps on top, the fields of a step on the left and the settings on the right](../images/form-builder.png)

Each step is one page of the form, with a title and optional instructions. Visitors move forward with *Next* and back
with *Previous*; answers are kept when they go back. The progress bar only counts steps the visitor will see and updates while they answer.

- **Steps.** *Add step* adds one after the selected step. Drag a step card, or use *Move left* / *Move right* next to the
  step title, to change the order. Deleting a step first lists the fields and visibility rules it affects; a form always keeps one step.
- **Fields.** *Add field*, the dashed area below the fields, opens a searchable list of field types, grouped as *Basic*, *Choices*, *Prices*,
  *Text & media* and *Advanced*. The new field lands below the selected one. Drag fields to reorder them or onto
  another step to move them there, or use *Move up* / *Move down* and *Move to step*. *Duplicate* copies a field;
  deleting one first lists the rules, mails and prefill link that use it.
- **Settings.** Selecting a step or field opens its settings, grouped as *General*, *Options*, *Mail* and
  *Advanced*. *Question as visitors see it* is the text above the field on the website. Prices show the currency of
  the form (from the *Payment* tab) and take a comma or a dot; yes/no settings are switches. The type of an existing
  field cannot be changed: add a new field instead.
- **Repeatable groups** show their fields nested inside them; *Add field to group* only offers types that work in a
  group.

### Working with the keyboard

Everything in the builder works without a mouse. *Tab* moves through the steps, the fields of the selected step and
then the settings. Instead of dragging, use the arrow buttons next to a step or field, or *Move to step* below a
selected field. After moving, adding, duplicating or deleting, the keyboard stays where you were working: on the moved
item, on the new or copied field, or on the next item after a delete. *Escape* closes the list of field types. Screen
readers announce every change, for example "Field "Email" moved to position 2 of 5".

## Fields

| Field type | Use it for |
|------------|------------|
| Text field, Text field (multiple lines) | Names, remarks. Limited to 255 and 5000 characters. |
| Email address, Phone number | Contact details. The e-mail field can receive the customer mail. |
| Country | A list of all countries in the visitor's language, EU countries first. Mails and exports show the country's name. |
| Date | A day of birth or a day to come. Limit it to fixed days, an age, or days from today: *Not before* 0 keeps out the past, *Not after* 60 is at most two months ahead. |
| Time | When to call or deliver, if you like between two times. From 22:00 to 02:00 is past midnight. |
| Number (integer), Number (decimal) | Ages, amounts, sizes, with a minimum and maximum. |
| Web address | A website or an online profile. `www.example.com` becomes `https://www.example.com`; the inbox links to it. |
| Colour | For a print, a car or a house style: the visitor picks one or types its code. The inbox shows the colour beside the code. |
| Bank account (IBAN) | Where to send money back, such as for an expense claim. A typing mistake is noticed at once. Not every country uses IBAN; ask for the number in a text field there. |
| Checkbox | Yes or no without a price. |
| Consent (privacy/terms) | Agreeing to your terms or privacy statement, with a link to read them. It can also keep a yes to [mailings](contacts.md#ask-whether-you-may-send-mailings). |
| Checkbox (with price), Yes or no (with price) | Optional extras, for example a medal for € 3. |
| Choice field (with price) | One or more options as a list, radio buttons or checkboxes; every option can have a price, a picture and *Places*. |
| Rating | Five stars or a number on a scale, with a text beside the lowest and highest. *0 to 10* suits "Would you recommend us?". Rules can ask why only when it is lower than 4. |
| Quantity (with price) | Unit price × quantity, with minimum, maximum, step and default; the receipt shows "3 × € 15,00". |
| Repeatable group | The same fields for every participant, see [Repeatable groups](#repeatable-groups). |
| File upload | Attachments, see [File uploads](#file-uploads). |
| Signature | Drawn with a finger or mouse, or a typed name. Kept as a picture, with the same rules as an upload: only admins open it, and it goes when the submission goes. It shows somebody agreed; it is not a certified digital signature. |
| Text / image | An explanation or image between fields. Takes no input. *Show only the heading* folds it, to open on a click. |
| Calculation | A result the site works out from earlier answers, see [Calculations](#calculations). |
| Hidden value | A value from the page link, or a fixed value, stored without being shown. |
| What we already know | What the site knows by itself, such as [what is in the cart](shop.md#ask-only-what-this-order-needs) or the group of a customer, for the rules of other questions. Visitors do not see it. Shown when there is something to know. |

A question with a price shows it behind the question or behind each choice. Switch *Show the price* off when your own text already says it; the overview keeps
showing what somebody chose.

Every field has a label, an optional help text, *Required* and a width. **Prefill via link** gives the field a name for
the page link: with name `package`, the link `/order?package=gold` fills the field in. Choice fields only accept their
own option values, numbers must lie within their bounds, and invalid values are ignored. Tick **Visitor may not change a
value from the link** to show the field locked. Never use a link to grant a price, discount or access; a visitor can
edit the link.

Every field also has a **name**, the key its answers are stored under and the column in exports, mail variables and
webhook payloads. In the visual builder it is under *Advanced* as *Name in export and links*: a new field gets it from
its label (`Your e-mail` becomes `your_e_mail`, unique within the form) and follows the label until the form is saved.
Once a form has submissions a saved name is read-only, because the answers already sent stay stored under it. *Change
anyway* first shows how many submissions answered the field and which visibility rules, mails, prefill link and
webhooks use it.

A text field has the setting **Used for**: *First name* or *Last name* puts the answer as the person's name in the
list of submissions. With payments turned on, there is more: *Billing country* on a country field, and *Billing state
or province*, *Billing street and number*, *Billing postal code*, *Billing city*, *Company name*, *Tax number* or
*Reference for the invoice* on a text field, and *Delivery name*, *Delivery street and number*, *Delivery postal code*,
*Delivery city* and, on a country field, *Delivery country* for goods that go to another address. Payments read these answers, for example to charge the right tax, and the
invoice shows the address and the reference a business gave.
Each choice can be used by one field in the form, and not by a field inside a repeatable group; the problems overview
says so before saving.

### Repeatable groups

A repeatable group repeats its fields per row, for example once per participant. Set the minimum and maximum number of
rows; the server enforces both, and never allows more than the site limit (200 by default). Say what one of them is, such as *Walker*, and the rows are called *Walker 1*, *Walker 2*. Visitors add and remove rows
themselves. Prices inside a group count per row. File uploads cannot be used inside a group.

Does somebody have the names already, such as a school or a club? Switch on *People can paste a list*. Under the rows they then find *Do you have a list?*: they copy the cells from a spreadsheet, or
choose a CSV file, with one person per line in the order of your fields. A first line with the names of the fields may have them in any order. A choice is found by its name, such as *5 km*,
and what is not a choice stays open for them to fill in.

### Calculations

A *Calculation* works something out while the visitor fills in the form: the surface of a floor, the nights of a stay, the
number of packs. Pick the questions with *Insert a question* and put the signs between them:

| You want | Formula |
|----------|---------|
| Square metres | `{width} * {height}` |
| Packs of 2.5 m², always enough | `up({width} * {height} / 2.5)` |
| Nights | `{departure} - {arrival}` |
| At least 50 | `max({hours} * 45; 50)` |
| All rooms of a repeatable group together | `{rooms.surface}` |
| How many rows somebody added | `{rooms}` |

`+`, `-`, `*` and `/` work as in a sum, with brackets where needed; `up()`, `down()` and `round()` make a whole number. A tick counts as 1, and a
choice counts when its value is a number. What is not filled in, or not shown, counts as 0. The questions come before the calculation, and
inside a repeatable group it works per row.

With payments switched on, *Price per unit* puts the result times that price on the receipt. Is the result an amount itself, fill in 1.
Rules, mails, exports and webhooks use the result like any answer. The site works it out again itself, so nobody can send another number.

### File uploads

Choose the allowed kinds (*Images*, *PDF*, *Word/Excel*), the maximum size per file, the maximum number of files, and
whether the mail to you gets the files as attachments or as download links. The customer mail only lists the file
names. The type is checked on the file content, not its name; SVG is never accepted. Files are downloaded through the
admin only.

## Conditions: when is a field or step shown?

Every field, every step, every option of a choice field and every field inside a repeatable group has a **When to
show?** section. Choose *Always show* or *Only show if…* and build a rule as a sentence: *Show if [field] [is]
[value]*. Only fields that come earlier in the form are offered, grouped per step. For *is one of* and *is none of*,
tick the values; a long list, such as countries, opens behind a button. With two or more rules, choose whether *all*
or *any* must match.
Inside a repeatable group, *In this row* lets a participant's *Class* depend on the *School* of the same row.

The builder warns when a rule points to a deleted field or option, or can never match. Fields and steps with a rule show an *Only
visible under conditions* badge. Run `bin/console yiggle:hive:validate` to check all forms at once.

In the visual builder, a bar above the steps counts the *things to check* while you work: a step without fields, a
field without a label, a name used twice, a rule pointing to a deleted field or option, a required field whose rules
can never all be true, and a repeatable group without fields. Click a line to open that step or field. The bar only
warns; when saving is refused, the reason appears in the same list, linked to the step or field it is about.

### Changing a form that is online

The bar below the steps has two ways to save:

- **Save, not live yet** keeps your change for yourself. Visitors go on with the version they had, and *Preview* shows yours. The builder, the list of
  forms and the overview say that changes are waiting.
- **Save and publish** shows visitors everything you saved. When all is saved already, the button is *Publish*.

This is about the steps: questions, their prices and their conditions. Settings, emails and payment apply as soon as you save them.
Somebody who is halfway through the form when you publish goes on with the new questions.

*Versions* in the toolbar lists what visitors got before, with the date and who published it. *Put back* loads that version in the builder; look at
it, and save or publish it as any other change. Choices from another source, such as products, are those of today. The last fifty versions are kept.

### Working together

When someone else saved the form after you opened it, your save is refused with
*Someone else changed this form. Reload to see their changes.*, on every tab of the form, so nobody overwrites
another editor's work by accident. Reload the form, then make your change again.

This is how a visitor moves through a form with conditions:

```mermaid
flowchart TD
    Start([Visitor opens the form]) --> Next{Next step exists?}
    Next -->|No| Finish([Submission stored])
    Next -->|Yes| StepRule{Step rule met?}
    StepRule -->|No| Skip[Step skipped] --> Next
    StepRule -->|Yes| Show[Show step with its visible fields]
    Show --> Answer[Visitor answers]
    Answer --> Live[Fields appear and disappear as rules change]
    Live --> Validate{Visible required fields filled?}
    Validate -->|No| Show
    Validate -->|Yes| Next
```

What a hidden field means:

- It is not required, and its value is not stored, even if the visitor filled it in before it was hidden.
- Its price does not count; the form's fixed price always does.
- Mails leave it out, and the export leaves its cell empty.

The server checks every rule again when the visitor finishes, so changing an earlier answer can never leave hidden
answers behind.

## Let visitors stop and go on later

A long form, such as an application or a claim, is not always done in one go. Switch on *Settings > Go on later > Let visitors save and go on later*. Below the
buttons visitors then find *Save and go on later*: they fill in their email address and get a link that works for 30 days, also on another device.

- What they had typed in the step comes along, as far as it is right.
- It is sealed: only the link opens it. You see nothing until they send the form, and neither does somebody with a copy of the database.
- Files are not kept; they choose those again. The form says so.
- When you change the form meanwhile, they go on with the form as it is then.

## Emails

The *Emails* tab is one page with the same list on the left as *Settings*. Each mail says who gets it, for example
"Mail to treasurer@example.com and 1 more" or "Confirmation to the address in “Your email”". A mail that is on but
reaches nobody (no receiver, or no address field chosen) is marked *Needs attention*. **Sender** and **Mail design**
are listed under *For administrators*. A new form mails the address of the business settings, if there is one.

| Section | What you set |
|---------|--------------|
| **Mail to your organisation** | *Mail your organisation* (see below), **Send a mail to** (one or more receivers) and, for a mail per submission, subject, text, *Show submitted data* and, with payments, *Show cost overview*. |
| **Confirmation to the person who filled in the form** | *Send a confirmation…* switch, the field holding their email address, subject, text, **Extra texts** with their rules, and the same two checkboxes. |
| **Sender** and **Mail design** | Sender address and name; footer text and mail template. |

*Mail your organisation* has three choices:

- **For every submission**: one mail per finished submission, with the answers if you want. This is the default.
- **One summary a day**: one mail each morning at 7:00 that lists the submissions finished since the last summary,
  each with its reference, time and a link that opens it in the admin. No mail on a day without submissions. Choose
  it for a busy form, so the mails to your organisation do not use up what your hosting lets you send per hour.
  Receiver rules do not apply to the summary: every receiver gets it.
- **Don't send**: your organisation gets no mail; the submissions are still in the admin.

A new form mails your organisation for every submission and sends a confirmation.

### Variables

Use **Insert data** below a subject or text to add a variable. The list shows general data first, then the fields per
step; the arrow keys move through it and the data lands where the cursor was:

| Variable | Inserts |
|----------|---------|
| `{{field_name}}` | The answer of that field; empty when the field was hidden. |
| `{{nickname\|friend}}` | The answer, or `friend` when it is empty. |
| `{{reference}}`, `{{date}}`, `{{form}}` | The submission reference people can read out (such as `K7M4-Q2XP`), its date and the form title. |
| `{{total}}`, `{{payment_status}}` | The amount and payment status, on forms with a price. |
| `{{invoice_number}}`, `{{amount_due}}`, `{{due_date}}`, `{{payment_reference}}`, `{{bank_account}}` | Which invoice, what to pay, by when, with which reference and to which account, on forms that invoice when the order is placed. Empty once the order is paid. A payment reminder shows the same instructions and the invoice link by itself, with what is still open as the amount due. |
| `{{amount_open}}`, `{{reminder_number}}` | What is still open of an invoice and which reminder this is (1, 2 or 3), for [payment reminders](invoices.md#payment-reminders). The number is empty in other mails. |

For a repeatable group `participants`:

| Variable | Inserts |
|----------|---------|
| *Repeat per row (block)* | `{{#participants}}` … `{{/participants}}`: everything between is repeated per row; `{{firstName}}` inside it is the first name of that row, `{{nr}}` its number. |
| `{{participants}}` | One line per row, for example `1. Jan, Jansen, 5 km`. |
| `{{participants.count}}` | The number of rows. |
| `{{participants.firstName}}` | That field of all rows, for example `Jan, Piet`. |

### Rules in mails

Every receiver of the mail to you has a **When to send to this receiver?** section, for example to copy the route team
only for 25 km. The customer mail can have **Extra texts**, each with its own **When to show this text?** rule and
**Files to attach**, such as your terms as a PDF. Mails go
out after the form is finished, so these rules may use any field of the form.

### Look and testing

Under **Mail design** you override the site's footer for this form, or pick a registered template. The colour and
logo of the mails come from the house style (*Hive settings > House style*), or from **Appearance** on the form's *Settings*
tab when the form has its own. **Send test mail to me** in the toolbar sends both mails with example answers to your own address, using the
saved settings.

## Places and closing date

With *Open the form on a date* you put a form online before people can fill it in: until then they read from when they can, and it opens by itself.
The dates and times are those of the [time zone](shop-settings.md#business-details) in the business settings.

With *Limit the number of submissions* or *Close the form on a date* turned on, the form shows the *Message when full or closed* once it is
full or past the date. Options of a choice field with price can have *Places*: a full option stays visible as "– full"
but cannot be chosen. Paid and completed submissions hold a place; a submission waiting for payment holds it for 30
minutes after its payment started. A payment that fails, expires or is cancelled gives its places back at once; trying again checks for a free place first. Some ways of paying, such as a bank transfer, can complete days later: the submission then completes anyway, because the money is in, and takes its places back. When they were taken by someone else in the meantime, it is *Over the limit*: the inbox marks it, its detail says how many places too many it takes, the mail for your organisation says so at the top, and the form overview warns that more places are taken than there are. Decide yourself whether to make room or cancel and refund it. In the form builder, an option's *Places* shows how many are taken, for example "12 of 50 taken, 3 waiting for payment". Two visitors can never take the last place. The forms list shows the places taken.

A place is one submission by default. A form with a repeatable group, such as *Participants*, can count every
entry of that group instead: set *What counts as a place?* under the maximum to *Every entry in "Participants"*. A
family that registers four walkers then takes four places, and a submission with more entries than places left is
refused with the *full* message. *Places* on an option of a choice field inside a repeatable group always count once
per entry that chooses it, so a 10 km route with 3 places refuses a fourth walker on that route. A submission
without entries takes no place; set a minimum number of entries on the group when every submission needs one.

## Webhooks

Sending the answers to another system, testing that connection and its secret are described in
[Integrations](integrations.md).

