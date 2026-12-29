<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Bitrix\Core\BitrixAppManager;
use App\Bitrix\Exception\BitrixAuthException;
use App\Bitrix\Model\BitrixAppConnection;
use App\Infrastructure\Http\Attribute\RequiresBitrixAuth;
use App\Infrastructure\Http\BitrixRequestParser;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Middleware для автоматической проверки авторизации входящих запросов от Битрикс24.
 *
 * Перехватывает вызов контроллеров с атрибутом #[RequiresBitrixAuth], валидирует
 * `member_id` и `application_token` (`APP_SID`), а также автоматически подставляет
 * подтверждённый объект BitrixAppConnection в аргументы контроллера.
 */
final readonly class BitrixAuthSubscriber implements EventSubscriberInterface, ValueResolverInterface
{
    private const REQUEST_ATTR_CONNECTION = '_bitrix_connection';

    /**
     * @param BitrixAppManager    $appManager    Менеджер проверки токенов подключений порталов
     * @param BitrixRequestParser $requestParser Парсер входящего тела и параметров запроса Б24
     */
    public function __construct(
        private BitrixAppManager $appManager,
        private BitrixRequestParser $requestParser,
    ) {
    }

    /**
     * Возвращает список событий ядра Symfony, на которые подписан middleware.
     *
     * @return array<string, string> Карта событий и методов-обработчиков
     */
    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::CONTROLLER => 'onKernelController',
        ];
    }

    /**
     * Выполняет проверку подлинности запроса до запуска контроллера.
     *
     * @param ControllerEvent $event Событие определения вызываемого контроллера
     *
     * @return void
     *
     * @throws BitrixAuthException Если токен или идентификатор портала отсутствуют или неверны
     */
    public function onKernelController(ControllerEvent $event): void
    {
        if ($event->getAttributes(RequiresBitrixAuth::class) === []) {
            return;
        }

        $request = $event->getRequest();
        $code = (string) $request->attributes->get('code', '');
        $payload = $this->requestParser->extractPayload($request);

        // В placement-запросах Б24 шлёт member_id/APP_SID в корень POST/GET, а в событиях — внутри auth[...]
        $memberId = (string) ($payload['auth']['member_id'] ?? $payload['member_id'] ?? $request->query->get('member_id', ''));
        $token = (string) ($payload['auth']['application_token'] ?? $payload['APP_SID'] ?? $request->query->get('APP_SID', ''));

        $connection = $this->appManager->getAuthorizedConnection($code, $memberId, $token);
        $request->attributes->set(self::REQUEST_ATTR_CONNECTION, $connection);
    }

    /**
     * Автоматически передаёт авторизованный объект BitrixAppConnection в аргументы контроллера.
     *
     * @param Request          $request  Текущий HTTP-запрос
     * @param ArgumentMetadata $argument Метаданные аргумента метода контроллера
     *
     * @return iterable<BitrixAppConnection> Экземпляр подключения, если аргумент имеет тип BitrixAppConnection
     */
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        if ($argument->getType() !== BitrixAppConnection::class) {
            return [];
        }

        $connection = $request->attributes->get(self::REQUEST_ATTR_CONNECTION);
        if ($connection instanceof BitrixAppConnection) {
            yield $connection;
        }
    }
}
