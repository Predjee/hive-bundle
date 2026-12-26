<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Submission;

use Yiggle\Hive\Form\Domain\Condition\ConditionFieldReference;
use Yiggle\Hive\Form\Domain\Condition\ConditionOperator;
use Yiggle\Hive\Form\Domain\Condition\ConditionRule;
use Yiggle\Hive\Form\Domain\Condition\ConditionSet;
use Yiggle\Hive\Form\Domain\Mail\AdminMailMode;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Submission\Application\Export\SubmissionCsvExporter;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;

final class ContentBlockFunctionalTest extends FunctionalTestCase
{
    public function testBlockIsShownSanitizedAndLeavesNoData(): void
    {
        $hiveForm = $this->hiveForm();

        $crawler = $this->client->request('GET', '/_hive/form/content');
        $block = $crawler->filter('.hive-content-block');

        self::assertCount(1, $block);
        self::assertSame('Please read this', trim($block->filter('.hive-content-block-text strong')->text()));
        self::assertCount(0, $block->filter('script'));
        self::assertCount(0, $block->filter('input'));
        self::assertSame('Terms', trim($block->filter('.hive-content-block-title')->text()));

        $this->client->submit($crawler->filter('button[name$="[finish]"]')->form([
            'hive_flow[only][name]' => 'Ann',
        ]));

        $submission = $this->em->getRepository(Submission::class)->findAll()[0];
        self::assertSame([
            'only' => [
                'name' => 'Ann',
            ],
        ], $submission->getData());

        $exporter = self::getContainer()->get(SubmissionCsvExporter::class);
        self::assertInstanceOf(SubmissionCsvExporter::class, $exporter);
        self::assertNotContains('Terms', $exporter->buildHeaders($hiveForm));
    }

    public function testBlockCanBeConditional(): void
    {
        $this->hiveForm(new ConditionSet(rules: [new ConditionRule(new ConditionFieldReference('only', 'name'), ConditionOperator::IsFilled)]));

        $crawler = $this->client->request('GET', '/_hive/form/content');
        $block = $crawler->filter('.hive-content-block');

        self::assertSame('hidden', $block->attr('hidden'));
        self::assertNotNull($block->attr('data-hive-condition'));
    }

    public function testAFoldedBlockShowsItsHeadingAndOpensOnAClick(): void
    {
        $this->hiveForm(settings: [
            'folded' => true,
        ]);

        $folded = $this->client->request('GET', '/_hive/form/content')->filter('.hive-content-block > details');

        self::assertSame('Terms', trim($folded->filter('summary')->text()));
        self::assertStringContainsString('Please read this', $folded->filter('.hive-content-block-text')->text());
    }

    /**
     * @param array<string, mixed> $settings
     */
    private function hiveForm(?ConditionSet $blockRule = null, array $settings = []): Form
    {
        $this->client->disableReboot();
        $hiveForm = new Form('content');
        $hiveForm->rename('Content');
        $hiveForm->changeMailSettings($hiveForm->getMailSettings()->withAdminMail($hiveForm->getMailSettings()->adminMail()->withMode(AdminMailMode::None)));
        $hiveForm->changeMailSettings($hiveForm->getMailSettings()->withCustomerMail($hiveForm->getMailSettings()->customerMail()->withDisabled(true)));
        $step = new Step('only');
        $step->retitle('Only');
        $hiveForm->formSteps()->add($step);

        $name = new Field('name-field');
        $name->rename('name');
        $name->relabel('Name');
        $name->changeType('text');
        $nameLink = new StepField($step, $name);
        $nameLink->placeAt(0);
        $step->addStepField($nameLink);

        $block = new Field('terms-field');
        $block->rename('terms');
        $block->relabel('Terms');
        $block->changeType('content_block');
        $block->configure($settings + [
            'content' => '<p><strong>Please read this</strong></p><script>alert(1)</script>',
            'showLabel' => true,
        ]);
        $blockLink = new StepField($step, $block);
        $blockLink->placeAt(1);
        $blockLink->makeRequired(true);
        $blockLink->showWhen($blockRule);
        $step->addStepField($blockLink);

        $this->em->persist($name);
        $this->em->persist($block);
        $this->em->persist($hiveForm);
        $this->em->flush();

        return $hiveForm;
    }
}
