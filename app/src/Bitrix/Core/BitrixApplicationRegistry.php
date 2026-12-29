<?php

declare(strict_types=1);

namespace App\Bitrix\Core;

use App\Bitrix\Contract\Application\BitrixApplicationInterface;
use App\Bitrix\Exception\BitrixApplicationNotFoundException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * Реестр зарегистрированных приложений Битрикс24.
 *
 * Обеспечивает ленивое (lazy) получение нужного обработчика приложения по его символьному коду
 * через PSR-11 контейнер без использования рефлексии и ручных фабрик.
 */
final readonly class BitrixApplicationRegistry
{
    /**
     * @param ContainerInterface $applications PSR-11 локатор сервисов, проиндексированный по getCode()
     */
    public function __construct(
        private ContainerInterface $applications,
    ) {
    }

    /**
     * Возвращает экземпляр приложения по его уникальному символьному коду.
     *
     * @param string $code Символьный код приложения (например, 'statements')
     *
     * @return BitrixApplicationInterface Экземпляр обработчика приложения
     *
     * @throws ContainerExceptionInterface Если приложение с указанным кодом не зарегистрировано
     * @throws NotFoundExceptionInterface
     */
    public function get(string $code): BitrixApplicationInterface
    {
        if (!$this->applications->has($code)) {
            throw new BitrixApplicationNotFoundException(
                sprintf('Bitrix24 application "%s" is not registered.', $code)
            );
        }

        return $this->applications->get($code);
    }
}
