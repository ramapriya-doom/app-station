<?php

declare(strict_types=1);

namespace App\Bitrix\Core;

use App\Bitrix\Contract\Repository\BitrixAppRepositoryInterface;
use App\Bitrix\Dto\Request\InstallPayloadDto;
use App\Bitrix\Exception\BitrixApplicationNotFoundException;
use App\Bitrix\Exception\BitrixAuthException;
use App\Bitrix\Model\BitrixAppConnection;

/**
 * Сервис управления жизненным циклом подключений приложений к порталам Битрикс24.
 *
 * Отвечает за привязку заготовок приложений к конкретным порталам при установке
 * и криптографически стойкую верификацию входящих запросов по `application_token`.
 */
final readonly class BitrixAppManager
{
    /**
     * @param BitrixAppRepositoryInterface $repository Репозиторий для чтения и сохранения подключений порталов
     */
    public function __construct(
        private BitrixAppRepositoryInterface $repository,
    ) {
    }

    /**
     * Выполняет установку или переустановку приложения на портале Битрикс24.
     *
     * Ищет существующее подключение по связке `(code, memberId)` либо незанятую заготовку
     * конфигурации по `(code, domain)`, обновляет в ней OAuth-токены и сохраняет в хранилище.
     *
     * @param string            $code Символьный код устанавливаемого приложения
     * @param InstallPayloadDto $dto  Нормализованные параметры установки от Битрикс24
     *
     * @return BitrixAppConnection Актуальная модель подключения портала
     *
     * @throws BitrixApplicationNotFoundException Если в хранилище не найдена заготовка с client_id и client_secret
     */
    public function install(string $code, InstallPayloadDto $dto): BitrixAppConnection
    {
        $connection = $this->repository->findByCodeAndMemberId($code, $dto->memberId)
            ?? $this->repository->findInstallationTemplate($code, $dto->domain);

        if ($connection === null) {
            throw new BitrixApplicationNotFoundException(
                sprintf('No installation template found for app "%s" and domain "%s".', $code, $dto->domain)
            );
        }

        $connection->installOnPortal(
            memberId: $dto->memberId,
            domain: $dto->domain,
            accessToken: $dto->accessToken,
            refreshToken: $dto->refreshToken,
            applicationToken: $dto->applicationToken,
            expiresIn: $dto->expiresIn,
        );

        $this->repository->save($connection);

        return $connection;
    }

    /**
     * Проверяет подлинность входящего запроса от Битрикс24 и возвращает подключение портала.
     *
     * Сравнивает переданный порталом `application_token` (`APP_SID`) с сохранённым при установке
     * с помощью `hash_equals()` для защиты от атак по времени (timing attacks).
     *
     * @param string $code          Символьный код приложения
     * @param string $memberId      Идентификатор портала Битрикс24 (`member_id`)
     * @param string $incomingToken Входящий токен верификации (`application_token` или `APP_SID`)
     *
     * @return BitrixAppConnection Подтверждённое подключение портала
     *
     * @throws BitrixAuthException Если параметры пусты, портал не найден или токен не совпадает
     */
    public function getAuthorizedConnection(string $code, string $memberId, string $incomingToken): BitrixAppConnection
    {
        if ($memberId === '' || $incomingToken === '') {
            throw new BitrixAuthException('Empty member_id or application_token in Bitrix24 request.');
        }

        $connection = $this->repository->findByCodeAndMemberId($code, $memberId);

        if (
            $connection === null
            || $connection->getApplicationToken() === null
            || !hash_equals($connection->getApplicationToken(), $incomingToken)
        ) {
            throw new BitrixAuthException('Invalid Bitrix24 application_token.');
        }

        return $connection;
    }
}
