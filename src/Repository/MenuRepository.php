<?php

namespace App\Repository;

use App\Entity\Menu;
use App\Entity\Dish;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Menu>
 */
class MenuRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Menu::class);
    }


    public function findAllMenus(): array
    {
        return $this->createQueryBuilder('m')
            ->getQuery()
            ->getResult();
    }

   public function findAvailableMenus(): array
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.isActive = true')
            ->getQuery()
            ->getResult();
    }
    
   public function findWithFilters(?int $dietId, ?int $themeId, ?float $minPricePerPerson, ?float $maxPricePerPerson, ?int $minimumNumberOfPeople): array
    {

        $qb = $this->createQueryBuilder('m');
        $qb->andWhere('m.isActive = true');


        if ($dietId !== null) {
            $qb->andWhere('m.diet = :dietId')
               ->setParameter('dietId', $dietId);
        }

        if ($themeId !== null) {
            $qb->andWhere('m.theme = :themeId')
               ->setParameter('themeId', $themeId);
        }

        if ($minPricePerPerson !== null) {
            $qb->andWhere('m.pricePerPerson >= :minPricePerPerson')
               ->setParameter('minPricePerPerson', $minPricePerPerson);
        }

        if ($maxPricePerPerson !== null) {
            $qb->andWhere('m.pricePerPerson <= :maxPricePerPerson')
               ->setParameter('maxPricePerPerson', $maxPricePerPerson);
        }

        if ($minimumNumberOfPeople !== null) {
            $qb->andWhere('m.minimumNumberOfPeople >= :minimumNumberOfPeople')
               ->setParameter('minimumNumberOfPeople', $minimumNumberOfPeople);
        }

        return $qb->getQuery()->getResult();
    }


    public function isDishUsedInActiveMenu(Dish $dish): bool
    {
        return $this->createQueryBuilder('m')
            ->select('COUNT(m.id)')
            ->andWhere('m.isActive = true')
            ->andWhere('m.starter = :dish OR m.mainCourse = :dish OR m.dessert = :dish')
            ->setParameter('dish', $dish)
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }

}