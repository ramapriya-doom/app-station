<?php

declare(strict_types=1);

namespace App\Controller\Api\V1\Bitrix;

use App\Bitrix\Contract\Application\EventHandlerInterface;
use App\Bitrix\Core\BitrixApplicationRegistry;
use App\Bitrix\Model\BitrixAppConnection;
use App\Infrastructure\Http\Attribute\RequiresBitrixAuth;
use App\Infrastructure\Http\BitrixRequestParser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Контроллер приёма входящих событий и исходящих вебхуков от порталов Битрикс24.
 */
#[RequiresBitrixAuth]
#[Route('/api/v1/b24/{code}/events', name: 'api_v1_b24_events', methods: ['POST'])]
final class EventController extends AbstractController
{
    /**
     * @param BitrixApplicationRegistry $registry      Реестр зарегистрированных приложений Битрикс24
     * @param BitrixRequestParser       $requestParser Парсер входящих HTTP-запросов от портала
     */
    public function __construct(
        private readonly BitrixApplicationRegistry $registry,
        private readonly BitrixRequestParser $requestParser,
    ) {
    }

    /**
     * Передаёт данные события в обработчик приложения и возвращает подтверждение серверу Битрикс24.
     *
     * @param string              $code       Уникальный символьный код приложения из маршрута
     * @param BitrixAppConnection $connection Подтверждённое подключение портала
     * @param Request             $request    Входящий POST-запрос с полезной нагрузкой события
     *
     * @return JsonResponse JSON-подтверждение успешного приёма события
     */
    public function __invoke(string $code, BitrixAppConnection $connection, Request $request): JsonResponse
    {
        $application = $this->registry->get($code);

        if (!$application instanceof EventHandlerInterface) {
            throw $this->createNotFoundException(
                sprintf('Application "%s" does not handle incoming events.', $code)
            );
        }

        $payload = $this->requestParser->extractPayload($request);
        $event = (string) ($payload['event'] ?? 'UNKNOWN');
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];

        $application->handleEvent($connection, $event, $data);

        return $this->json(['status' => 'ok']);
    }
}
