<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Shop\Application\Customer\KeptForBuyerInterface;
use Yiggle\Hive\Shop\Application\Review\ReviewLink;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Shop\Domain\Model\Fulfilment;
use Yiggle\Hive\Shop\Domain\Model\Review;
use Yiggle\Hive\Shop\Domain\Model\Withdrawal;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;

/**
 * Bought here, liked it, said so.
 */
final class ReviewFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    private const string API = '/admin/api/hive/shop/reviews';

    public function testWhoBoughtItReviewsItAndTheShopShowsIt(): void
    {
        $url = $this->reviewUrl();
        $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();
        self::assertInputValueSame('name', 'Jan B.');
        $form = $this->client->getCrawler()->selectButton('Send my review')->form();
        $this->client->request('POST', $url, [
            'text' => 'Fits well',
        ] + $form->getPhpValues());
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[role=alert]', 'Choose how many stars');
        self::assertSelectorTextContains('textarea', 'Fits well');

        $this->client->submitForm('Send my review', [
            'stars' => '4',
        ]);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.hive-shop-notice', 'Thank you');
        $this->open();
        self::assertSelectorNotExists('.hive-reviews', 'The shop reads it first.');

        $row = $this->json('GET', self::API)['_embedded']['hive_shop_reviews'][0];
        self::assertSame(['★★★★☆ Classic', 'Waits for you'], [$row['label'], $row['badges'][0]['text']]);
        self::assertSame('waiting', $this->json('GET', self::API . '/' . $row['id'])['state'], 'Showing it is a decision, so there is something to save.');
        $this->json('PUT', self::API . '/' . $row['id'], [
            'state' => 'shown',
            'answer' => 'Thanks Jan!',
        ]);
        $this->open();
        self::assertSelectorTextContains('a.hive-rating', '★★★★☆');
        self::assertSelectorTextContains('.hive-reviews', '4 out of 5 stars, 1 review');
        self::assertSelectorTextContains('.hive-review', 'Fits well');
        self::assertSelectorTextContains('.hive-review__answer', 'Thanks Jan!');
        self::assertStringContainsString('"aggregateRating":{"@type":"AggregateRating","ratingValue":4', (string) $this->client->getResponse()->getContent());

        $this->json('PUT', self::API . '/' . $row['id'], [
            'state' => 'hidden',
        ]);
        $this->open();
        self::assertSelectorNotExists('.hive-reviews');
        $this->client->jsonRequest('DELETE', self::API . '/' . $row['id']);
        self::assertResponseStatusCodeSame(204);
        self::assertSame([], $this->json('GET', self::API)['_embedded']['hive_shop_reviews']);
    }

    public function testNobodyReviewsWithoutTheLinkOrBeforeTheyHaveIt(): void
    {
        $url = $this->reviewUrl();
        $this->expectLoggedErrors();
        $this->client->request('GET', (string) preg_replace('/hive_sig=[^&]+/', 'hive_sig=x', $url));
        self::assertResponseStatusCodeSame(404);
        self::assertSelectorTextContains('.hive-catalog-empty', 'nothing to write about');

        $fulfilment = $this->em->getRepository(Fulfilment::class)->findAll()[0];
        $fulfilment->moveTo(FulfilmentState::Open, new \DateTimeImmutable());
        $this->em->flush();
        $this->client->request('POST', $url, [
            'product' => $this->shirt->getId(),
            'stars' => '5',
        ]);
        self::assertResponseStatusCodeSame(404);
        self::assertSame(0, $this->em->getRepository(Review::class)->count([]));
    }

    public function testNobodyIsAskedAboutWhatWentBack(): void
    {
        $this->reviewUrl();
        self::assertSame(1, $this->toAsk());

        $order = $this->onlyOrder();
        $withdrawal = new Withdrawal($order->getSubmission(), $order);
        $this->em->persist($withdrawal);
        $this->em->flush();
        self::assertSame(0, $this->toAsk());

        $this->em->remove($withdrawal);
        $this->em->flush();
        self::assertSame(1, $this->toAsk());
        $this->em->createQuery('UPDATE ' . Order::class . ' o SET o.lifecycle.state = :state')->execute([
            'state' => OrderState::PartiallyRefunded->value,
        ]);
        self::assertSame(0, $this->toAsk());
    }

    private function toAsk(): int
    {
        $fulfilments = self::getContainer()->get('test.fulfilments');
        self::assertInstanceOf(FulfilmentRepositoryInterface::class, $fulfilments);

        return \count($fulfilments->toReview(new \DateTimeImmutable('-1 day'), new \DateTimeImmutable('+1 day')));
    }

    public function testAnErasedCustomerLeavesTheirOpinionWithoutAName(): void
    {
        $url = $this->reviewUrl();
        $this->client->request('GET', $url);
        $this->client->submitForm('Send my review', [
            'stars' => '5',
        ]);
        $kept = self::getContainer()->get(KeptForBuyerInterface::class);
        self::assertInstanceOf(KeptForBuyerInterface::class, $kept);
        self::assertSame('5', $kept->export([], ['Jan@example.test'])['reviews'][0]['stars'] ?? null);
        $kept->erase([], ['Jan@example.test']);
        $this->em->clear();
        $review = $this->em->getRepository(Review::class)->findAll()[0];
        self::assertSame([5, null, null], [$review->getStars(), $review->getAuthor()->name, $review->getAuthor()->email]);
    }

    /**
     * Of an order that was paid and sent.
     */
    private function reviewUrl(): string
    {
        $this->checkout();
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer();
        $this->order();
        $this->pay('Paid');
        $fulfilment = $this->em->getRepository(Fulfilment::class)->findAll()[0];
        $fulfilment->moveTo(FulfilmentState::Sent, new \DateTimeImmutable());
        $this->em->flush();
        $link = self::getContainer()->get(ReviewLink::class);
        self::assertInstanceOf(ReviewLink::class, $link);

        return $link->path($this->onlyOrder()->getSubmission()->getUuid(), 'en');
    }

    /**
     * @param array<string, mixed> $data
     */
    private function json(string $method, string $url, array $data = []): mixed
    {
        $this->client->jsonRequest($method, $url, $data);
        self::assertResponseIsSuccessful((string) $this->client->getResponse()->getContent());

        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
