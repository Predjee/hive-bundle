# Mails

> **Who is this for:** developers who add mails for own lifecycle states or give mails their own design.
> **What you will know:** how to register lifecycle mail types, offer variables and files of your own, add mail templates and change one part of a mail.

| `@api` type | Role |
|-------------|------|
| `Notification\Application\Mail\Type\LifecycleMailTypeProviderInterface` | Contributes lifecycle mail types (autoconfigured). |
| `Form\Domain\Mail\LifecycleMailTypeInterface` | One mail type: its key and whether it is delayed. |
| `Notification\Application\Mail\Port\MailVariablesInterface` | Variables an editor can use in subjects and texts (autoconfigured). |
| `Notification\Application\Mail\Port\MailAttachmentProviderInterface` | Files with the mail to the customer (autoconfigured). |
| `Notification\Application\Mail\Port\MailPartsInterface` | A button, a line or a notice of your own in every mail (autoconfigured). |
| `Notification\Application\Mail\Port\MailWordingInterface` | What the confirmation says while the editor wrote nothing (autoconfigured). |
| `Notification\Application\Mail\Port\MailContextProviderInterface` | Extra variables for a mail template of your own (autoconfigured). |
| `Notification\Application\Mail\Port\SubmissionMailerInterface` | Sends the confirmation and notification mails of a submission. |

```mermaid
flowchart LR
    Event["Something happened"] --> Msg["ProcessSubmission<br/>or SendStatusMail"]
    Msg --> Worker
    Worker --> Claim{"Sent already?<br/>hive_sent_notifications"}
    Claim -->|Yes| Stop["Nothing"]
    Claim -->|No| Build["Text of the editor<br/>+ variables + parts + files"]
    Build --> Template["Mail template<br/>in the house style"]
    Template --> Mailer["Symfony Mailer"]
```

You can add to every part of *Build*, and replace the template.

## Lifecycle mails

A new form mails the organisation at the address that `Form\Application\Mail\OrganisationMailboxInterface` answers. With commerce on, that is the one of the business settings. Without it, implement the interface and alias it to your class; return `null` when you know none.

Status mails come from `Notification\Application\Mail\Type\LifecycleMailTypeProviderInterface` (autoconfigured). Each provider yields `Form\Domain\Mail\LifecycleMailTypeInterface` objects with `key()` and `isDelayed()`, and decides with `appliesToSubmission($type, $submission)` whether one of its mails still fits when it is about to be sent. The commerce module registers `payment_failed`, `payment_reminder`, `payment_refunded` (sent once per refund) and, with invoices, `invoice_reminder` (sent once per reminder number); implement a provider to add mails for your own lifecycle states.

```php
// src/HiveForm/ApprovalMails.php
<?php

declare(strict_types=1);

namespace App\HiveForm;

use Yiggle\Hive\Form\Domain\Mail\LifecycleMailTypeInterface;
use Yiggle\Hive\Notification\Application\Mail\Type\LifecycleMailTypeProviderInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

final readonly class ApprovalMails implements LifecycleMailTypeProviderInterface
{
    public function mailTypes(): iterable
    {
        yield new class implements LifecycleMailTypeInterface {
            public function key(): string
            {
                return 'approval_pending';
            }

            public function isDelayed(): bool
            {
                return false;
            }

            public function isAlwaysOn(): bool
            {
                return false;
            }
        };
    }

    public function appliesToSubmission(LifecycleMailTypeInterface $type, SubmissionInterface $submission): bool
    {
        return $submission->getStatus() === SubmissionStatus::AwaitingPayment;
    }
}
```

The key is stored in the form's mail settings and in the sent-mail log, so never change it. A delayed mail waits for
the number of hours set on the form. A mail type that is always on goes out without being switched on in the form,
with its standard subject and text unless the form gives its own.

To let editors write its words, add a settings section and hand the fields to
`Form\Application\Admin\Settings\StatusMailFields`. It stores them with the form's other mails:

```php
private static function mail(): StatusMailFields
{
    return new StatusMailFields(new ApprovalPending(), 'approvalMail');
}

public static function payloadKeys(): array
{
    return StatusMailFields::payloadKeys('approvalMail');
}

public function build(SettingsSectionBuilder $section): void
{
    $section->title('app.approval_mail');
    $section->switch(self::mail()->enabledKey(), 'app.approval_mail_enabled');
    self::mail()->build($section);
}

public function read(FormInterface $form): array
{
    return self::mail()->read($form);
}

public function write(FormInterface $form, array $payload): void
{
    self::mail()->write($form, $payload);
}
```

## Variables, files and data of your own

One class may do all three. This one offers editors `{{membership}}` under *Insert data* and sends a card along with the
confirmation:

```php
// src/HiveForm/MembershipMail.php
<?php

declare(strict_types=1);

namespace App\HiveForm;

use App\Membership\Memberships;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailFile;
use Yiggle\Hive\Notification\Application\Mail\Composition\StatusMailOccasion;
use Yiggle\Hive\Notification\Application\Mail\Port\MailAttachmentProviderInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailVariablesInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

final readonly class MembershipMail implements MailVariablesInterface, MailAttachmentProviderInterface
{
    public function __construct(
        private Memberships $memberships,
    ) {
    }

    public function variableNames(FormInterface $form): array
    {
        return $this->memberships->areSoldWith($form->getUuid()) ? ['membership'] : [];
    }

    public function variables(FormInterface $form, SubmissionInterface $submission, ?Money $total): array
    {
        $membership = $this->memberships->ofSubmission($submission->getUuid());

        return $membership === null ? [] : [
            'membership' => $membership->number,
        ];
    }

    public function attachments(FormInterface $form, SubmissionInterface $submission, ?StatusMailOccasion $statusMail): array
    {
        $membership = $this->memberships->ofSubmission($submission->getUuid());

        return $statusMail !== null || $membership === null ? [] : [new MailFile($membership->card(), 'card.pdf', 'application/pdf')];
    }
}
```

`$statusMail` is null for the confirmation, else it says which lifecycle mail is written.
`MailContextProviderInterface::context()` returns variables for the Twig template of a mail, for a design of your own.

### Something of your own in every mail

Payments, invoices, the shop and the account put their buttons and lines in the mails this way, and so can you.
`MailPartsInterface` names a template by the place it comes in; the templates read what your
`MailContextProviderInterface` adds, and `s` has the styles of the mail. The same class can implement both:

```php
final readonly class TicketInMails implements MailContextProviderInterface, MailPartsInterface
{
    public function context(FormInterface $form, SubmissionInterface $submission, ?StatusMailOccasion $statusMail): array
    {
        return ['ticketUrl' => $this->tickets->urlFor($submission)];
    }

    public function templates(): array
    {
        return [MailPlace::Action->value => 'mail/_ticket'];
    }
}
```

```twig
{# templates/mail/_ticket.html.twig, with a _ticket.txt.twig beside it #}
{% if ticketUrl and not forOrganisation %}<p style="{{ s.button_wrap }}"><a href="{{ ticketUrl }}" style="{{ s.button }}">Your ticket</a></p>{% endif %}
```

The places are `Warning` before the text, `Lead` right after it for what the mail is about, `Notice` after that, `Action` for buttons, `Link` for less important ways on and
`Reference` below what was ordered. A mail template of your own shows them with `{{ hive_mail_parts('action') }}`, or
`hive_mail_parts('action', 'txt')` in plain text.

A `Lead` is a card, as the one of a ticket: a table with `s.lead_card`, a cell with `s.lead_head` in the main colour and `s.lead_title` in it, and one with
`s.lead_body`.

### Words that fit

Somebody who has a ticket, a place, an order or a question should not get the same mail. While the editor wrote no subject and no text, the first
`MailWordingInterface` that knows this submission says it:

```php
final readonly class MembershipWording implements MailWordingInterface
{
    public function wording(FormInterface $form, SubmissionInterface $submission): ?MailWording
    {
        return $this->memberships->isNew($submission)
            ? new MailWording('Welcome to the club', 'Your card is on its way. You can come to the first evening without it.')
            : null;
    }
}
```

A [form kind](form-kinds.md) with mails of its own comes before it, such as the checkout. Implement `KindMailWordingInterface` in its place to have a say there
too: that is how an order of nothing but files says that they are ready, in place of when the parcel leaves.

## Mail templates

Register extra designs editors can pick per form with `yiggle_hive.mail.templates`, or override the default
template; both are described in [Configuration](../../user/configuration.md#look-of-the-mails). Overridden
templates receive the variables listed there.

## One part of a mail

`form_mail.html.twig` and `admin_digest.html.twig` extend one frame and fill its blocks, which are `@api`:

| Block | Holds |
|-------|-------|
| `hive_mail_head` | Extra `<head>` content, empty by default. |
| `hive_mail_header` | Logo and title. |
| `hive_mail_intro` | Notices and the mail's text. |
| `hive_mail_actions` | Buttons (pay, invoice, credit note) and payment instructions. |
| `hive_mail_answers` | The answers, or the list of a daily summary. |
| `hive_mail_receipt` | The cost overview with the reference. |
| `hive_mail_footer` | The footer text, or the sender's name. |

Register a template that extends the bundle's and overrides one block; the rest stays the bundle's and follows its
updates:

```twig
{# templates/emails/event.html.twig #}
{% extends '@YiggleHive/notification/mail/form_mail.html.twig' %}

{% block hive_mail_footer %}
    See you on the route! · {{ parent() }}
{% endblock %}
```

```yaml
yiggle_hive:
    mail:
        templates:
            event: 'emails/event.html.twig'
```

## Colours and fonts

Mails take the brand (see [Brand](brand.md)) as the Twig variable `theme`: `primary`, `on_primary`,
`primary_text`, `text`, `muted`, `border`, `surface`, `background`, `danger`, the derived `subtle` (a lighter muted
text) and `border_strong`, `font_body`, `font_heading` (family with fallback: mail clients load no fonts) and
`radius_sm`, `radius_md`, `radius_lg` in pixels. Mail clients ignore stylesheets, so the frame builds every style once
from `theme` into `s`; write `style="{{ s.button }}"` instead of a colour of your own.
