<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin;

use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;

/**
 * A form the editor has the permission on.
 *
 * @api
 */
final readonly class GrantedForms
{
    /**
     * @internal autowire it
     */
    public function __construct(
        private FormRepositoryInterface $forms,
        private FormAccessInterface $access,
    ) {
    }

    /**
     * @throws AccessDeniedException
     * @throws FormNotFound
     */
    public function get(string $id, string $securityContext, string $permission): FormInterface
    {
        $this->require($id, $securityContext, $permission);

        return $this->forms->findByUuid($id) ?? throw FormNotFound::withUuid($id);
    }

    /**
     * @throws AccessDeniedException
     */
    public function require(string $id, string $securityContext, string $permission): void
    {
        $this->access->isGranted($id, $securityContext, $permission) || throw new AccessDeniedException();
    }
}
