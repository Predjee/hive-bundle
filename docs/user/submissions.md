# Submissions

> **Who is this for:** editors and site builders working with what visitors sent.
> **What you will know:** how to find, read and export submissions in the inbox, and how retention removes them.

Submissions contain personal data. Only roles with `VIEW` on `yiggle.hive.submissions` see them; see
[Operating](operating.md#before-you-go-live) for the permissions.

What happens to a submission from the moment somebody sends it:

```mermaid
stateDiagram-v2
    state "Waiting for payment" as Waiting
    [*] --> Completed: sent, nothing to pay online
    [*] --> Waiting: sent, to be paid online
    Waiting --> Completed: paid
    Waiting --> Waiting: failed, tried again
    Completed --> Cancelled: you cancel it
    Waiting --> Cancelled: you cancel it
    Completed --> [*]: removed after the time you set
    Cancelled --> [*]: removed after the time you set
```

Mails, connections and the contact follow when it is *Completed*. *Handled* is something you add yourself, on a form that
[follows up its submissions](#following-up).

## The inbox

![The inbox: who filled in the form on the left, their answers on the right](../images/submissions.png)

Open a form and go to its **Submissions** tab. It is an inbox: the people who filled in the form on the left, newest
first, and the person you pick on the right. Each row shows the person's name (from the fields *Used for* *First
name* and *Last name*, see [Building forms](building-forms.md); without them from text fields named for a name, such
as `firstname`, `achternaam` or `naam`) or else their e-mail address, the amount and how long ago they sent it. A form
without name or e-mail fields, such as a poll, names each row after the first short answer the person gave (a text,
phone number, number, date or chosen option; never a long text, file or yes/no), or *Submission K7M4-Q2XP* when there
is none. Under the name, one or two further short answers tell people apart, such as *10 km · 2*. Answers hidden by a
visibility rule never show. A row carries at most one badge, the one that matters most: *Cancelled*; *Over the
limit* for a submission paid after its places were taken; a payment that is not paid (yet), such as *Open* or
*Refunded*; *Not handled yet* until someone marks it handled, on a form that follows up its submissions (see
[Following up](#following-up)); then *Paid*, or the state of a submission that is not completed. The same badge shows
next to the reference at the top of the right side.

- **Search** matches the reference (such as `K7M4-Q2XP`, also typed in lower case or without the dash) and every answer
  as the inbox shows it, in upper or lower case: a name, an e-mail address, the label of a chosen option (*10 km*), the
  answers in each row of a repeatable group. With more words, each word must occur somewhere, so a full name finds a
  first and last name asked apart. Uploaded files and the internal note are not searched, and an anonymised person is
  no longer found by their old answers. The search runs within one form.
- **Filter** next to the search narrows the list further:
  - *Submitted*: any time, today, this week (from Monday) or a period you pick, both days included.
  - *Handled*: either, handled or not handled yet, on a form that follows up its submissions.
  - Each choice question of the form, with its options as pills. Tick more options of one question to see anyone
    who chose one of them; filters on different questions must all match. A choice inside a repeatable group
    matches when any row has it. Questions with a long built-in list, such as a country, are not offered.

  Each active filter shows as a token under the search; its **×** removes it, and *Clear filters* in the panel
  removes them all. *Escape* closes the panel.
- **Show** under the search picks a view and says how many people each one holds; one is always picked, following the search
  and the filters: *Everything*, *To do* (not handled yet, on a form that follows up its submissions, and
  money paid in cash or by transfer that has not come in), *Cancelled* and, with payments, *Awaiting payment*, *Not
  yet paid* (paid in cash or by transfer, see [Payments](payments.md#payments-in-cash-or-by-transfer)), *Overdue*
  (an invoice past its due date, see [Invoices](invoices.md#when-an-invoice-is-not-paid-in-time)), *Refunded* and
  *Charged back*.
- **Select** beside *Filter* lets you tick several people at once (needs `EDIT` or `DELETE`). Mark them as handled in one
  go, on a form that follows up its submissions, or delete them; deleting asks first and cannot be undone.
- **Load more** at the bottom adds the next people; there are no page numbers.
- **Keyboard:** ↑ and ↓ move through the list and the right side follows; *Home* and *End* jump to the first and last
  person. *Enter* or *Tab* moves into the person's details, *Escape* goes back to the list.
- **Links:** the person you picked is part of the address, so *Back*, a reload or a link you share opens the same
  person.
- On a narrow screen the list fills the screen; picking someone opens their details with *Back to list*.

When nobody filled in the form yet, the inbox says so and what gets the first answers in: when the form is a draft,
*Put online* opens its settings; when it is online, the inbox names the pages that show it, or says that no page shows
it yet. The discount code lists likewise offer *Add* when they are empty.

## Results

The *Results* tab of a form adds up what everybody answered, question by question: how often each option was chosen, the average of a number or a rating, and the
newest answers to an open question. Choose the last week, month or year above it. What was cancelled or not paid yet does not count. A rating from 0 to 10 gets
a *recommendation score*: the share of nines and tens minus the share of six and lower. The tab needs the right to see submissions.

## Fill in a form for somebody

Somebody registers by phone or on paper? *Fill in for somebody* in the toolbar opens the form in a new tab. Fill it in as they would and send it: they get
the confirmation, a paid form asks whether they get a link to pay or pay outside the site, and you are back at the submission, which says who entered it.
The form has to be online, and places and closing dates count as for everybody. It needs the right to change submissions.

## Following up

Some forms ask someone in your organisation to act on each submission: call a person back, send a quote. Turn on
*Follow up each submission* in the form's *Settings* (off for a new form). Each submission then shows *Not handled
yet* until someone clicks *Mark as handled*, and the *To do* view lists those still open. Leave it off for a form where
nothing needs doing per person, such as a volunteer sign-up or a poll: the inbox shows no handled state at all. After
the upgrade to 0.6, a form with at least one handled submission follows up its submissions.

## One person

The right side starts with the person's name and reference; the copy button next to the reference puts it on the
clipboard, for a phone call or a mail. Below it, the person is shown in blocks, always in the same order:

- **Notices** at the top, one plain sentence each, only when something needs your attention: a payment that was
  started but not finished (with when the reminder goes out, if the reminder mail is on), a payment that failed or
  was cancelled, a VAT number that still has to be checked in the EU VAT register, or a refund on its way. A
  submission placed before version 0.6 says that it shows the current questions, as its own were not kept then.
- **Ordered products**, when the order holds something to send or to collect: how many of what, with the article number.
- **Answers** with their label, as the person saw the questions, under the step's title when the form has more than
  one step. Each row of a repeatable group, such as each walker, is a small card of its own.
- **Payment** (forms with payments only): the payment status, each line with its quantity, discounts, VAT per rate,
  the total and how it was paid. It shows what the person ordered at the time, so changing a price later does not
  change it. Refunded lines say how much of them went back, and *Refund money…* sends money back; see
  [Refunds](refunds.md).
- **Documents**: invoices and credit notes, once they exist.
- **Note**: the internal note (needs `EDIT` to change) for your colleagues; the customer never sees it. **Save**
  appears once you change it.
- **History**: submitted, payment started, every payment attempt, paid, every mail sent, marked handled.

The top of the right side holds what you can do to this person. You only see the buttons your role allows; the
less frequent ones are under *More actions* (**⋯**):

- **Mark as handled** (needs `EDIT`, on a form that follows up its submissions) is saved right away; *Not handled
  yet* in the list and the *To do* view follow. Once handled, the button reads *Mark as not handled*.
- **Send confirmation again** (needs `EDIT`, under *More actions*) sends the confirmation of a paid or free submission right away. When it
  was never sent, the customer mail and the mail to you both go out and the queue will not send them a second time.
  When it was sent before, only the customer gets it again.
- **Correct the details…** (needs `EDIT`, under *More actions*) is for a misspelled name, a wrong email address or somebody else who takes the place, also in one row of a repeatable group.
  Everything that was typed can change, and lists, exports and the next mails follow. With another email address the confirmation goes out again, unless you switch that off. What was chosen or
  paid stays, as places and money depend on it. The delivery address and the invoice of an order are corrected at the order: see [Handle orders](shop.md#handle-orders) and
  [Correcting an invoice](invoices.md#correcting-an-invoice).
- **Cancel submission…** (needs `EDIT`, under *More actions*) is for someone who withdraws. It stays in the list as
  *Cancelled*, with its answers, and is never counted as a participant again. The dialog says what happens before
  you confirm:
  - Places the person held while a payment was still open come free right away. For a completed submission you
    choose: tick *Give the place to someone else*, or leave it unticked to keep the place taken.
  - Money is never refunded by cancelling. On a paid submission the dialog says so; use *Refund money…* in the
    payment block afterwards if the person gets money back.
  - With *Mail when a submission is cancelled* switched on in the form's mail settings (off by default, on
    for a new checkout), the person gets a mail. The dialog says whether they do.
  - Connections that listen to it get `submission.cancelled`; see [Integrations](integrations.md).
  Cancelling cannot be undone and leaves *Mark as handled* as it was. The activity log records who cancelled.
- **Delete** (needs `DELETE`, under *More actions*) asks first, then deletes the submission including its files. Prefer *Cancel
  submission…* for someone who withdraws, so the record stays. One with an invoice cannot be deleted while you have to keep that, and neither can its form.

Some blocks have their own buttons, such as downloading or mailing an invoice again, *Refund money…*, and on a form
paid in cash or by transfer *Mark as paid…* and *Undo "paid"* (see [Payments](payments.md#payments-in-cash-or-by-transfer)). After any of these actions the
person stays selected and their row in the list is updated. Files are downloaded from the details, the link in the
mail or the export.

## Export

**Download list** in the inbox toolbar (needs `VIEW` on `yiggle.hive.submissions_export`) opens a
dialog:

| Choice | Options |
|--------|---------|
| File type | **Excel (.xlsx)** with a bold, frozen header, filter buttons, fitted columns and real dates and amounts; or **CSV**, with the decimal sign and the separator a spreadsheet in your language expects. Excel needs PHP's `zip` extension; without it only CSV is offered. |
| Statuses | Pills to tick; none ticked exports every status. Forms with payments export only paid submissions by default, other forms everyone but the cancelled. Both formats have a *Payment status* column. |
| Period, total range | From/until and a minimum and maximum total. |
| Answer filters | One sentence per filter, "[field] [is] [value]", with the same operators as the rule builder. A filter on a field inside a repeatable group keeps only the matching rows. |

Every configured field is a column, also when it was hidden for a submission (the cell is then empty). Each submission
is exported against the questions it was answered: a question you renamed stays one column under its current name, and
a question you removed keeps its column, after the others, as long as an exported submission answered it. A repeatable
group adds one row per group row. With tax rates set, the export adds *Total excl. tax* and *Tax*. A form that invoices when the order is placed adds *Due date*, *Payment reference* and *Amount open*. Values that look
like a spreadsheet formula are neutralized, so opening an export is safe.

## Retention and purging

Every form has **Keep submissions**: 3, 6, 12 or 24 months, forever, or the site default (`retention.months`, see
[Configuration](configuration.md#retention)). New forms keep submissions for 12 months.

The purge command deletes expired submissions, including their files. Run it daily (see
[Installation](installation.md#6-run-the-worker-and-the-scheduled-commands)):

```bash
bin/console yiggle:hive:purge --dry-run          # see the numbers first
bin/console yiggle:hive:purge --anonymize-paid
```

| Option | Effect |
|--------|--------|
| `--dry-run` | Shows what would be deleted, without deleting. |
| `--anonymize-paid` | Keeps paid and refunded submissions for the bookkeeping (amount, status, date, reference) without answers, files or internal note. Same as `retention.anonymize_paid: true`. |
| `--older-than=<months>` | Overrides every form's period. |
| `--form=<uuid>` | With `--older-than`, limits the purge to one form. |

A submission with an invoice, or with an order that money came in for, is never deleted while the books must be kept
(`commerce.invoices.keep_years`, 7 years by default): the purge removes its answers, files and internal note and keeps it as a record, also without
`--anonymize-paid`. The invoice itself always stays. See [Invoices](invoices.md#keeping-invoices).

Files of forms that were never finished are removed separately, every hour by the bundle's schedule when
`symfony/scheduler` is installed (see [Installation](installation.md#6-run-the-worker-and-the-scheduled-commands)), or
by hand:

```bash
bin/console yiggle:hive:purge-uploads --older-than=24
```

### Personal data requests

With [Contacts](contacts.md#personal-data) on, do this from the contact. Otherwise, find, export or delete every submission that contains their e-mail address:

```bash
bin/console yiggle:hive:personal-data jan@example.com
bin/console yiggle:hive:personal-data jan@example.com --export=jan.json
bin/console yiggle:hive:personal-data jan@example.com --delete
```

`--delete` removes the submissions and their uploads. An order that was paid or invoiced stays as a record for your books,
without answers, uploads and internal note; see [Invoices](invoices.md).
