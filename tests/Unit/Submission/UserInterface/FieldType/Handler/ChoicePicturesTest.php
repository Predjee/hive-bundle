<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Submission\UserInterface\FieldType\Handler;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\IdentityTranslator;
use Yiggle\Hive\Form\Application\Media\MediaUrlResolverInterface;
use Yiggle\Hive\Submission\UserInterface\FieldType\Handler\ChoiceWithPriceFieldTypeHandler;

final class ChoicePicturesTest extends TestCase
{
    #[TestWith(['radio', '/media/4.jpg'])]
    #[TestWith(['select', null])]
    public function testAPictureOfAnOptionShowsWhereAllAreInView(string $presentation, ?string $picture): void
    {
        $media = new class() implements MediaUrlResolverInterface {
            #[\Override]
            public function resolve(int $mediaId, string $locale): string
            {
                return \sprintf('/media/%d.jpg', $mediaId);
            }
        };
        $options = new ChoiceWithPriceFieldTypeHandler(new IdentityTranslator(), $media)->buildSymfonyOptions([
            'presentation' => $presentation,
            'options' => [[
                'label' => 'Oak',
                'value' => 'oak',
                'image' => [
                    'id' => 4,
                ],
            ], [
                'label' => 'Pine',
                'value' => 'pine',
            ]],
        ]);
        $attributes = $options['choice_attr'];
        self::assertIsCallable($attributes);

        self::assertSame($picture === null ? [] : [
            ChoiceWithPriceFieldTypeHandler::IMAGE => $picture,
        ], $attributes('oak'));
        self::assertSame([], $attributes('pine'));
    }
}
