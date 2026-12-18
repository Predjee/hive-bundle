<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\ArrayNode;
use Symfony\Component\Config\Definition\BaseNode;
use Symfony\Component\Config\Definition\NodeInterface;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\Config\Definition\PrototypedArrayNode;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ConfigurationExtensionInterface;
use Yiggle\Hive\YiggleHiveBundle;

/**
 * The configuration tree is the first documentation a host reads (config:dump-reference, config/reference.php).
 */
final class ConfigurationTest extends TestCase
{
    public function testEveryOptionIsDocumented(): void
    {
        $undocumented = [];
        $this->collectUndocumented($this->tree(), $undocumented);

        self::assertSame([], $undocumented, 'Add an info() to these options in config/definition.php.');
    }

    public function testEnableSuluDefaultsToAutomaticDetection(): void
    {
        self::assertNull($this->process([])['enable_sulu']);
    }

    /**
     * @param list<string> $undocumented
     */
    private function collectUndocumented(NodeInterface $node, array &$undocumented): void
    {
        if ($node instanceof BaseNode && $node->getInfo() === null && ! $this->isGroup($node)) {
            $undocumented[] = $node->getPath();
        }

        if ($node instanceof PrototypedArrayNode) {
            return;
        }

        if ($node instanceof ArrayNode) {
            foreach ($node->getChildren() as $child) {
                $this->collectUndocumented($child, $undocumented);
            }
        }
    }

    /**
     * Groups whose children explain them (notifiers.email, payment.mollie) need no info of their own.
     */
    private function isGroup(BaseNode $node): bool
    {
        return $node instanceof ArrayNode && ! $node instanceof PrototypedArrayNode && $node->getChildren() !== [];
    }

    /**
     * @param array<string, mixed> $config
     *
     * @return array<string, mixed>
     */
    private function process(array $config): array
    {
        return new Processor()->process($this->tree(), [$config]);
    }

    private function tree(): NodeInterface
    {
        $builder = new ContainerBuilder();
        $builder->setParameter('kernel.project_dir', sys_get_temp_dir());
        $extension = new YiggleHiveBundle()->getContainerExtension();
        self::assertInstanceOf(ConfigurationExtensionInterface::class, $extension);
        $configuration = $extension->getConfiguration([], $builder);
        self::assertNotNull($configuration);

        return $configuration->getConfigTreeBuilder()->buildTree();
    }
}
