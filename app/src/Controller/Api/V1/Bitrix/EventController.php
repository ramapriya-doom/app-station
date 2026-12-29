<?php

declare(strict_types=1);

namespace App\Controller\Api\V1\Bitrix;

use App\Bitrix\Contract\Application\EventHandlerInterface;
use App\Bitrix\Dto\Response\ResponseStatus;
use App\Bitrix\Dto\Response\StatusResponseDto;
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
     * @param BitrixRequestParser $requestParser Парсер входящих HTTP-запросов от портала
     */
    public function __construct(
        private readonly BitrixRequestParser $requestParser,
    ) {
    }

    /**
     * Передаёт данные события в обработчик приложения и возвращает JSON-подтверждение серверу Битрикс24.
     *
     * @param EventHandlerInterface $app        Экземпляр приложения (внедряется через ValueResolver)
     * @param BitrixAppConnection   $connection Подтверждённое подключение портала
     * @param Request               $request    Входящий POST-запрос с полезной нагрузкой события
     *
     * @return JsonResponse Сериализованный JSON-ответ со статусом обработки
     *
     * @throws \Throwable При ошибке обработки события
     */
    public function __invoke(EventHandlerInterface $app, BitrixAppConnection $connection, Request $request): JsonResponse
    {
        $eventDto = $this->requestParser->parseEventDto($request);
        $app->handleEvent($connection, $eventDto);

        return $this->json(new StatusResponseDto(status: ResponseStatus::Ok));
    }
}
