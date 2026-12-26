<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Payment\Domain\Model\FormPaymentSettings;
use Yiggle\Hive\Shop\Domain\Repository\ShopFormsInterface;

/**
 * @internal
 */
final readonly class DoctrineShopForms implements ShopFormsInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        #[Autowire(param: 'kernel.default_locale')]
        private string $defaultLocale,
    ) {
    }

    #[\Override]
    public function idFor(string $kind, string $locale): ?string
    {
        $forms = $this->online($kind);
        $inLocale = array_filter($forms, fn (array $form): bool => ($form['locale'] ?? $this->defaultLocale) === $locale);

        return array_key_first($inLocale) ?? array_key_first($forms);
    }

    #[\Override]
    public function online(string $kind): array
    {
        /** @var list<array{id: string, title: string, locale: ?string, currency: ?string}> $rows */
        $rows = $this->em->createQueryBuilder()
            ->select('form.uuid AS id', 'form.title AS title', 'form.submissionSettings.locale AS locale', 'payment.settings.currency AS currency')
            ->from(FormInterface::class, 'form')
            ->leftJoin(FormPaymentSettings::class, 'payment', 'WITH', 'payment.form = form')
            ->where('form.kind = :kind')
            ->andWhere('form.published = true')
            ->andWhere('form.trashedAt IS NULL')
            ->orderBy('form.uuid')
            ->setParameter('kind', $kind)
            ->getQuery()
            ->getArrayResult();
        $forms = [];
        foreach ($rows as ['id' => $id, 'title' => $title, 'locale' => $locale, 'currency' => $currency]) {
            $forms[$id] = [
                'title' => $title,
                'locale' => $locale,
                'currency' => $currency,
            ];
        }

        return $forms;
    }
}
