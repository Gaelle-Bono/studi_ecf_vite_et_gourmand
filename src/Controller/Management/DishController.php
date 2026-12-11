<?php

namespace App\Controller\Management;

use App\Entity\Dish;
use App\Entity\Menu;

use App\Repository\DishRepository;
use App\Repository\MenuRepository;


use App\Form\DishFormType;

use Doctrine\ORM\EntityManagerInterface;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

use Symfony\Bridge\Doctrine\Attribute\MapEntity;



#[Route('/management/dish')]

class DishController extends AbstractController
{

    #[Route('', name: 'app_management_dish_index', methods: ['GET'])]
    #[Route('/menu/{id}', name: 'app_management_dish_index_with_menu', methods: ['GET'])]
    public function index(?Menu $menu, DishRepository $dishRepository): Response {
        if ($menu) {
            $dishes = $dishRepository->findDishesByMenu($menu);
        } else {
            $dishes = $dishRepository->findAllDishes();
        }

        return $this->render('pages/management/dish/index.html.twig', [
            'dishes' => $dishes,
            'menu' => $menu
        ]);
    }

    #[Route('/{id}', name: 'app_management_dish_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[Route('/menu/{menu}/dish/{id}', name: 'app_management_dish_show_with_menu', requirements: ['menu' => '\d+', 'id' => '\d+'], methods: ['GET'])]
    public function show(Dish $dish, ?Menu $menu = null): Response
    {
        return $this->render('pages/management/dish/show.html.twig', [
            'dish' => $dish,
            'menu' => $menu
        ]);
    }


    #[Route('/{id}/toggle-active', name: 'app_management_dish_toggle_active', methods: ['POST'])]
    public function toggleActive(Dish $dish, Request $request, EntityManagerInterface $em,  MenuRepository $menuRepository): Response
    {
        if (!$this->isCsrfTokenValid('toggle-dish-' . $dish->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }


        if ($dish->isActive() && $menuRepository->isDishUsedInActiveMenu($dish)) {
            $this->addFlash('warning', 'Impossible de désactiver le plat "' . $dish->getTitle() . '"  car il est utilisé dans un ou plusieurs menus actifs');
            
            return $this->redirectToRoute('app_management_dish_index');
        }

        $dish->setIsActive(!$dish->isActive());

        $em->flush();

        if ($dish->isActive()) {
            $this->addFlash('success', 'Le plat "' . $dish->getTitle() . '" a bien été activé');
        } else {
            $this->addFlash('success', 'Le plat "' . $dish->getTitle() . '" a bien été désactivé');
        }

        return $this->redirectToRoute('app_management_dish_index');
    }

    

    #[Route('/{id}/edit', name: 'app_management_dish_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[Route('/menu/{menu}/dish/{id}/edit', name: 'app_management_dish_edit_with_menu', requirements: ['menu' => '\d+', 'id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(#[MapEntity(id: 'id')] Dish $dish, Request $request, EntityManagerInterface $em, #[MapEntity(id: 'menu')] ?Menu $menu = null): Response 
    {
        $form = $this->createForm(DishFormType::class, $dish);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            $photo = $form->get('photo')->getData();

            if ($photo) {
                $newFilename = uniqid() . '.' . $photo->guessExtension();

                $photo->move(
                    $this->getParameter('kernel.project_dir') . '/public/uploads/dishes',
                    $newFilename
                );

                $dish->setPhotoPath($newFilename);
            }

            $em->flush();

            $this->addFlash('success', 'Le plat "' . $dish->getTitle() . '" a bien été enregistré');

            if ($menu) {
                return $this->redirectToRoute('app_management_dish_show_with_menu', [
                    'menu' => $menu->getId(),
                    'id' => $dish->getId()
                ]);
            }

            return $this->redirectToRoute('app_management_dish_show', [
                'id' => $dish->getId()
            ]);
        }

        return $this->render('pages/management/dish/edit.html.twig', [
            'dish' => $dish,
            'form' => $form,
            'menu' => $menu
        ]);
    }


}