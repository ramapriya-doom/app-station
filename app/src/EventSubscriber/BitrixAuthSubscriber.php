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
 * Middleware и ValueResolver для автоматической проверки авторизации запросов от Битрикс24.
 *
 * Перехватывает вызов контроллеров с атрибутом #[RequiresBitrixAuth], валидирует
 * `member_id` и `application_token` (`APP_SID`), а также автоматически внедряет
 * подтверждённый объект BitrixAppConnection в аргументы контроллера.
 */
final readonly class BitrixAuthSubscriber implements EventSubscriberInterface, ValueResolverInterface
{
    private const string REQUEST_ATTR_CONNECTION = '_bitrix_connection';

    /**
     * @param BitrixAppManager    $appManager    Менеджер проверки токенов подключений порталов
     * @param BitrixRequestParser $requestParser Парсер входящих HTTP-запросов Б24 в строгие DTO
     */
    public function __construct(
        private BitrixAppManager $appManager,
        private BitrixRequestParser $requestParser,
    ) {
    }

    /**
     * Возвращает карту событий ядра Symfony, на которые подписан слушатель.
     *
     * @return array<string, string>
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
     * @param ControllerEvent $event Событие выбора контроллера
     *
     * @return void
     *
     * @throws BitrixAuthException Если токен авторизации или member_id отсутствуют или неверны
     */
    public function onKernelController(ControllerEvent $event): void
    {
        if ($event->getAttributes(RequiresBitrixAuth::class) === []) {
            return;
        }

        $request = $event->getRequest();
        $code = (string) $request->attributes->get('code', '');
        $credentials = $this->requestParser->parseAuthCredentials($request);

        $connection = $this->appManager->getAuthorizedConnection(
            $code,
            $credentials->memberId,
            $credentials->applicationToken
        );

        $request->attributes->set(self::REQUEST_ATTR_CONNECTION, $connection);
    }

    /**
     * Автоматически передаёт авторизованный объект BitrixAppConnection в аргументы контроллера.
     *
     * @param Request          $request  Текущий HTTP-запрос
     * @param ArgumentMetadata $argument Метаданные аргумента метода контроллера
     *
     * @return iterable<BitrixAppConnection> Экземпляр подключения портала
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
