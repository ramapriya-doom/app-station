<?php

declare(strict_types=1);

namespace App\Bitrix\Core;

use App\Bitrix\Contract\Repository\BitrixAppRepositoryInterface;
use App\Bitrix\Model\BitrixAppConnection;
use Bitrix24\SDK\Events\AuthTokenRenewedEvent;
use Bitrix24\SDK\Core\Credentials\ApplicationProfile;
use Bitrix24\SDK\Core\Credentials\AuthToken;
use Bitrix24\SDK\Core\Credentials\Scope;
use Bitrix24\SDK\Services\ServiceBuilder;
use Bitrix24\SDK\Services\ServiceBuilderFactory;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcher;

/**
 * Фабрика инициализации клиента Bitrix24 PHP SDK для конкретного подключения портала.
 *
 * Инкапсулирует сборку профиля приложения, OAuth-токенов и подписку на событие
 * автоматического продления токена (AuthTokenRenewedEvent) для его сохранения в БД.
 */
final readonly class BitrixServiceBuilderFactory
{
    /**
     * @param BitrixAppRepositoryInterface $repository Репозиторий для сохранения обновлённых OAuth-токенов
     * @param LoggerInterface              $logger     PSR-3 логгер для отладки запросов SDK и продления токенов
     */
    public function __construct(
        private BitrixAppRepositoryInterface $repository,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * Создаёт и настраивает экземпляр ServiceBuilder для выполнения REST-запросов к порталу.
     *
     * @param BitrixAppConnection $connection Активное подключение установленного портала
     * @param string[]            $scopes     Список запрашиваемых разрешений (scopes) приложения
     *
     * @return ServiceBuilder Готовый клиент Bitrix24 PHP SDK
     *
     * @throws \RuntimeException Если подключение ещё не привязано к порталу или отсутствуют токены
     */
    public function create(
        BitrixAppConnection $connection,
        array $scopes = ['crm', 'user', 'disk', 'im', 'placement'],
    ): ServiceBuilder {
        if (!$connection->getDomain() || !$connection->getAccessToken() || !$connection->getRefreshToken()) {
            throw new \RuntimeException(
                sprintf(
                    'Bitrix24 app "%s" (member_id: %s) is not installed yet.',
                    $connection->getCode(),
                    $connection->getMemberId() ?? 'null'
                )
            );
        }

        $appProfile = new ApplicationProfile(
            clientId: $connection->getClientId(),
            clientSecret: $connection->getClientSecret(),
            scope: new Scope($scopes),
        );

        $authToken = new AuthToken(
            accessToken: $connection->getAccessToken(),
            refreshToken: $connection->getRefreshToken(),
            expires: $connection->getExpiresAt()?->getTimestamp() ?? (time() - 10),
        );

        // Изолированный диспетчер событий с привязкой к конкретному объекту $connection
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(
            AuthTokenRenewedEvent::class,
            function (AuthTokenRenewedEvent $event) use ($connection): void {
                $renewed = $event->getRenewedToken();
                $connection->updateTokens($renewed->accessToken, $renewed->refreshToken, $renewed->expires);
                $this->repository->save($connection);

                $this->logger->info('Bitrix24 OAuth token renewed and persisted.', [
                    'code' => $connection->getCode(),
                    'member_id' => $connection->getMemberId(),
                    'domain' => $connection->getDomain(),
                ]);
            }
        );

        return (new ServiceBuilderFactory($dispatcher, $this->logger))->init(
            applicationProfile: $appProfile,
            authToken: $authToken,
            bitrix24DomainUrl: 'https://' . $connection->getDomain(),
        );
    }
}
