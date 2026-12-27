<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shared;

use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use Yiggle\Hive\Tests\Kernel\MinimalTestKernel;

final class SiteLayoutFunctionalTest extends KernelTestCase
{
    #[\Override]
    protected static function getKernelClass(): string
    {
        return MinimalTestKernel::class;
    }

    #[TestWith(['<header>Site</header>{% block content %}{% endblock %}'])]
    #[TestWith(['<header>Site</header>{% block body %}{% endblock %}'])]
    #[TestWith(['<header>Site</header>{% block body %}<p>{% block content %}{% endblock %}</p>{% endblock %}'])]
    public function testAPageShowsOnceInTheLayoutOfTheSite(string $layout): void
    {
        $twig = self::getContainer()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);
        $frame = $twig->getLoader()->getSourceContext('@YiggleHive/shared/pages/_layout.html.twig')->getCode();
        $twig->setLoader(new ChainLoader([new ArrayLoader([
            'site.html.twig' => $layout,
            'frame.html.twig' => str_replace('hive_page_template()', "'site.html.twig'", $frame),
            'page.html.twig' => "{% extends 'frame.html.twig' %}{% block body %}The cart{% endblock %}",
        ]), $twig->getLoader()]));

        self::assertSame('<header>Site</header>The cart', trim($twig->render('page.html.twig')));
    }
}
