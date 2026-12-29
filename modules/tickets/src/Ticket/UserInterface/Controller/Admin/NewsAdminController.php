<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Ticket\Application\Admin\Message\TellAgain;
use Yiggle\Hive\Ticket\Application\Admin\Message\WriteNews;
use Yiggle\Hive\Ticket\Application\Admin\NewsInput;
use Yiggle\Hive\Ticket\Application\Admin\NewsRightsInterface;
use Yiggle\Hive\Ticket\Application\Admin\NewsView;
use Yiggle\Hive\Ticket\Application\Admin\TicketAdminKeys;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\News;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Repository\NewsRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * Telling everybody with a ticket something, also that it is called off.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(TicketAdminKeys::EVENTS_CONTEXT, PermissionTypes::EDIT)]
final readonly class NewsAdminController
{
    private const string PATH = '/admin/api/hive/ticket-events/{id}/news';

    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private NewsRepositoryInterface $news,
        private NewsView $view,
        private NewsRightsInterface $rights,
        private AdminCommands $commands,
        #[Autowire(param: 'yiggle_hive.currency')]
        private string $currency,
    ) {
    }

    #[Route(self::PATH, name: 'hive_ticket_news', methods: ['GET'])]
    public function show(string $id, Request $request): JsonResponse
    {
        return $this->answer($this->occasion($id), $request);
    }

    /**
     * Whom it is for, with `?kind=` or `?time=`: before somebody sends it.
     */
    #[Route(self::PATH . '/reach', name: 'hive_ticket_news_reach', methods: ['GET'])]
    public function reach(string $id, Request $request): JsonResponse
    {
        $occasion = $this->occasion($id);
        $kind = $request->query->getString('kind');
        $time = $request->query->getString('time');

        return new JsonResponse($this->news->reach(
            $occasion,
            $kind === '' ? null : $occasion->kind($kind) ?? throw new TicketNotFound(),
            $time === '' ? null : $this->occasions->slot($time) ?? throw new TicketNotFound(),
        ));
    }

    /**
     * `{subject, text, kind, time, callsOff, givesBack}`
     */
    #[Route(self::PATH, name: 'hive_ticket_news_write', methods: ['POST'])]
    public function write(string $id, Request $request): JsonResponse
    {
        $input = NewsInput::of($request->toArray());
        if (($input->callsOff && ! $this->rights->mayCallOff()) || ($input->givesBack && ! $this->rights->mayGiveBack())) {
            throw new AccessDeniedHttpException();
        }
        $this->commands->write(new WriteNews($id, $input), News::class);

        return $this->answer($this->occasion($id), $request, Response::HTTP_CREATED);
    }

    /**
     * Those who did not hear it, and money that did not go back.
     */
    #[Route(self::PATH . '/{news}/again', name: 'hive_ticket_news_again', methods: ['POST'])]
    public function again(string $id, string $news, Request $request): JsonResponse
    {
        if ($this->news->find($news)?->givesBack() === true && ! $this->rights->mayGiveBack()) {
            throw new AccessDeniedHttpException();
        }
        $this->commands->write(new TellAgain($news), News::class);

        return $this->answer($this->occasion($id), $request);
    }

    private function occasion(string $id): Occasion
    {
        return $this->occasions->find($id) ?? throw new TicketNotFound();
    }

    private function answer(Occasion $occasion, Request $request, int $status = Response::HTTP_OK): JsonResponse
    {
        return new JsonResponse([
            'title' => $occasion->getTitle(),
            'currency' => Currency::of($this->currency)->code,
            'calledOff' => $occasion->isCalledOff(),
            'usesTimes' => $occasion->usesTimes(),
            'kinds' => array_map(static fn (Kind $kind): array => [
                'id' => $kind->getId(),
                'name' => $kind->getName(),
            ], $occasion->getKinds()),
            'mayCallOff' => $this->rights->mayCallOff(),
            'mayGiveBack' => $this->rights->mayGiveBack(),
            'news' => $this->view->of($occasion, $request->getLocale()),
        ], $status);
    }
}
