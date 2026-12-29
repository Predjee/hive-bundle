<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Form\Application\Publishing\LiveForm;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Application\Session\SubmissionFlowSession;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;
use Yiggle\Hive\Shared\UserInterface\Http\SameSite;
use Yiggle\Hive\Submission\Application\Later\AnswersForLater;
use Yiggle\Hive\Submission\Application\Later\LaterMailerInterface;
use Yiggle\Hive\Submission\UserInterface\Flow\AnswersSoFar;
use Yiggle\Hive\Submission\UserInterface\Flow\FlowReturnUrl;
use Yiggle\Hive\Submission\UserInterface\Security\LaterGuard;

/**
 * Stop halfway, and go on with the link in a mail.
 *
 * @internal
 */
#[Cache(public: false, noStore: true)]
final class ContinueLaterController extends AbstractController
{
    public const string EMAIL = 'hive_later_email';

    private const int MAX_EMAIL_LENGTH = 254;

    public function __construct(
        private readonly LiveForm $forms,
        private readonly AnswersSoFar $soFar,
        private readonly AnswersForLater $later,
        private readonly LaterMailerInterface $mailer,
        private readonly LaterGuard $guard,
        private readonly FlowReturnUrl $returnUrl,
    ) {
    }

    /**
     * The button of the form itself, so what was just typed comes along.
     */
    #[Route('/_hive/form/{id}/later', name: 'hive_form_later', methods: ['POST'])]
    public function keep(Request $request, string $id): Response
    {
        SameSite::require($request);
        $form = $this->form($id);
        $email = trim($request->request->getString(self::EMAIL));
        $answers = $this->soFar->keep($request, $form);
        if (\strlen($email) > self::MAX_EMAIL_LENGTH || filter_var($email, \FILTER_VALIDATE_EMAIL) === false) {
            return $this->answer($form, 'invalid', $email, Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (! $this->guard->allows($request, $email)) {
            return $this->answer($form, 'busy', $email, Response::HTTP_TOO_MANY_REQUESTS);
        }
        $this->mailer->send($email, $form, $this->returnUrl->inMail($request, $this->generateUrl('hive_form_continue', [
            'id' => $id,
            'key' => $this->later->keep($form, $answers, $this->pageOf($request, $id)),
            '_locale' => $request->getLocale(),
        ])), $request->getLocale());

        return $this->answer($form, 'sent', $email, Response::HTTP_OK);
    }

    /**
     * Puts the answers back where they were, and shows the page the form was on. The link can be opened again until it is too old.
     */
    #[Route('/_hive/{_locale}/continue/{id}/{key}', name: 'hive_form_continue', requirements: [
        '_locale' => PageRoute::LOCALE,
        'key' => '[0-9a-f]{64}',
    ], methods: ['GET'])]
    // In mails that were sent before.
    #[Route('/_hive/form/{id}/continue/{key}', name: 'hive_form_continue_before', requirements: [
        'key' => '[0-9a-f]{64}',
    ], methods: ['GET'])]
    public function continue(Request $request, string $id, string $key): Response
    {
        $form = $this->form($id);
        $kept = $this->later->open($form, $key);
        if ($kept === null) {
            $response = $this->render('@YiggleHive/submission/pages/later_expired.html.twig', [
                'formUrl' => $this->formUrl($request, $id),
            ], new Response(null, Response::HTTP_GONE));
        } else {
            $request->getSession()->set(SubmissionFlowSession::answersKey($id), $kept['answers']);
            $response = $this->redirect($kept['page'] ?? $this->formUrl($request, $id));
        }
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }

    private function answer(FormInterface $form, string $result, string $email, int $status): Response
    {
        return $this->render('@YiggleHive/submission/pages/later.html.twig', [
            'hiveForm' => $form,
            'formId' => $form->getUuid(),
            'result' => $result,
            'email' => $email,
            'days' => AnswersForLater::DAYS,
        ], new Response(null, $status));
    }

    /**
     * The page of the site the form is on; null for the bundle's own page of the form.
     */
    private function pageOf(Request $request, string $id): ?string
    {
        $page = $this->returnUrl->of($request, $id);

        return $page === null || str_starts_with((string) parse_url($page, \PHP_URL_PATH), '/_hive/') ? null : $page;
    }

    private function form(string $id): FormInterface
    {
        $form = $this->forms->find($id);

        return $form?->getSubmissionSettings()->continuesLater() === true ? $form : throw $this->createNotFoundException();
    }

    private function formUrl(Request $request, string $id): string
    {
        return $this->generateUrl('hive_form', [
            'id' => $id,
            '_locale' => $request->getLocale(),
        ]);
    }
}
