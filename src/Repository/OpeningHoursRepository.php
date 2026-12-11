<?php

namespace App\Repository;

use App\Entity\OpeningHours;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<OpeningHours>
 */
class OpeningHoursRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OpeningHours::class);
    }

    public function findAllOrderedByDay(): array
    {
        return $this->findBy([], ['dayOfWeek' => 'ASC']);
    }

    public function findAllOrderedByDayAsArray(): array
    {
        return $this->createQueryBuilder('o')
            ->orderBy('o.dayOfWeek', 'ASC')
            ->getQuery()
            ->getArrayResult();
    }


}
