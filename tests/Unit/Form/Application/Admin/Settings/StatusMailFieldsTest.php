<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Form\Application\Admin\Settings;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Application\Admin\Settings\StatusMailFields;
use Yiggle\Hive\Form\Application\Validation\InvalidFormDefinition;
use Yiggle\Hive\Form\Domain\Mail\StatusMail;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Payment\Domain\Mail\StatusMailType;

final class StatusMailFieldsTest extends TestCase
{
    public function testWhatIsWrittenIsReadBackAndEmptyWordsAreTheStandardOnes(): void
    {
        $form = new Form('form');
        $fields = new StatusMailFields(StatusMailType::PaymentReminder, 'reminder');
        $fields->write($form, [
            'reminderEnabled' => true,
            'reminderAfterHours' => 48,
            'reminderSubject' => ' ',
            'reminderText' => '<p>Pay</p>',
        ]);

        self::assertEquals(new StatusMail(true, null, '<p>Pay</p>', 48), $form->getMailSettings()->getStatusMail(StatusMailType::PaymentReminder));
        self::assertSame(StatusMailFields::payloadKeys('reminder'), array_keys($fields->read($form)));

        $fields->write($form, [
            'reminderText' => '<p></p>',
        ]);
        self::assertEquals(new StatusMail(true, null, null, 48), $form->getMailSettings()->getStatusMail(StatusMailType::PaymentReminder), 'A missing switch and delay stay.');
    }

    public function testADelayThatCannotBeIsRefused(): void
    {
        $this->expectException(InvalidFormDefinition::class);

        new StatusMailFields(StatusMailType::PaymentReminder, 'reminder')->write(new Form('form'), [
            'reminderAfterHours' => 0,
        ]);
    }
}
