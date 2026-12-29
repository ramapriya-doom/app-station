<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Bitrix\Exception\BitrixApplicationNotFoundException;
use App\Bitrix\Exception\BitrixAuthException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

/**
 * Перехватывает доменные исключения ядра App\Bitrix и формирует локализованный HTTP-ответ.
 *
 * Для UI-встроек (Placement) и интерактивной установки рендерит HTML-страницу ошибки в стиле Б24,
 * а для серверных API-эндпоинтов (вебхуков) возвращает структурированный JSON-ответ.
 */
#[AsEventListener(event: KernelEvents::EXCEPTION)]
final readonly class BitrixExceptionListener
{
    /**
     * @param Environment         $twig       Шаблонизатор Twig для рендеринга HTML-страницы ошибки
     * @param TranslatorInterface $translator Сервис локализации сообщений об ошибках
     */
    public function __construct(
        private Environment $twig,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * Обрабатывает необработанное исключение ядра и устанавливает соответствующий HTTP-ответ.
     *
     * @param ExceptionEvent $event Событие перехвата необработанного исключения ядром Symfony
     *
     * @return void
     *
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        $statusCode = match (true) {
            $exception instanceof BitrixApplicationNotFoundException => Response::HTTP_NOT_FOUND,
            $exception instanceof BitrixAuthException => Response::HTTP_FORBIDDEN,
            $exception instanceof \InvalidArgumentException => Response::HTTP_BAD_REQUEST,
            default => null,
        };

        if ($statusCode === null) {
            return;
        }

        $translatedMessage = $this->translator->trans($exception->getMessage(), [], 'bitrix');
        $request = $event->getRequest();

        if ($this->expectsHtmlResponse($request)) {
            $titleKey = match ($statusCode) {
                Response::HTTP_FORBIDDEN => 'auth.access_denied',
                Response::HTTP_NOT_FOUND => 'auth.not_found',
                default => 'auth.bad_request',
            };

            $html = $this->twig->render('bitrix/error.html.twig', [
                'statusCode' => $statusCode,
                'title' => $this->translator->trans($titleKey, [], 'bitrix'),
                'message' => $translatedMessage,
            ]);

            $event->setResponse(new Response($html, $statusCode));

            return;
        }

        $event->setResponse(new JsonResponse([
            'status' => 'error',
            'message' => $translatedMessage,
        ], $statusCode));
    }

    /**
     * Определяет, ожидает ли клиент HTML-страницу (например, при открытии встройки в iframe Б24).
     *
     * @param Request $request Текущий HTTP-запрос
     *
     * @return bool True, если запрос относится к UI-встройке или интерактивной установке
     */
    private function expectsHtmlResponse(Request $request): bool
    {
        $route = (string) $request->attributes->get('_route', '');

        return in_array($route, ['api_v1_b24_placement', 'api_v1_b24_install'], true)
            || str_contains((string) $request->headers->get('Accept', ''), 'text/html');
    }
}
