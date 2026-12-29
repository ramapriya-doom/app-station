<?php

declare(strict_types=1);

namespace App\Controller\Api\V1\Bitrix;

use App\Bitrix\Contract\Application\PlacementHandlerInterface;
use App\Bitrix\Model\BitrixAppConnection;
use App\Infrastructure\Http\Attribute\RequiresBitrixAuth;
use App\Infrastructure\Http\BitrixRequestParser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Контроллер отрисовки встраиваемых интерфейсов (Placement) приложений Битрикс24.
 */
#[RequiresBitrixAuth]
#[Route('/api/v1/b24/{code}/placement', name: 'api_v1_b24_placement', methods: ['POST', 'GET'])]
final class PlacementController extends AbstractController
{
    /**
     * @param BitrixRequestParser $requestParser Парсер входящих HTTP-запросов от iframe
     */
    public function __construct(
        private readonly BitrixRequestParser $requestParser,
    ) {
    }

    /**
     * Передаёт управление обработчику встройки приложения и рендерит результирующий Twig-шаблон.
     *
     * @param PlacementHandlerInterface $app        Экземпляр приложения (внедряется через ValueResolver)
     * @param BitrixAppConnection       $connection Подтверждённое подключение портала
     * @param Request                   $request    Входящий HTTP-запрос от iframe Битрикс24
     *
     * @return Response Отрендеренная HTML-страница интерфейса встройки
     *
     * @throws \Throwable При ошибке авторизации или формирования данных встройки
     */
    public function __invoke(PlacementHandlerInterface $app, BitrixAppConnection $connection, Request $request): Response
    {
        $view = $app->handlePlacement($connection, $this->requestParser->parseIframeDto($request));

        return $this->render($view->template, $view->context);
    }
}
