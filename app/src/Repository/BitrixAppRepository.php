<?php

declare(strict_types=1);

namespace App\Repository;

use App\Bitrix\Contract\Repository\BitrixAppRepositoryInterface;
use App\Bitrix\Model\BitrixAppConnection;
use App\Entity\BitrixApp;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BitrixApp>
 */
class BitrixAppRepository extends ServiceEntityRepository implements BitrixAppRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BitrixApp::class);
    }

    public function save(BitrixAppConnection $connection): void
    {
        $entity = null;

        if ($connection->getMemberId() !== null) {
            $entity = $this->findOneBy([
                'code' => $connection->getCode(),
                'memberId' => $connection->getMemberId(),
            ]);
        }

        $entity ??= $this->findOneBy([
            'code' => $connection->getCode(),
            'domain' => $connection->getDomain(),
            'memberId' => null,
        ]) ?? new BitrixApp();

        $entity
            ->setCode($connection->getCode())
            ->setClientId($connection->getClientId())
            ->setClientSecret($connection->getClientSecret())
            ->setMemberId($connection->getMemberId())
            ->setDomain($connection->getDomain())
            ->setApplicationToken($connection->getApplicationToken())
            ->setAccessToken($connection->getAccessToken())
            ->setRefreshToken($connection->getRefreshToken())
            ->setExpiresAt($connection->getExpiresAt());

        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();
    }

    public function findByCodeAndMemberId(string $code, string $memberId): ?BitrixAppConnection
    {
        $entity = $this->findOneBy(['code' => $code, 'memberId' => $memberId]);

        return $entity ? $this->toModel($entity) : null;
    }

    public function findInstallationTemplate(string $code, string $domain): ?BitrixAppConnection
    {
        $entity = $this->findOneBy(['code' => $code, 'domain' => $domain, 'memberId' => null])
            ?? $this->findOneBy(['code' => $code, 'memberId' => null]);

        return $entity ? $this->toModel($entity) : null;
    }

    /**
     * @return BitrixAppConnection[]
     */
    public function findAllInstalledByCode(string $code): array
    {
        $entities = $this->createQueryBuilder('a')
            ->andWhere('a.code = :code')
            ->andWhere('a.memberId IS NOT NULL')
            ->setParameter('code', $code)
            ->getQuery()
            ->getResult();

        return array_map($this->toModel(...), $entities);
    }

    /**
     * @return BitrixAppConnection[]
     */
    public function findAllByCode(string $code): array
    {
        $entities = $this->findBy(['code' => $code]);

        return array_map($this->toModel(...), $entities);
    }

    private function toModel(BitrixApp $entity): BitrixAppConnection
    {
        return new BitrixAppConnection(
            code: $entity->getCode(),
            clientId: $entity->getClientId(),
            clientSecret: $entity->getClientSecret(),
            memberId: $entity->getMemberId(),
            domain: $entity->getDomain(),
            applicationToken: $entity->getApplicationToken(),
            accessToken: $entity->getAccessToken(),
            refreshToken: $entity->getRefreshToken(),
            expiresAt: $entity->getExpiresAt(),
        );
    }
}
