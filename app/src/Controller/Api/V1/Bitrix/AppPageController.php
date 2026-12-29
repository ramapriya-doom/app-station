<?php

declare(strict_types=1);

namespace App\Controller\Api\V1\Bitrix;

use App\Bitrix\Contract\Application\MainPageHandlerInterface;
use App\Bitrix\Core\BitrixApplicationRegistry;
use App\Bitrix\Model\BitrixAppConnection;
use App\Infrastructure\Http\Attribute\RequiresBitrixAuth;
use App\Infrastructure\Http\BitrixRequestParser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Контроллер отрисовки главной страницы приложения (настройки интеграции, права доступа).
 *
 * Защищён атрибутом #[RequiresBitrixAuth]: авторизует портал и внедряет BitrixAppConnection.
 */
#[RequiresBitrixAuth]
#[Route('/api/v1/b24/{code}/app', name: 'api_v1_b24_app', methods: ['POST', 'GET'])]
final class AppPageController extends AbstractController
{
    /**
     * @param BitrixApplicationRegistry $registry      Реестр зарегистрированных приложений Битрикс24
     * @param BitrixRequestParser       $requestParser Парсер входящих HTTP-запросов от iframe
     */
    public function __construct(
        private readonly BitrixApplicationRegistry $registry,
        private readonly BitrixRequestParser $requestParser,
    ) {
    }

    /**
     * Передаёт управление обработчику главной страницы приложения и рендерит Twig-шаблон.
     *
     * @param string              $code       Уникальный символьный код приложения из маршрута
     * @param BitrixAppConnection $connection Подтверждённое подключение портала
     * @param Request             $request    Входящий HTTP-запрос от iframe Битрикс24
     *
     * @return Response Отрендеренная HTML-страница настроек приложения
     */
    public function __invoke(string $code, BitrixAppConnection $connection, Request $request): Response
    {
        $application = $this->registry->get($code);

        if (!$application instanceof MainPageHandlerInterface) {
            throw $this->createNotFoundException(
                sprintf('Application "%s" does not have a main page.', $code)
            );
        }

        $view = $application->handleMainPage(
            $connection,
            $request->query->all(),
            $this->requestParser->extractPayload($request)
        );

        return $this->render($view['template'], $view['context']);
    }
}
