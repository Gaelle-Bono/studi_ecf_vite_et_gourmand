<?php

namespace App\Repository;


use App\Entity\Dish;
use App\Entity\Menu;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Dish>
 */
class DishRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Dish::class);
    }

    public function findAllDishes(): array
    {
        return $this->createQueryBuilder('d')
            ->orderBy('d.title', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findDishesByMenu(Menu $menu): array
    {
        $dishes = [];

        if ($menu->getStarter()) {
            $dishes[] = $menu->getStarter();
        }

        if ($menu->getMainCourse()) {
            $dishes[] = $menu->getMainCourse();
        }

        if ($menu->getDessert()) {
            $dishes[] = $menu->getDessert();
        }

        return $this->createQueryBuilder('d')
            ->where('d IN (:dishes)')
            ->setParameter('dishes', $dishes)
            ->orderBy('d.title', 'ASC')
            ->getQuery()
            ->getResult();
    }


}
