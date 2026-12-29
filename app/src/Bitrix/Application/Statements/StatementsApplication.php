<?php

declare(strict_types=1);

namespace App\Bitrix\Application\Statements;

use App\Bitrix\Contract\Application\BitrixApplicationInterface;
use App\Bitrix\Contract\Application\MainPageHandlerInterface;
use App\Bitrix\Contract\Application\PlacementHandlerInterface;
use App\Bitrix\Core\BitrixServiceBuilderFactory;
use App\Bitrix\Exception\BitrixAuthException;
use App\Bitrix\Model\BitrixAppConnection;
use Bitrix24\SDK\Services\ServiceBuilder;
use Psr\Log\LoggerInterface;

/**
 * Приложение «Заявления и справки по отпуску» для порталов Битрикс24.
 *
 * Отвечает за:
 * - идемпотентную регистрацию пункта меню в карточке профиля сотрудника (USER_PROFILE_MENU);
 * - отображение главной страницы настроек интеграции с 1С:ЗУП для администраторов портала;
 * - проверку прав доступа и отрисовку интерфейса формирования заявлений внутри профиля сотрудника.
 */
final readonly class StatementsApplication implements BitrixApplicationInterface, MainPageHandlerInterface, PlacementHandlerInterface
{
    /** Код места встройки в меню профиля пользователя Битрикс24 */
    private const string PLACEMENT_USER_PROFILE_MENU = 'USER_PROFILE_MENU';

    /**
     * @param BitrixServiceBuilderFactory $sdkFactory   Фабрика инициализации клиента Bitrix24 PHP SDK
     * @param LoggerInterface             $logger       PSR-3 логгер для фиксации действий и ошибок приложения
     * @param string                      $placementUrl Публичный HTTPS-адрес обработчика встройки (/api/v1/b24/statements/placement)
     */
    public function __construct(
        private BitrixServiceBuilderFactory $sdkFactory,
        private LoggerInterface $logger,
        private string $placementUrl,
    ) {
    }

    /**
     * Возвращает уникальный символьный код приложения, используемый в маршрутах и БД.
     *
     * @return string Символьный код приложения
     */
    public static function getCode(): string
    {
        return 'statements';
    }

    /**
     * Выполняет серверную настройку приложения при установке или переустановке на портале.
     *
     * Идемпотентно перерегистрирует пункт «Заявления» в меню профиля пользователя (USER_PROFILE_MENU),
     * предварительно отвязывая предыдущий обработчик во избежание дублирования пунктов меню.
     *
     * @param BitrixAppConnection $connection Активное подключение установленного портала Битрикс24
     *
     * @return void
     *
     * @throws \Throwable При ошибке обращения к REST API Битрикс24 (например, нехватке скоупа placement)
     */
    public function onInstall(BitrixAppConnection $connection): void
    {
        $b24 = $this->sdkFactory->create($connection, ['placement', 'user', 'disk', 'im', 'lists']);

        // Предварительно отвязываем старый обработчик для защиты от дублей при переустановке
        $b24->core->call('placement.unbind', [
            'PLACEMENT' => self::PLACEMENT_USER_PROFILE_MENU,
            'HANDLER' => $this->placementUrl,
        ]);

        // Регистрируем пункт меню в профиле пользователя
        $b24->core->call('placement.bind', [
            'PLACEMENT' => self::PLACEMENT_USER_PROFILE_MENU,
            'HANDLER' => $this->placementUrl,
            'TITLE' => 'Заявления',
            'DESCRIPTION' => 'Формирование заявлений и справок по отпуску',
        ]);

        $this->logger->info('StatementsApplication placement registered successfully.', [
            'domain' => $connection->getDomain(),
            'member_id' => $connection->getMemberId(),
            'handler' => $this->placementUrl,
        ]);
    }

    /**
     * Обрабатывает открытие главной страницы приложения (настройки интеграции с 1С и бланков).
     *
     * Доступно только администраторам портала Битрикс24.
     *
     * @param BitrixAppConnection  $connection  Подключение портала Битрикс24
     * @param array<string, mixed> $queryParams Параметры GET-запроса
     * @param array<string, mixed> $postParams  Параметры POST-запроса от iframe (AUTH_ID и др.)
     *
     * @return array{template: string, context: array<string, mixed>} Имя Twig-шаблона и данные для рендеринга
     *
     * @throws BitrixAuthException Если отсутствует токен сессии или пользователь не является администратором портала
     */
    public function handleMainPage(BitrixAppConnection $connection, array $queryParams, array $postParams): array
    {
        $userAccessToken = (string) ($postParams['AUTH_ID'] ?? '');
        if ($userAccessToken === '') {
            throw new BitrixAuthException('auth.invalid_token');
        }

        $userSdk = $this->createUserSdk($connection, $userAccessToken);
        $isAdmin = (bool) ($userSdk->core->call('user.admin')->getResponseData()->getResult()[0] ?? false);

        if (!$isAdmin) {
            throw new BitrixAuthException('auth.access_denied');
        }

        return [
            'template' => 'bitrix/statements/settings.html.twig',
            'context' => [
                'domain' => $connection->getDomain(),
                'memberId' => $connection->getMemberId(),
            ],
        ];
    }

    /**
     * Обрабатывает открытие слайдера приложения из меню профиля сотрудника.
     *
     * Проверяет, что текущий авторизованный пользователь открыл собственный профиль,
     * сверяя ID пользователя из токена сессии (AUTH_ID) с ID карточки из PLACEMENT_OPTIONS.
     *
     * @param BitrixAppConnection  $connection  Подключение портала Битрикс24
     * @param array<string, mixed> $queryParams Параметры GET-запроса от iframe
     * @param array<string, mixed> $postParams  Параметры POST-запроса от iframe (AUTH_ID, PLACEMENT_OPTIONS и др.)
     *
     * @return array{template: string, context: array<string, mixed>} Имя Twig-шаблона и контекст для рендеринга
     *
     * @throws BitrixAuthException Если отсутствует AUTH_ID или пользователь открыл чужой профиль
     */
    public function handlePlacement(BitrixAppConnection $connection, array $queryParams, array $postParams): array
    {
        $userAccessToken = (string) ($postParams['AUTH_ID'] ?? '');
        if ($userAccessToken === '') {
            throw new BitrixAuthException('auth.invalid_token');
        }

        $placementOptionsRaw = (string) ($postParams['PLACEMENT_OPTIONS'] ?? '{}');
        /** @var array<string, mixed> $placementOptions */
        $placementOptions = json_decode($placementOptionsRaw, true) ?: [];
        $profileUserId = (int) ($placementOptions['ID'] ?? 0);

        $userSdk = $this->createUserSdk($connection, $userAccessToken);
        $currentUser = $userSdk->core->call('user.current')->getResponseData()->getResult();
        $currentUserId = (int) ($currentUser['ID'] ?? 0);

        if ($currentUserId <= 0) {
            throw new BitrixAuthException('auth.invalid_token');
        }

        if ($profileUserId > 0 && $currentUserId !== $profileUserId) {
            $this->logger->warning('User attempted to open statements placement in another user profile.', [
                'current_user_id' => $currentUserId,
                'profile_user_id' => $profileUserId,
                'domain' => $connection->getDomain(),
            ]);

            throw new BitrixAuthException('auth.only_own_profile');
        }

        return [
            'template' => 'bitrix/statements/index.html.twig',
            'context' => [
                'domain' => $connection->getDomain(),
                'userId' => $currentUserId,
                'userName' => trim(($currentUser['NAME'] ?? '') . ' ' . ($currentUser['LAST_NAME'] ?? '')),
            ],
        ];
    }

    /**
     * Создаёт временный экземпляр SDK от имени текущего пользователя, открывшего iframe.
     *
     * @param BitrixAppConnection $connection      Базовое подключение портала
     * @param string              $userAccessToken Сессионный токен пользователя (AUTH_ID)
     *
     * @return ServiceBuilder Клиент SDK с правами текущего пользователя
     */
    private function createUserSdk(BitrixAppConnection $connection, string $userAccessToken): ServiceBuilder
    {
        $userConnection = new BitrixAppConnection(
            code: $connection->getCode(),
            clientId: $connection->getClientId(),
            clientSecret: $connection->getClientSecret(),
            memberId: $connection->getMemberId(),
            domain: $connection->getDomain(),
            applicationToken: $connection->getApplicationToken(),
            accessToken: $userAccessToken,
            refreshToken: $connection->getRefreshToken(),
            expiresAt: new \DateTimeImmutable('+30 minutes'),
        );

        return $this->sdkFactory->create($userConnection, ['user']);
    }
}
