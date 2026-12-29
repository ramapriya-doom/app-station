<?php

declare(strict_types=1);

namespace App\Bitrix\Application\Statements;

use App\Bitrix\Contract\Application\BitrixApplicationInterface;
use App\Bitrix\Contract\Application\MainPageHandlerInterface;
use App\Bitrix\Contract\Application\PlacementHandlerInterface;
use App\Bitrix\Core\BitrixServiceBuilderFactory;
use App\Bitrix\Dto\Request\IframeRequestDto;
use App\Bitrix\Dto\Response\TemplateViewDto;
use App\Bitrix\Exception\BitrixAuthException;
use App\Bitrix\Model\BitrixAppConnection;
use App\Bitrix\Model\BitrixPlacement;
use App\Bitrix\Model\BitrixScope;
use Bitrix24\SDK\Services\ServiceBuilder;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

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
    /**
     * @param BitrixServiceBuilderFactory $sdkFactory   Фабрика инициализации клиента Bitrix24 PHP SDK
     * @param TranslatorInterface         $translator   Сервис локализации текстов приложения (домен statements)
     * @param LoggerInterface             $logger       PSR-3 логгер для фиксации действий и ошибок приложения
     * @param string                      $placementUrl Публичный HTTPS-адрес обработчика встройки (/api/v1/b24/statements/placement)
     */
    public function __construct(
        private BitrixServiceBuilderFactory $sdkFactory,
        private TranslatorInterface $translator,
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
     * @throws \Throwable При ошибке обращения к REST API Битрикс24
     */
    public function onInstall(BitrixAppConnection $connection): void
    {
        $b24 = $this->sdkFactory->create($connection, [
            BitrixScope::Placement->value,
            BitrixScope::User->value,
            BitrixScope::Disk->value,
            BitrixScope::Im->value,
            BitrixScope::Lists->value,
        ]);

        // Используем типизированный сервис встроек вместо сырого core->call()
        $placementService = $b24->getPlacementScope()->placement();

        // Предварительно отвязываем старый обработчик для защиты от дублей при переустановке
        $placementService->unbind(
            BitrixPlacement::UserProfileMenu->value,
            $this->placementUrl,
        );

        // Регистрируем пункт меню в профиле пользователя
        $placementService->bind(
            BitrixPlacement::UserProfileMenu->value,
            $this->placementUrl,
            [
                'TITLE' => $this->translator->trans('placement.menu_title', [], 'statements'),
                'DESCRIPTION' => $this->translator->trans('placement.menu_description', [], 'statements'),
            ]
        );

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
     * @param BitrixAppConnection $connection Подключение портала Битрикс24
     * @param IframeRequestDto    $iframe     Нормализованные параметры входящего iframe-запроса
     *
     * @return TemplateViewDto DTO с именем шаблона и данными для рендеринга
     *
     * @throws BitrixAuthException Если пользователь не является администратором портала
     * @throws \Throwable          При ошибке запроса к REST API Б24
     */
    public function handleMainPage(BitrixAppConnection $connection, IframeRequestDto $iframe): TemplateViewDto
    {
        $userSdk = $this->createUserSdk($connection, $iframe->userAccessToken);

        // Типизированная проверка прав администратора через MainScope
        $isAdmin = $userSdk->getMainScope()->main()->isCurrentUserHasAdminRights()->isAdmin();

        if (!$isAdmin) {
            throw new BitrixAuthException('auth.access_denied');
        }

        return new TemplateViewDto(
            template: 'bitrix/statements/settings.html.twig',
            context: [
                'domain' => $connection->getDomain(),
                'memberId' => $connection->getMemberId(),
            ],
        );
    }

    /**
     * Обрабатывает открытие слайдера приложения из меню профиля сотрудника.
     *
     * Проверяет, что текущий авторизованный пользователь открыл собственный профиль,
     * сверяя ID пользователя из токена сессии с ID карточки из PLACEMENT_OPTIONS.
     *
     * @param BitrixAppConnection $connection Подключение портала Битрикс24
     * @param IframeRequestDto    $iframe     Нормализованные параметры входящего iframe-запроса
     *
     * @return TemplateViewDto DTO с именем шаблона и контекстом для рендеринга
     *
     * @throws BitrixAuthException Если пользователь не найден или открыл чужой профиль
     * @throws \Throwable          При ошибке запроса к REST API Б24
     */
    public function handlePlacement(BitrixAppConnection $connection, IframeRequestDto $iframe): TemplateViewDto
    {
        $profileUserId = (int) ($iframe->placementOptions['ID'] ?? 0);

        $userSdk = $this->createUserSdk($connection, $iframe->userAccessToken);

        // Типизированное получение модели текущего пользователя через UserScope
        $currentUser = $userSdk->getUserScope()->user()->current()->user();
        $currentUserId = $currentUser->ID;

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

        return new TemplateViewDto(
            template: 'bitrix/statements/index.html.twig',
            context: [
                'domain' => $connection->getDomain(),
                'userId' => $currentUserId,
                'userName' => trim(($currentUser->NAME ?? '') . ' ' . ($currentUser->LAST_NAME ?? '')),
            ],
        );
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

        return $this->sdkFactory->create($userConnection, [BitrixScope::User->value]);
    }
}
