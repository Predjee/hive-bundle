<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Template;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shared\Infrastructure\Template\TemplateSource;

final class TemplateSourceTest extends TestCase
{
    public function testBlocksAreFoundNestedShortAndNotInComments(): void
    {
        $source = TemplateSource::of("{# {% block quoted %} #}{% block live 'true' %}{%- block outer -%}a{% block inner %}b{% endblock inner %}c{%- endblock %}");

        self::assertSame([
            'live' => "{{ 'true' }}",
            'outer' => 'a{% block inner %}b{% endblock inner %}c',
            'inner' => 'b',
        ], $source->blocks);
    }

    public function testAMarkFollowsTheCodeAndNotItsLayout(): void
    {
        $mark = TemplateSource::of('{% block a %}<p>  one</p>{% endblock %}')->mark('a');

        self::assertSame($mark, TemplateSource::of("{% block a %}\n<p> one</p>\n{% endblock %}")->mark('a'));
        self::assertNotSame($mark, TemplateSource::of('{% block a %}<p>two</p>{% endblock %}')->mark('a'));
        self::assertNull(TemplateSource::of('')->mark('a'));
    }
}
