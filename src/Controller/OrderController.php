<?php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\Menu;
use App\Entity\User;

use App\Form\OrderFormType;

use App\Repository\MenuRepository;
use App\Repository\OrderRepository;
use App\Repository\OrderStatusHistoryRepository;
use App\Repository\CompanyRepository;

use App\Enum\OrderStatus;

use App\Service\StockMenuService;
use App\Service\OpeningHoursService;
use App\Service\OrderBuilderService;
use App\Service\OrderValidationService;
use App\Service\DeliveryRouteService;
use App\Service\OrderPricingService;
use App\Service\OrderFinalizationService;
use App\Service\MailService;
use App\Service\OrderUpdateService;
use App\Service\OrderCancellationService;

use App\Constant\AppConstant;

use Doctrine\ORM\EntityManagerInterface;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Form\FormError;



#[Route('/order')]
class OrderController extends AbstractController
{

    public function __construct(
        private StockMenuService $stockMenuService, 
        private OrderBuilderService $orderBuilderService,
        private OpeningHoursService $openingHoursService, 
        private OrderValidationService $orderValidationService, 
        private OrderFinalizationService $orderFinalizationService,
        private OrderPricingService $orderPricingService,
        private DeliveryRouteService $deliveryRouteService, 
        private MailService $mailService,
        private OrderUpdateService $orderUpdateService,
        private OrderCancellationService $orderCancellationService
        ) {}


    #[Route('/new', name: 'app_order_new', methods: ['GET', 'POST'])]
    #[Route('/new/{id}', name: 'app_order_new_with_menu', methods: ['GET', 'POST'])]
    public function new(?Menu $menu, Request $request, EntityManagerInterface $em, SessionInterface $session): Response 
    {
        if (!$this->isGranted('ROLE_USER')) {
            $this->addFlash('warning', 'Connectez-vous ou créez un compte pour passer votre commande');
            
            return $this->redirectToRoute('app_login');
        }

        if ($menu) {

            if (!$menu->isActive()) {
                $this->addFlash('warning', 'Ce menu n’est plus disponible. Découvrez nos autres menus.');

                return $this->redirectToRoute('app_menu_index');
            }

            $stockAlert = $this->stockMenuService->getStockAlert($menu);

            if ($stockAlert) {
                $this->addFlash($stockAlert['type'], $stockAlert['message']);

                return $this->redirectToRoute('app_menu_show', [
                    'id' => $menu->getId()
                ]);
            }
        }
      
        $order = new Order();

        /** @var User $user */
        $user = $this->getUser();
        $this->orderBuilderService->fillFromUser($order, $user);
    
        $stockAlert = null;

        if ($menu) {
            $this->orderBuilderService->fillFromMenu($order,$menu);
        }

        $form = $this->createForm(OrderFormType::class, $order);

        $form->handleRequest($request);

        if ($form->isSubmitted()) {

            $order = $form->getData();
            $menu = $form->get('menu')->getData();

            if ($menu) {
                //nb people
                $numberOfPeople = $order->getNumberOfPeople();

                //Requested Service Date
                $serviceDate = $form->get('serviceDate')->getData();
                $requestedTime = $form->get('requestedTime')->getData();

                //Validation
                $errors = $this->orderValidationService->validate(
                    $menu, 
                    $numberOfPeople, 
                    $serviceDate,
                    $requestedTime);

                foreach ($errors as $error) {
                    $form
                        ->get($error['field'])
                        ->addError(new FormError($error['message']));
                }
            }

            
            if ($form->isValid()) {


                $summary = $session->get('order_summary');

                if (
                    !$summary ||
                    $summary['menuId'] != $menu->getId() ||
                    $summary['numberOfPeople'] != $numberOfPeople ||
                    $summary['serviceDate'] != $serviceDate->format('Y-m-d') ||
                    $summary['requestedTime'] != substr($requestedTime, 0, 5)
                ) {
                    $this->addFlash('warning', 'Votre récapitulatif n’est plus à jour. Veuillez vérifier votre commande.');

                    return $this->redirectToRoute('app_order_new');
                }

                $now = new \DateTimeImmutable();

                $this->orderFinalizationService->finalizeOrder(
                    $order, 
                    $menu, 
                    $serviceDate,
                    $requestedTime,
                    $summary, 
                    $now
                );

                $statusHistory = $this->orderFinalizationService->createInitialStatusHistory($order, $now);

                $em->persist($order);
                $em->persist($statusHistory);
                $em->flush();


                // sending a mail
                $success = $this->mailService->sendMail($order->getCustomerEmailAtOrder(), 'Confirmation de votre commande', 'emails/order/order_confirmation.html.twig',
                    ['order' => $order]
                );

                if (!$success) {
                    $this->addFlash(
                        'warning',
                        "Merci pour votre commande !\n
                        Votre commande n°" . $order->getOrderNumber() . " a bien été enregistrée, mais l’email de confirmation n’a pas pu être envoyé."
                    );
                } else {
                    $this->addFlash(
                        'success',
                        "Merci pour votre commande !\n
                        Votre commande n°" . $order->getOrderNumber() . " a bien été enregistrée.\n
                        Un email de confirmation vous a été envoyé."
                    );
                }

               

                return $this->redirectToRoute('app_order_show', [
                    'id' => $order->getId()
                ]);

            }
        }

        return $this->render('pages/order/new.html.twig', [
            'form' => $form->createView(),
            'order' => $order,
            'menu' => $menu,
            'stockAlert' => $stockAlert,
            'groupDiscountPercent' => AppConstant::GROUP_DISCOUNT_PERCENT
        ]);
    }


    #[Route('/menu-preview', name: 'app_order_menu_preview', methods: ['POST'])]
    public function menuPreview(Request $request, MenuRepository $menuRepository, StockMenuService $stockMenuService): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $menuId = $data['menuId'];

        $menu = $menuRepository->find($menuId);

        if (!$menu) {
            return $this->json([
                'success' => false,
                'message' => 'Le menu sélectionné n\'existe plus'
            ], 400);
        }

        if (!$menu->isActive()) {
            return $this->json([
                'success' => false,
                'message' => 'Ce menu n’est plus disponible. Découvrez nos autres menus.'
            ], 400);
        }

        return $this->json([
            'success' => true,
            'menu_html' => $this->renderView('pages/menu/_menu_preview.html.twig', [
                'menu' => $menu,
                'order' => null,
                'stockAlert' => $stockMenuService->getStockAlert($menu)
            ]),
        ]);
    }


    #[Route('/summary', name: 'app_order_summary', methods: ['POST'])]
    public function summary(Request $request, MenuRepository $menuRepository, OrderRepository $orderRepository, CompanyRepository $companyRepository, SessionInterface $session): JsonResponse 
    {
        if (!$this->isGranted('ROLE_USER')) {
            return $this->json([
                'success' => false,
                'message' => 'Vous devez être connecté'
            ], 403);
        }

        $data = json_decode($request->getContent(), true);


        $currentNumberOfPeople = 0;

        $order = null;

        if (!empty($data['orderId'])) {
            $order = $orderRepository->find($data['orderId']);

            if (!$order || $order->getUser() !== $this->getUser()) {
                return $this->json([
                    'success' => false,
                    'message' => 'Cette commande est introuvable'
                ], 400);
            }

            if ($order->getOrderStatus() !== OrderStatus::PENDING) {
                return $this->json([
                    'success' => false,
                    'message' => 'Cette commande ne peut plus être modifiée'
                ], 400);
            }

            $menu = $order->getMenu();

            if (!$menu->isActive()) {
                return $this->json([
                    'success' => false,
                    'message' => 'Ce menu n’est plus disponible. Votre commande ne peut donc plus être modifiée. Pour toute question, veuillez contacter notre équipe.'
                ], 400);
            }

            $currentNumberOfPeople = $order->getNumberOfPeople();

        } else {
            $menuId = $data['menuId'];
            $menu = $menuRepository->find($menuId);

            if (!$menu) {
                return $this->json([
                    'success' => false,
                    'message' => 'Le menu sélectionné n\'existe plus'
                ], 400);
            }

            if (!$menu->isActive()) {
                return $this->json([
                    'success' => false,
                    'message' => 'Ce menu n’est plus disponible. Découvrez nos autres menus.'
                ], 400);
            }
        }

        $menuId = $menu->getId();

        $serviceDate = new \DateTimeImmutable($data['serviceDate']);
        $requestedTime = $data['requestedTime'];
        $numberOfPeople = (int) $data['people'];
    

        $timeSlotChanged = true;

        if ($order) {
            $oldServiceDate = $order->getRequestedDeliveryAt()->format('Y-m-d');
            $oldRequestedTime = $order->getRequestedDeliveryAt()->format('H:i');

            if (
                $serviceDate->format('Y-m-d') === $oldServiceDate
                && substr($requestedTime, 0, 5) === $oldRequestedTime
            ) {
                $timeSlotChanged = false;
            }
        }

        $errors = $this->orderValidationService->validate(
            $menu,
            $numberOfPeople,
            $serviceDate,
            $requestedTime,
            $currentNumberOfPeople,
            $order,
            $timeSlotChanged
        );

        if ($errors) {
            $messages = [];

            foreach ($errors as $error) {
                $messages[] = $error['message'];
            }

            return $this->json([
                'success' => false,
                'message' => implode(' - ', $messages)
            ], 400);
        }


        
        //calculate distance between company and service address

        $serviceAddress = $data['address'];
        
        $actualFullServiceAddress  = $data['address']['street'] . ' ' . $data['address']['zip'] . ' ' . $data['address']['city'];


        $company = $companyRepository->getCompany();

        if (
            $order
            && $actualFullServiceAddress === $order->getFullServiceAddress()
            && $company->getAddress() === $order->getCompanyAddressAtOrder()
            && $company->getZipCode() === $order->getCompanyZipCodeAtOrder()
            && $company->getCity() === $order->getCompanyCityAtOrder()
        ) {
            $distance = $order->getDeliveryDistanceAtOrder();

            $coordinates = [
                'company' => [
                    'lat' => $order->getCompanyLatAtOrder(),
                    'lng' => $order->getCompanyLngAtOrder()
                ],
                'client' => [
                    'lat' => $order->getDeliveryLatAtOrder(),
                    'lng' => $order->getDeliveryLngAtOrder()
                ]
            ];

        } else {
            try {
                $route = $this->deliveryRouteService->getRouteData($serviceAddress);
            } catch (\RuntimeException $e) {
                $message = 'Le service de calcul de distance est momentanément indisponible';

                if ($e->getMessage() === 'GEOCODING_ERROR') {
                    $message = 'Adresse introuvable. Veuillez vérifier l’adresse renseignée.';
                }

                return $this->json([
                    'success' => false,
                    'message' => $message,
                    'blocking' => true
                ], 400);
            }
            
            $distance = $route['distance'];   
            
            if ($distance > AppConstant::MAX_DELIVERY_DISTANCE_KM) {
                return $this->json([
                    'success' => false,
                    'message' => 'Nous livrons uniquement dans un rayon de '
                    . AppConstant::MAX_DELIVERY_DISTANCE_KM . ' km autour de notre établissement',
                    'blocking' => true
                ],400);
            }
            $coordinates = $route['coordinates'];   
        }
            
        
        $customer = $data['customer'];
        $deliveryInstructions = $data['deliveryInstructions'] ?? null;
        
    

        //calculate prices
        $pricing = $this->orderPricingService->calculatePricesForOrder(
            $menu,
            $numberOfPeople,
            $distance,
            $order
        );

        //stock datas in session for next step (order confirmation)
        $session->set('order_summary', [
            'orderId' => $data['orderId'] ?? null,
            'customer' => $customer,
            'serviceAddress' => $serviceAddress,
            'deliveryInstructions' => $deliveryInstructions,
            'serviceDate' => $serviceDate->format('Y-m-d'),
            'requestedTime' => $requestedTime,
            'menuId' => $menuId,
            'numberOfPeople' => $numberOfPeople,
            'coordinates' => $coordinates,
            'distance' => $distance,
            'pricing' => $pricing
        ]);

        return $this->json([
            'success' => true,
            'summary_html' => $this->renderView('pages/order/_summary.html.twig', [
                'customer' => $customer,
                'serviceAddress' => $serviceAddress,
                'deliveryInstructions' => $deliveryInstructions,
                'serviceDate' => $serviceDate,
                'requestedTime' => $requestedTime,
                'menu' => $menu,
                'order' => $order,
                'pricing' => $pricing,
                'groupDiscountPercent' => AppConstant::GROUP_DISCOUNT_PERCENT,
                'numberOfPeople' => $numberOfPeople,

            ])
        ]);
    }


    #[Route('/available-times', name: 'app_order_available_times', methods: ['POST'])]
    public function availableTimes(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $serviceDate = $data['serviceDate'];

        try {
            $date = new \DateTimeImmutable($serviceDate);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Date invalide'
            ], 400);
        }

       
        $hoursData = $this->openingHoursService->getOpeningHoursForDate($date);

        if (!$hoursData['isOpen']) {
            return $this->json([
                'success' => false,
                'isOpen' => false,
                'message' => $hoursData['message'],
                'reason' => $hoursData['reason']
            ], 400);
        }

        return $this->json([
            'success' => true,
            'isOpen' => true,
            'openingHoursText' => $hoursData['openingHoursText'],
            'reason' => $hoursData['reason']
        ]);

    }

    #[Route('/{id}', name: 'app_order_show',  requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Order $order, OrderStatusHistoryRepository $orderStatusHistoryRepository): Response
    {

        if (!$this->isGranted('ROLE_USER')) {
            $this->addFlash(
                'warning',
                'Connectez-vous pour consulter votre commande'
            );

            return $this->redirectToRoute('app_login');
        }

        /** @var User $user */
        $user = $this->getUser();

        if ($order->getUser() !== $user) {
            $this->addFlash('danger', 'Vous ne pouvez pas accéder à cette commande');
            return $this->redirectToRoute('app_order_my_orders');
        }

        $canEdit = $order->getOrderStatus() === OrderStatus::PENDING;
        
        $statusHistory = $orderStatusHistoryRepository->findByOrder($order);
        
        return $this->render('pages/order/show.html.twig', [
            'order' => $order,
            'canEdit' => $canEdit,
            'statusHistory' => $statusHistory
        ]);
    }

    
    #[Route('/my-orders', name: 'app_order_my_orders', methods: ['GET'])]
    public function myOrders(OrderRepository $orderRepository): Response
    {
        if (!$this->isGranted('ROLE_USER')) {
            $this->addFlash(
                'warning',
                'Connectez-vous pour accéder à vos commandes'
            );

            return $this->redirectToRoute('app_login');
        }

        /** @var User $user */
        $user = $this->getUser();

        $orders = $orderRepository->findBy(
            ['user' => $user],
            ['createdAt' => 'DESC']
        );

    
        return $this->render('pages/order/my_orders.html.twig', [
            'orders' => $orders
        ]);
    }


    #[Route('/{id}/edit', name: 'app_order_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Order $order, Request $request, EntityManagerInterface $em, SessionInterface $session): Response
    {
        if (!$this->isGranted('ROLE_USER')) {
            $this->addFlash(
                'warning',
                'Connectez-vous pour modifier votre commande'
            );

            return $this->redirectToRoute('app_login');
        }

        /** @var User $user */
        $user = $this->getUser();

        if ($order->getUser() !== $user) {
            $this->addFlash('danger', 'Vous ne pouvez pas modifier cette commande');
            return $this->redirectToRoute('app_order_my_orders');
        }

        if ($order->getOrderStatus() !== OrderStatus::PENDING) {
            $this->addFlash(
                'warning',
                'Cette commande ne peut plus être modifiée'
            );

            return $this->redirectToRoute('app_order_show', ['id' => $order->getId()]);
        }

        $form = $this->createForm(OrderFormType::class, $order, [
            'edit' => true,
        ]);

        $form->get('serviceDate')->setData($order->getRequestedDeliveryAt());
        $form->get('requestedTime')->setData($order->getRequestedDeliveryAt()->format('H:i:s'));

        $oldNumberOfPeople = $order->getNumberOfPeople();
        $oldServiceDate = $order->getRequestedDeliveryAt()->format('Y-m-d');
        $oldRequestedTime = $order->getRequestedDeliveryAt()->format('H:i');

        $form->handleRequest($request);


        if ($form->isSubmitted()) {

            $order = $form->getData();
            $menu = $order->getMenu();

            $numberOfPeople = $order->getNumberOfPeople();
            $currentNumberOfPeople = $oldNumberOfPeople;

            
            $serviceDate = $form->get('serviceDate')->getData();
            $requestedTime = $form->get('requestedTime')->getData();
            
            $timeSlotChanged = false;

            if ($serviceDate->format('Y-m-d') !== $oldServiceDate) {
                $timeSlotChanged = true;
            }

            if (substr($requestedTime, 0, 5) !== $oldRequestedTime) {
                $timeSlotChanged = true;
            }
     
            // Validation
            $errors = $this->orderValidationService->validate(
                $menu,
                $numberOfPeople,
                $serviceDate,
                $requestedTime,
                $currentNumberOfPeople, 
                $order,
                $timeSlotChanged
            );

            foreach ($errors as $error) {
                $form
                    ->get($error['field'])
                    ->addError(new FormError($error['message']));
            }

            if ($form->isValid()) {

                $summary = $session->get('order_summary');
                if (
                    !$summary ||
                    $summary['orderId'] != $order->getId() ||
                    $summary['menuId'] != $menu->getId() ||
                    $summary['numberOfPeople'] != $numberOfPeople ||
                    $summary['serviceDate'] != $serviceDate->format('Y-m-d') ||
                    $summary['requestedTime'] != substr($requestedTime, 0, 5)
                ) {
                    $this->addFlash('warning', 'Votre récapitulatif n’est plus à jour. Veuillez vérifier votre commande.');

                    return $this->redirectToRoute('app_order_edit', [
                        'id' => $order->getId()
                    ]);
                }


                $this->orderUpdateService->updateOrder(
                    $order,
                    $summary,
                    $serviceDate,
                    $requestedTime
                );

                // Stock management
                $difference = $numberOfPeople - $currentNumberOfPeople;

                $menu->setRemainingQuantity(
                    $menu->getRemainingQuantity() - $difference
                );

                $em->persist($order);
                $em->flush();

                $session->remove('order_summary');

                $this->addFlash(
                    'success',
                    "Votre commande n°" . $order->getOrderNumber() . " a bien été modifiée"
                );

                return $this->redirectToRoute('app_order_show', [
                    'id' => $order->getId()
                ]);
            }
        }

        return $this->render('pages/order/edit.html.twig', [
            'order' => $order,
            'form' => $form
        ]);
      
    }


    #[Route('/{id}/cancel', name: 'app_order_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function cancel(Order $order, Request $request, EntityManagerInterface $em): Response
    {
    
        if (!$this->isGranted('ROLE_USER')) {
            $this->addFlash(
                'warning',
                'Connectez-vous pour annuler votre commande'
            );

            return $this->redirectToRoute('app_login');
        }

        if (!$this->isCsrfTokenValid('cancel'.$order->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        } 
        

        /** @var User $user */
        $user = $this->getUser();

        if ($order->getUser() !== $user) {
            $this->addFlash('danger', 'Vous ne pouvez pas annuler cette commande');

            return $this->redirectToRoute('app_order_my_orders');
        }

        if ($order->getOrderStatus() !== OrderStatus::PENDING) {
            $this->addFlash(
                'warning',
                'Cette commande ne peut plus être annulée'
            );

            return $this->redirectToRoute('app_order_show', [
                'id' => $order->getId()
            ]);
        }

        $now = new \DateTimeImmutable();
        $this->orderCancellationService->cancel($order, $now);
        $statusHistory = $this->orderCancellationService->createStatusHistory($order, $now);
        $cancellation = $this->orderCancellationService->createCancellation($order);
        
        $em->persist($order);
        $em->persist($statusHistory);
        $em->persist($cancellation);

        $em->flush();

        $this->addFlash(
            'success',
            'La commande ' . $order->getOrderNumber() . ' a été annulée avec succès'
        );

        return $this->redirectToRoute('app_order_show', [
            'id' => $order->getId()
        ]);

    }


}
