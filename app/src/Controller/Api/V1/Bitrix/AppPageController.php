<?php

declare(strict_types=1);

namespace App\Controller\Api\V1\Bitrix;

use App\Bitrix\Contract\Application\MainPageHandlerInterface;
use App\Bitrix\Model\BitrixAppConnection;
use App\Infrastructure\Http\Attribute\RequiresBitrixAuth;
use App\Infrastructure\Http\BitrixRequestParser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Контроллер отрисовки главной страницы приложения (настройки интеграции и прав доступа).
 */
#[RequiresBitrixAuth]
#[Route('/api/v1/b24/{code}/app', name: 'api_v1_b24_app', methods: ['POST', 'GET'])]
final class AppPageController extends AbstractController
{
    /**
     * @param BitrixRequestParser $requestParser Парсер входящих HTTP-запросов от iframe
     */
    public function __construct(
        private readonly BitrixRequestParser $requestParser,
    ) {
    }

    /**
     * Передаёт управление обработчику главной страницы приложения и рендерит Twig-шаблон.
     *
     * @param MainPageHandlerInterface $app        Экземпляр приложения (внедряется через ValueResolver)
     * @param BitrixAppConnection      $connection Подтверждённое подключение портала
     * @param Request                  $request    Входящий HTTP-запрос от iframe Битрикс24
     *
     * @return Response Отрендеренная HTML-страница настроек приложения
     *
     * @throws \Throwable При ошибке авторизации или формирования данных страницы
     */
    public function __invoke(MainPageHandlerInterface $app, BitrixAppConnection $connection, Request $request): Response
    {
        $view = $app->handleMainPage($connection, $this->requestParser->parseIframeDto($request));

        return $this->render($view->template, $view->context);
    }
}
