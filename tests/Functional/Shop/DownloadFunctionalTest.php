<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeRolesInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineProductFiles;
use Yiggle\Hive\Catalog\UserInterface\Http\SoldFilesStayClosed;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailWords;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Shared\Domain\Tax\SupplyKind;
use Yiggle\Hive\Shop\Application\Download\DownloadLink;
use Yiggle\Hive\Shop\Domain\Model\Terms;

/**
 * An e-book: only for who paid.
 */
final class DownloadFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    public function testWhoPaidDownloadsTheFiles(): void
    {
        $this->checkout();
        $this->client->request('POST', '/_hive/en/cart/add', [
            'product' => $this->book(),
            'item' => $this->book(),
            'units' => '1',
        ]);
        $this->client->followRedirect();
        $this->toCheckout();
        $this->customer();
        $this->order();
        $link = self::getContainer()->get('test.download_link');
        self::assertInstanceOf(DownloadLink::class, $link);
        self::assertNull($link->of($this->onlyOrder(), 'en'), 'Not before it is paid.');
        $this->pay('Paid');

        $words = self::getContainer()->get(MailWords::class);
        self::assertInstanceOf(MailWords::class, $words);
        $submission = $this->onlyOrder()->getSubmission();
        self::assertSame('<p>Thank you for your order. Your files are ready: download them below, as often as you like.</p>', $words->text($submission->getForm(), false, $submission));

        $path = $link->of($this->onlyOrder(), 'en');
        self::assertNotNull($path);
        while ($this->client->getResponse()->isRedirection()) {
            $this->client->followRedirect();
        }
        $button = $this->client->getCrawler()->filter('.hive-success-actions a')->first();
        self::assertSame('Download your files', trim($button->text()), 'Without waiting for the mail.');
        $this->client->request('GET', (string) $button->attr('href'));
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.hive-downloads', 'Baking bread');
        self::assertSelectorCount(2, '.hive-downloads__file');
        $this->client->clickLink('Download');
        self::assertResponseIsSuccessful();
        self::assertSame('file 11', $this->client->getInternalResponse()->getContent());
        self::assertResponseHeaderSame('Content-Disposition', 'attachment; filename="Br_ad 11.pdf"; filename*=utf-8\'\'Br%C3%A9ad%2011.pdf');

        $this->client->request('GET', (string) strtok($path, '?'));
        self::assertResponseStatusCodeSame(404);
    }

    public function testAFileThatWasRefundedIsNotDownloadedAnyMore(): void
    {
        $this->checkout();
        $this->fillCart(1);
        $this->client->request('POST', '/_hive/en/cart/add', [
            'product' => $this->book(),
            'item' => $this->book(),
            'units' => '1',
        ]);
        $this->client->followRedirect();
        $this->toCheckout();
        $this->customer();
        $this->order();
        $this->pay('Paid');
        $link = self::getContainer()->get('test.download_link');
        self::assertInstanceOf(DownloadLink::class, $link);
        self::assertNotNull($link->of($this->onlyOrder(), 'en'));

        $this->client->jsonRequest('POST', '/admin/api/hive/submissions/' . $this->onlyOrder()->getSubmission()->getUuid() . '/refund', [
            'quantities' => [0, 1],
            'idempotencyKey' => 'the-book',
        ]);
        self::assertResponseIsSuccessful((string) $this->client->getResponse()->getContent());
        self::assertNotSame(OrderState::Refunded, $this->onlyOrder()->getState());
        $link = self::getContainer()->get('test.download_link');
        self::assertInstanceOf(DownloadLink::class, $link);
        self::assertNull($link->of($this->onlyOrder(), 'en'));
    }

    public function testItsAddressInTheMediaLibraryIsClosed(): void
    {
        $this->book();
        $listener = new SoldFilesStayClosed(new DoctrineProductFiles($this->em));
        $asked = fn (int $id, string $route): ControllerEvent => new ControllerEvent(self::createStub(HttpKernelInterface::class), static fn (): null => null, new Request(attributes: [
            '_route' => $route,
            'id' => (string) $id,
        ]), HttpKernelInterface::MAIN_REQUEST);
        $listener->close($asked(10, 'sulu_media.website.media.download'));
        $listener->close($asked(11, 'sulu_media.website.media.download_admin'));

        $this->expectException(NotFoundHttpException::class);
        $listener->close($asked(11, 'sulu_media.website.media.download'));
    }

    public function testAPictureOfItIsClosedToo(): void
    {
        $this->book();
        $listener = new SoldFilesStayClosed(new DoctrineProductFiles($this->em));
        $asked = static function (string $path): ControllerEvent {
            $request = Request::create($path);
            $request->attributes->set('_route', 'sulu_media.website.image.proxy');

            return new ControllerEvent(self::createStub(HttpKernelInterface::class), static fn (): null => null, $request, HttpKernelInterface::MAIN_REQUEST);
        };
        $listener->close($asked('/uploads/media/1920x/10/10-free.jpg?v=1-0'));
        $listener->close($asked('/uploads/media/sulu-400x400/11/11-sold.jpg?v=1-0'));

        $this->expectException(NotFoundHttpException::class);
        $listener->close($asked('/uploads/media/1920x/11/11-sold.jpg?v=1-0'));
    }

    private ?string $bookId = null;

    private function book(): string
    {
        if ($this->bookId !== null) {
            return $this->bookId;
        }
        $file = $this->dispatch($this->createAttribute([
            'label' => 'File',
            'type' => 'media',
        ], 'en'));
        self::assertInstanceOf(Attribute::class, $file);
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'E-book',
            'attributes' => [[
                'attribute' => $file->getId(),
            ]],
        ]), 'en', ProductTypeRolesInput::with(AttributeRole::Download, $file->getId())));
        self::assertInstanceOf(ProductType::class, $type);
        $book = $this->dispatch(new CreateProductMessage($type->getId(), ProductChange::of([
            'sku' => 'BREAD',
            'values' => [
                'name' => 'Baking bread',
            ],
        ], 'en')));
        self::assertInstanceOf(Product::class, $book);
        // The media library is Sulu's, which is not in this kernel, so its files cannot be chosen.
        foreach ([11, 12, 999] as $position => $media) {
            $this->em->getConnection()->insert('hive_catalog_values', [
                'owner_id' => $book->getId(),
                'product_id' => $book->getId(),
                'attribute_id' => $file->getId(),
                'locale' => '',
                'part' => 'value',
                'position' => $position,
                'reference_kind' => 'media',
                'reference_id' => (string) $media,
            ]);
        }
        $terms = new Terms($book->getId(), $book->getId());
        $terms->supply(SupplyKind::Digital);
        $this->em->persist($terms);
        $this->price($book->getId(), 900);

        return $this->bookId = $book->getId();
    }
}
