<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Infrastructure\Recommand;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;
use Yiggle\Hive\Invoicing\Application\EInvoice\Peppol\PeppolDocumentType;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryFailed;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryStatus;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceIdentifier;
use Yiggle\Hive\Invoicing\Infrastructure\Recommand\RecommandAccessPoint;
use Yiggle\Hive\Invoicing\Infrastructure\Recommand\RecommandClient;
use Yiggle\Hive\Invoicing\Infrastructure\Recommand\RecommandSettings;

final class RecommandAccessPointTest extends TestCase
{
    public function testAParticipantReceivesOnlyTheDocumentTypesItRegistered(): void
    {
        $supported = new JsonMockResponse([
            'success' => true,
            'isValid' => true,
            'supportedDocuments' => [[
                'docTypeId' => 'busdox-docid-qns::' . PeppolDocumentType::Invoice->identifier(),
                'name' => 'Invoice',
            ]],
        ]);
        $requests = [];
        $accessPoint = $this->accessPoint(static function (string $method, string $url, array $options) use (&$requests, $supported): MockResponse {
            $requests[] = [$method, $url, $options['body'] ?? null];

            return $supported;
        });
        $participant = EInvoiceIdentifier::of('0208', '0455566636');

        self::assertTrue($accessPoint->receives($participant, PeppolDocumentType::Invoice));
        self::assertSame(['POST', 'https://recommand.test/api/v1/verify', '{"peppolAddress":"0208:0455566636"}'], $requests[0]);
        self::assertFalse($this->accessPoint(new JsonMockResponse([
            'success' => true,
            'isValid' => false,
        ]))->receives($participant, PeppolDocumentType::Invoice));
    }

    public function testASentDocumentIsKeptByRecommandsIdAndSentOnceByItsKey(): void
    {
        $headers = [];
        $accessPoint = $this->accessPoint(static function (string $method, string $url, array $options) use (&$headers): MockResponse {
            $headers = $options['normalized_headers'];
            self::assertSame('https://recommand.test/api/v1/c_1/send', $url);

            return new JsonMockResponse([
                'success' => true,
                'id' => 'doc_1',
                'sentOverPeppol' => true,
                'deliveryStatus' => 'pending',
            ]);
        });

        $receipt = $accessPoint->send('<Invoice/>', EInvoiceIdentifier::of('0106', '30123456'), 'invoice-42');

        self::assertSame('doc_1', $receipt->messageId);
        self::assertSame(EInvoiceDeliveryStatus::Sent, $receipt->status);
        self::assertSame(['Idempotency-Key: invoice-42'], $headers['idempotency-key']);
        self::assertStringStartsWith('Authorization: Basic ', $headers['authorization'][0]);
    }

    public function testARefusalIsPermanentAndAServerErrorTemporary(): void
    {
        $recipient = EInvoiceIdentifier::of('0106', '30123456');
        foreach ([[400, false], [503, true]] as [$status, $temporary]) {
            try {
                $this->accessPoint(new JsonMockResponse([
                    'success' => false,
                    'errors' => 'no',
                ], [
                    'http_code' => $status,
                ]))->send('<Invoice/>', $recipient, 'key');
                self::fail('Expected a failure.');
            } catch (EInvoiceDeliveryFailed $failure) {
                self::assertSame($temporary, $failure->isTemporary());
            }
        }
    }

    public function testOnlyASignedWebhookAboutAPeppolDeliveryIsTrusted(): void
    {
        $body = (string) json_encode([
            'eventType' => 'document.delivery_status_changed',
            'documentId' => 'doc_1',
            'channel' => 'peppol',
            'status' => 'failed',
            'failure' => [
                'category' => 'recipient_not_found',
                'message' => 'Not on Peppol',
            ],
        ]);
        $signature = 'sha256=' . hash_hmac('sha256', $body, 'whsec');
        $accessPoint = $this->accessPoint(new JsonMockResponse([]));

        $update = $accessPoint->webhook($body, [
            'x-signature' => $signature,
        ]);

        self::assertSame('doc_1', $update?->messageId);
        self::assertSame(EInvoiceDeliveryStatus::NotReached, $update->status);
        self::assertSame('Not on Peppol', $update->detail);
        self::assertNull($accessPoint->webhook($body, [
            'x-signature' => 'sha256=forged',
        ]));
        self::assertNull($accessPoint->webhook($body, []));
    }

    public function testTheSetupCheckNamesMissingKeysAndAnUnverifiedCompany(): void
    {
        $unconfigured = new RecommandAccessPoint(new RecommandClient(new MockHttpClient(), $this->settings(apiKey: '')), $this->settings(apiKey: ''));
        self::assertStringContainsString('api_key', $unconfigured->setupProblems()[0]);

        $unverified = $this->accessPoint(new JsonMockResponse([
            'success' => true,
            'company' => [
                'id' => 'c_1',
                'isVerified' => false,
            ],
        ]));
        self::assertStringContainsString('not verified', $unverified->setupProblems()[0]);
        self::assertSame([], $this->accessPoint(new JsonMockResponse([
            'success' => true,
            'company' => [
                'id' => 'c_1',
                'isVerified' => true,
            ],
        ]))->setupProblems());
    }

    public function testTheKeysNeverGoOverPlainHttp(): void
    {
        $http = new MockHttpClient(new JsonMockResponse([
            'document' => [
                'deliveryStatus' => 'delivered',
            ],
        ]));
        $settings = new RecommandSettings('http://recommand.test/', 'key', 'secret', 'c_1', 'whsec');
        $accessPoint = new RecommandAccessPoint(new RecommandClient($http, $settings), $settings);

        try {
            $accessPoint->status('doc_1');
            self::fail('A request over plain HTTP was sent.');
        } catch (EInvoiceDeliveryFailed $failure) {
            self::assertFalse($failure->isTemporary());
        }
        self::assertSame(0, $http->getRequestsCount());
        self::assertStringContainsString('https://', $accessPoint->setupProblems()[0] ?? '');
    }

    /**
     * @param MockResponse|callable(string, string, array<string, mixed>): MockResponse $response
     */
    private function accessPoint(MockResponse|callable $response): RecommandAccessPoint
    {
        $settings = $this->settings();

        return new RecommandAccessPoint(new RecommandClient(new MockHttpClient($response), $settings), $settings);
    }

    private function settings(string $apiKey = 'key'): RecommandSettings
    {
        return new RecommandSettings('https://recommand.test/', $apiKey, 'secret', 'c_1', 'whsec');
    }
}
