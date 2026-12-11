<?php

namespace App\Controller\Management;

use App\Form\OpeningHoursFormType;
use App\Constant\AppConstant;
use App\Repository\OpeningHoursRepository;
use App\Repository\OpeningHoursExceptionRepository;

use App\Service\OpeningHoursValidationService;
use Symfony\Component\Form\FormError;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;




#[Route('/management/opening-hours')]
class OpeningHoursController extends AbstractController
{
    #[Route('', name: 'app_management_opening_hours_index', methods: ['GET'])]
        public function index(OpeningHoursRepository $openingHoursRepository, OpeningHoursExceptionRepository $exceptionRepository): Response 
        {
            $openingHours = $openingHoursRepository->findAllOrderedByDay();
            $exceptions = $exceptionRepository->findUpcomingExceptions();

            return $this->render('pages/management/opening-hours/index.html.twig', [
                'openingHours' => $openingHours,
                'exceptions' => $exceptions,
                'daysOfWeek' => AppConstant::DAYS_OF_WEEK,
            ]);
        }


    #[Route('/usual/edit', name: 'app_management_opening_hours_edit', methods: ['GET', 'POST'])]
    public function edit(OpeningHoursRepository $openingHoursRepository, OpeningHoursValidationService $openingHoursValidationService, Request $request, EntityManagerInterface $em): Response 
    {
        $openingHours = $openingHoursRepository->findAllOrderedByDay();

        $formBuilder = $this->createFormBuilder();

        foreach ($openingHours as $hours) {
            $formBuilder->add('day_' . $hours->getDayOfWeek(), OpeningHoursFormType::class, [
                'data' => $hours,
                'mapped' => false,
            ]);
        }

        $form = $formBuilder->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted()) {

            foreach ($openingHours as $hours) {
                $dayForm = $form->get('day_' . $hours->getDayOfWeek());

                $errors = $openingHoursValidationService->validateHours(
                    $hours->isOpen(),
                    $hours->getMorningStart(),
                    $hours->getMorningEnd(),
                    $hours->getEveningStart(),
                    $hours->getEveningEnd(),
                );

                foreach ($errors as $field => $message) {
                    if ($field === 'isOpen') {
                        $dayForm->addError(new FormError($message));
                    } else {
                        $dayForm->get($field)->addError(new FormError($message));
                    }
                }
            }

            if ($form->isValid()) {

                foreach ($openingHours as $hours) {
                    if (!$hours->isOpen()) {
                        $hours->setMorningStart(null);
                        $hours->setMorningEnd(null);
                        $hours->setEveningStart(null);
                        $hours->setEveningEnd(null);
                    }
                }

                $em->flush();

                $this->addFlash('success', 'Les horaires d’ouverture habituels ont bien été enregistrés');

                return $this->redirectToRoute('app_management_opening_hours_index');
            }
        }

        return $this->render('pages/management/opening-hours/usual/edit.html.twig', [
            'form' => $form,
            'openingHours' => $openingHours,
            'daysOfWeek' => AppConstant::DAYS_OF_WEEK,
        ]);
    }
}