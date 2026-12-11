<?php

namespace App\Controller\Management;

use App\Entity\OpeningHoursException;
use App\Form\OpeningHoursExceptionFormType;

use App\Service\OpeningHoursValidationService;

use Symfony\Component\Form\FormError;


use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/management/opening-hours/exceptional')]
class OpeningHoursExceptionController extends AbstractController
{
    
#[Route('/new', name: 'app_management_opening_hours_exception_new', methods: ['GET', 'POST'])]
public function new(Request $request, EntityManagerInterface $em, OpeningHoursValidationService $openingHoursValidationService): Response 
{
    $exception = new OpeningHoursException();

    $form = $this->createForm(OpeningHoursExceptionFormType::class, $exception);

    $form->handleRequest($request);

    if ($form->isSubmitted()) {

        $errors = $openingHoursValidationService->validateDate($exception->getDate());

        $errors = array_merge($errors, $openingHoursValidationService->validateHours(
            $exception->isOpen(),
            $exception->getMorningStart(),
            $exception->getMorningEnd(),
            $exception->getEveningStart(),
            $exception->getEveningEnd()
        ));

        foreach ($errors as $field => $message) {
            $form->get($field)->addError(new FormError($message));
        }

        if ($form->isValid()) {

            if (!$exception->isOpen()) {
                $exception->setMorningStart(null);
                $exception->setMorningEnd(null);
                $exception->setEveningStart(null);
                $exception->setEveningEnd(null);
            }

            $em->persist($exception);
            $em->flush();

            $this->addFlash('exception_success', 'L’exception du ' . $exception->getDate()->format('d/m/Y') . ' a bien été ajoutée');

            $this->addFlash('exception_highlight', $exception->getId());

            return $this->redirectToRoute('app_management_opening_hours_index', [
                '_fragment' => 'exceptional-opening-hours'
            ]);
        }
    }

    return $this->render('pages/management/opening-hours/exceptional/form.html.twig', [
        'form' => $form,
        'pageTitle' => 'Ajouter une exception',
    ]);
}


    #[Route('/{id}/edit', name: 'app_management_opening_hours_exception_edit', methods: ['GET', 'POST'])]
    public function edit(OpeningHoursException $exception, Request $request, EntityManagerInterface $em, OpeningHoursValidationService $openingHoursValidationService): Response
    {

        $form = $this->createForm(OpeningHoursExceptionFormType::class, $exception);

        $form->handleRequest($request);

        if ($form->isSubmitted()) {

            $errors = $openingHoursValidationService->validateDate($exception->getDate());

            $errors = array_merge($errors, $openingHoursValidationService->validateHours(
                $exception->isOpen(),
                $exception->getMorningStart(),
                $exception->getMorningEnd(),
                $exception->getEveningStart(),
                $exception->getEveningEnd()
            ));

            foreach ($errors as $field => $message) {
                $form->get($field)->addError(new FormError($message));
            }

            if ($form->isValid()) {

                if (!$exception->isOpen()) {
                    $exception->setMorningStart(null);
                    $exception->setMorningEnd(null);
                    $exception->setEveningStart(null);
                    $exception->setEveningEnd(null);
                }

                $em->flush();

                $this->addFlash('exception_success', 'L’exception du ' . $exception->getDate()->format('d/m/Y') . ' a bien été enregistrée');

                $this->addFlash('exception_highlight', $exception->getId());
                

                return $this->redirectToRoute('app_management_opening_hours_index', [
                    '_fragment' => 'exceptional-opening-hours'
                ]);
            }
        }

        return $this->render('pages/management/opening-hours/exceptional/form.html.twig', [
            'form' => $form,
            'pageTitle' => 'Modifier une exception',
            'exception' => $exception
        ]);
    }



    #[Route('/{id}/delete', name: 'app_management_opening_hours_exception_delete', methods: ['POST'])]
    public function delete(OpeningHoursException $exception, Request $request, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete' . $exception->getId(), $request->request->get('_token'))) {
            $em->remove($exception);
            $em->flush();

            $this->addFlash('exception_success', 'L’exception du ' . $exception->getDate()->format('d/m/Y') . ' a bien été supprimée');
        }

        return $this->redirectToRoute('app_management_opening_hours_index', [
            '_fragment' => 'exceptional-opening-hours'
        ]);
    }

}
