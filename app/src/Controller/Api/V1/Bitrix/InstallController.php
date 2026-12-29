<?php

declare(strict_types=1);

namespace App\Controller\Api\V1\Bitrix;

use App\Bitrix\Core\BitrixApplicationRegistry;
use App\Bitrix\Core\BitrixAppManager;
use App\Bitrix\Dto\InstallPayloadDto;
use App\Infrastructure\Http\BitrixRequestParser;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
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
     * @param BitrixAppManager          $appManager    Менеджер сохранения токенов и привязки подключений порталов
     * @param BitrixApplicationRegistry $registry      Реестр зарегистрированных приложений Битрикс24
     * @param BitrixRequestParser       $requestParser Парсер входящих HTTP-запросов от портала
     */
    public function __construct(
        private readonly BitrixAppManager $appManager,
        private readonly BitrixApplicationRegistry $registry,
        private readonly BitrixRequestParser $requestParser,
    ) {
    }

    /**
     * Сохраняет OAuth-токены портала, запускает onInstall() и завершает установку.
     *
     * @param string  $code    Уникальный символьный код приложения из маршрута
     * @param Request $request Входящий HTTP-запрос с параметрами установки от Битрикс24
     *
     * @return Response HTML-шаблон завершения установки (для iframe) или JSON-ответ (для фоновой установки)
     *
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws \Throwable
     */
    public function __invoke(string $code, Request $request): Response
    {
        $application = $this->registry->get($code);
        $payload = $this->requestParser->extractPayload($request);
        $dto = InstallPayloadDto::fromArrays($request->query->all(), $payload);

        $connection = $this->appManager->install($code, $dto);
        $application->onInstall($connection);

        if ($this->requestParser->isIframeInstall($request, $payload)) {
            return $this->render('bitrix/install_finish.html.twig', [
                'appCode' => $connection->getCode(),
            ]);
        }

        return $this->json([
            'status' => 'installed',
            'code' => $connection->getCode(),
            'member_id' => $connection->getMemberId(),
        ]);
    }
}
