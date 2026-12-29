<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Resolver;

use App\Bitrix\Contract\Application\BitrixApplicationInterface;
use App\Bitrix\Core\BitrixApplicationRegistry;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * ValueResolver для автоматического внедрения экземпляра приложения Битрикс24 в аргументы контроллера.
 *
 * Извлекает символьный код приложения `{code}` из параметров маршрута, получает обработчик из реестра
 * и проверяет, что он реализует запрашиваемый в сигнатуре контроллера интерфейс.
 */
final readonly class BitrixApplicationResolver implements ValueResolverInterface
{
    /**
     * @param BitrixApplicationRegistry $registry Реестр зарегистрированных приложений Битрикс24
     */
    public function __construct(
        private BitrixApplicationRegistry $registry,
    ) {
    }

    /**
     * Разрешает аргумент контроллера, если его тип реализует BitrixApplicationInterface.
     *
     * @param Request          $request  Текущий HTTP-запрос с атрибутом маршрута `code`
     * @param ArgumentMetadata $argument Метаданные аргумента метода контроллера
     *
     * @return iterable<BitrixApplicationInterface> Экземпляр приложения, соответствующий требуемому контракту
     *
     * @throws NotFoundHttpException Если приложение не поддерживает требуемый интерфейс (например, UI-встройки)
     */
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        $type = $argument->getType();

        if ($type === null || !is_a($type, BitrixApplicationInterface::class, true)) {
            return [];
        }

        $code = (string) $request->attributes->get('code', '');
        $application = $this->registry->get($code);

        if (!$application instanceof $type) {
            throw new NotFoundHttpException(
                sprintf('Application "%s" does not implement required contract %s.', $code, $type)
            );
        }

        yield $application;
    }
}
