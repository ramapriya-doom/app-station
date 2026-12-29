<?php

declare(strict_types=1);

namespace App\Controller\Api\V1\Bitrix;

use App\Bitrix\Contract\Application\BitrixApplicationInterface;
use App\Bitrix\Core\BitrixAppManager;
use App\Bitrix\Dto\Response\InstallResponseDto;
use App\Bitrix\Dto\Response\ResponseStatus;
use App\Infrastructure\Http\BitrixRequestParser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Контроллер обработки первичной установки и переустановки приложения на портале Битрикс24.
 */
#[Route('/api/v1/b24/{code}/install', name: 'api_v1_b24_install', methods: ['POST', 'GET'])]
final class InstallController extends AbstractController
{
    /**
     * @param BitrixAppManager    $appManager    Менеджер сохранения токенов и привязки подключений порталов
     * @param BitrixRequestParser $requestParser Парсер входящих HTTP-запросов от портала
     */
    public function __construct(
        private readonly BitrixAppManager $appManager,
        private readonly BitrixRequestParser $requestParser,
    ) {
    }

    /**
     * Сохраняет OAuth-токены портала, запускает серверную настройку приложения и завершает установку.
     *
     * @param string                     $code    Уникальный символьный код приложения из маршрута
     * @param BitrixApplicationInterface $app     Экземпляр устанавливаемого приложения (внедряется через ValueResolver)
     * @param Request                    $request Входящий HTTP-запрос с параметрами установки от Битрикс24
     *
     * @return Response HTML-шаблон с вызовом BX24.installFinish() или сериализованный JSON-ответ
     *
     * @throws \Throwable При ошибке валидации параметров или настройки портала
     */
    public function __invoke(string $code, BitrixApplicationInterface $app, Request $request): Response
    {
        $installDto = $this->requestParser->parseInstallDto($request);
        $connection = $this->appManager->install($code, $installDto);

        $app->onInstall($connection);

        if ($this->requestParser->isIframeInstall($request)) {
            return $this->render('bitrix/install_finish.html.twig', [
                'appCode' => $connection->getCode(),
            ]);
        }

        return $this->json(new InstallResponseDto(
            status: ResponseStatus::Installed,
            code: $connection->getCode(),
            memberId: $connection->getMemberId(),
        ));
    }
}
