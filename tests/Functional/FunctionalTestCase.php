<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Tests\Kernel\MinimalTestKernel;
use Yiggle\Hive\Tests\Support\Shared\RecordingLogger;
use Yiggle\Hive\Tests\Support\Translation\StrictTranslator;

abstract class FunctionalTestCase extends WebTestCase
{
    protected EntityManagerInterface $em;

    protected KernelBrowser $client;

    /**
     * @var list<string>
     */
    private array $expectedErrors = [];

    protected function setUp(): void
    {
        self::ensureKernelShutdown();
        parent::setUp();
        RecordingLogger::forget();
        StrictTranslator::forget();

        $this->client = static::createClient();

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get('doctrine.orm.entity_manager');
        $this->em = $em;

        $this->createSchema();
    }

    #[\Override]
    protected function assertPostConditions(): void
    {
        self::assertSame([], StrictTranslator::missing(), 'Translations missing; add them to translations/*.en.yaml and *.nl.yaml.');
        $logged = RecordingLogger::errors();
        self::assertCount(\count($this->expectedErrors), $logged, 'Logged errors: ' . implode(' | ', $logged));
        foreach ($this->expectedErrors as $i => $pattern) {
            self::assertMatchesRegularExpression($pattern, $logged[$i]);
        }
    }

    /**
     * The admin's answer to input it refused: the property and the message, in English, of the first problem.
     */
    protected static function assertInvalid(string $property, string $messageKey): void
    {
        $client = static::getClient();
        \assert($client instanceof KernelBrowser);
        $body = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        $translator = static::getContainer()->get('translator');
        \assert($translator instanceof TranslatorInterface);

        self::assertIsArray($body);
        self::assertSame($property, $body['property'] ?? null);
        self::assertSame($translator->trans($messageKey, [], 'admin', 'en'), $body['message'] ?? null);
        self::assertSame($body['message'], $body['errors'][0]['message'] ?? null);
    }

    protected function tearDown(): void
    {
        // A test skipped in setUp() never reaches the entity manager.
        if (isset($this->em)) {
            $this->em->close();
        }
        parent::tearDown();
        static::ensureKernelShutdown();

        while (true) {
            $handler = set_exception_handler(null);
            restore_exception_handler();
            if ($handler === null) {
                break;
            }
            restore_exception_handler();
        }
    }

    /**
     * Without this call, any logged error fails the test.
     */
    protected function expectLoggedErrors(string ...$patterns): void
    {
        $this->expectedErrors = array_values($patterns);
    }

    #[\Override]
    protected static function getKernelClass(): string
    {
        return MinimalTestKernel::class;
    }

    protected function createSchema(): void
    {
        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $tool = new SchemaTool($this->em);
        $tool->dropSchema($metadata);
        $tool->createSchema($metadata);
    }
}
