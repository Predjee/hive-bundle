<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Check;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\RequestContext;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;

/**
 * Mails leave from the queue, where no request says what the site is called. A new site still says `http://localhost`.
 *
 * @internal
 */
final readonly class SiteAddressCheck implements SetupCheckInterface
{
    private const string LABEL = 'Address of the site';

    public function __construct(
        #[Autowire(param: 'router.request_context.base_url')]
        private string $defaultUri,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        $context = RequestContext::fromUri($this->defaultUri);

        return [$context->getHost() === 'localhost' && \in_array($context->getHttpPort(), [80, 443], true)
            ? CheckResult::warning(self::LABEL, 'Links in mails, such as the one to log in, go to http://localhost. Set DEFAULT_URI in .env.local to the address of your site, or framework.router.default_uri.')
            : CheckResult::ok(self::LABEL, 'Links in mails go to ' . $this->defaultUri . '.')];
    }
}
