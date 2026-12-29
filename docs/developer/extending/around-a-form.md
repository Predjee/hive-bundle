# Around a form

Payments, orders and the shop are parts of their own: they add to forms only through the interfaces below. Your code can do
the same. Implement one in a service of your app; with autoconfiguration on, that is all. Paths are below `Yiggle\Hive\`.

| Interface | For |
| --- | --- |
| `Form\Application\Validation\FormDefinitionCheckInterface` | Refuse to save a form that is set up wrong, with a sentence per problem. |
| `Form\Application\Publishing\PublishBlockerInterface` | Keep a form offline while visitors could not finish it, with the error at the setting that causes it. |
| `Submission\UserInterface\Flow\FlowPartsInterface` | Show a template of yours beside the form, before the last button or on the page after it. The places are the cases of `FlowPart`. |
| `Submission\Application\Availability\SubmissionItemsInterface` | Say which items a submission takes, so they are held for it. See [Availability](availability.md). |
| `Submission\Application\Admin\Inbox\InboxFilterInterface` | A chip above the submissions, such as *Not yet paid*. |
| `Submission\Application\Admin\Inbox\StillToDoInterface` | Keep submissions under *To do* while work on them is left, even when they are marked as handled. |
| `Submission\Application\Assisted\AssistedStartInterface` | Where an editor starts who fills in a form for somebody else, when that is not its first question. |
| `Notification\Application\Mail\Port\AdminDigestNoteInterface` | A line in the daily summary for the organisation. |
| `Notification\Application\Webhook\Port\OfferedWebhookEventsInterface` | Events of yours that editors can send to a webhook. |
| `Form\Application\Debug\DebugSectionInterface` | A part of `bin/console debug:hive`. |

## A chip in the inbox

```php
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\Application\Admin\Inbox\InboxFilterInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionListFilter;

final readonly class ComplaintsFilter implements InboxFilterInterface
{
    public function __construct(private ComplaintRepository $complaints)
    {
    }

    public function key(): string
    {
        return 'complaints';
    }

    public function label(): string
    {
        return 'app.inbox.complaints';
    }

    public function isOfferedFor(FormInterface $form): bool
    {
        return true;
    }

    public function filter(string $formUuid): SubmissionListFilter
    {
        return new SubmissionListFilter(uuids: $this->complaints->submissionsOf($formUuid));
    }
}
```

## What you can ask

These are for calling, not for implementing; a minor release may add methods to them.

| Interface | Gives |
| --- | --- |
| `Form\Application\Publishing\LiveFormsInterface` | A form as visitors get it. Read its questions with `getSteps()`. |
| `Submission\UserInterface\Flow\FormInProgressInterface` | The form a visitor is filling in now, what was typed and what it costs so far. |
| `Submission\Application\Receipt\SubmissionReceiptsInterface` | What a submission cost. |
| `Submission\Application\Entries\CountedEntriesInterface` | Everybody a submission counts, with name and choice: the rows of a repeatable group, or a number. |
| `Submission\Application\Availability\SubmissionHoldsInterface` | What is held for a submission: hold, confirm, release. |
| `Submission\Application\Capacity\CapacityGuardInterface` | One visitor at a time for the last place. |
| `Notification\Application\Mail\Port\SubmissionSenderInterface` | The name and address of who sent it. |
| `Notification\Application\Mail\Port\ConfirmationResenderInterface` | Sends the confirmation once more. |
| `Submission\UserInterface\Http\ExportDownloadInterface` | A list as an Excel sheet, or CSV where the server cannot write one. |
| `Form\Application\OptionSource\OptionSourcesInterface` | The choices of an [option source](option-sources.md). |
