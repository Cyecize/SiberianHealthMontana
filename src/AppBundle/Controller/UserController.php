<?php
/**
 * Created by PhpStorm.
 * User: cyecize
 * Date: 25.4.2018 г.
 * Time: 17:48
 */

namespace AppBundle\Controller;

use AppBundle\Constant\Config;
use AppBundle\Entity\Notification;
use AppBundle\Entity\Township;
use AppBundle\Entity\User;
use AppBundle\Entity\UserAddress;
use AppBundle\Entity\UserPasswordChange;
use AppBundle\Form\UserAddressType;
use AppBundle\Form\UserPasswordType;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class UserController extends AbstractController
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    private function isUserPrivileged(User $user)
    {
        if ($user->getAuthorityLevel() <= Config::$ADMIN_USER_LEVEL)
            return true;
        return false;
    }

    #[Route('/user/profile/show', name: 'profile_page')]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function indexAction(Request $request)
    {
        $user = $this->getUser();
        $addresses = $this->entityManager->getRepository(UserAddress::class)->findBy(array('userId' => $user->getId()));
        $error = $request->get('error');
        $success = $request->get('success');

        $passwordForm = $this->createForm(UserPasswordType::class);

        return $this->render('user-related/profile-page.html.twig', [
            'addresses' => $addresses,
            'error' => $error,
            'success' => $success,
            'changePasswordForm' => $passwordForm->createView(),
        ]);
    }

    #[Route('/user/profile/show/{userId}', name: 'show_user_info', defaults: ['userId' => null])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function showUserInfo($userId)
    {
        if ($userId == null)
            return $this->redirectToRoute('homepage');
        $user = $this->entityManager->getRepository(User::class)->findOneBy(array('id' => $userId));
        if ($user == null)
            $user = $this->entityManager->getRepository(User::class)->findOneBy(array('username' => $userId));
        if ($user == null)
            return $this->redirectToRoute('homepage');

        $addresses = $this->entityManager->getRepository(UserAddress::class)->findBy(array('userId' => $user->getId()));

        return $this->render('user-related/profile-page-details.html.twig', array(
            'user' => $user,
            'isAppUserAdmin' => $this->isUserPrivileged($this->getUser()),
            'addresses' => $addresses,
        ));
    }

    #[Route('/user/address/add', name: 'add_address', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function addAddressAction(Request $request)
    {
        $user = $this->getUser();
        $address = new UserAddress();
        $address->setUserId($user->getId());

        $redirection = $request->get('redirect');
        if ($redirection == null)
            $redirection = "profile";
        $redirections = [
            'checkout' => 'shopping_cart_checkout',
            'profile' => 'profile_page'
        ];

        $form = $this->createForm(UserAddressType::class, $address);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {

            try {
                $address = $this->createAddress($address);
            } catch (Exception $e) {
                return $this->redirectToRoute($redirections[$redirection], ['error' => $e->getMessage()]);
            }

            $entityManager = $this->entityManager;
            $entityManager->persist($address);
            $entityManager->flush();
        }

        return $this->redirectToRoute($redirections[$redirection], ['success' => "Успешно добавен адрес"]);
    }

    #[Route('/user/address/find/{id}', name: 'get_single_address', defaults: ['id' => null], methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function getAddressAction($id)
    {
        $result = ['status' => 0, 'message' => null, 'address' => null];
        $user = $this->getUser();

        if ($id == null) {
            $result['status'] = 404;
            $result['message'] = "Cannot have null id";
            goto escape;
        }

        $addr = $this->entityManager->getRepository(UserAddress::class)->findOneBy(array('id' => $id));
        if ($addr == null) {
            $result['status'] = 404;
            $result['message'] = "Invalid Id";
            goto escape;
        }

        if ($addr->getUserId() != $user->getId()) {
            $result['status'] = 403;
            $result['message'] = "You don't have the rights";
            goto escape;
        }

        $addressObj = ['id' => $addr->getId(), 'fullName' => $addr->getFullName(), 'address' => $addr->getAddress(), 'postCode' => $addr->getPostCode(), 'townshipId' => $addr->getTownshipId(),
            'phoneNumber' => $addr->getPhoneNumber(), 'residential' => $addr->getResidential()];


        $result['status'] = 200;
        $result['message'] = "OK";
        $result['address'] = $addressObj;

        escape:

        $result = json_encode($result);
        return $this->render('queries/generic-query-aftermath-message.twig', [
            'error' => $result,
        ]);
    }

    #[Route('/user/address/edit/{addressId}', name: 'edit_address', defaults: ['addressId' => null], methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function editAddressAction(Request $request, $addressId)
    {
        $user = $this->getUser();
        $addressToEdit = $this->entityManager->getRepository(UserAddress::class)->findOneBy(array('id' => $addressId));
        $redirection = $request->get('redirect');
        if ($redirection == null)
            $redirection = "profile";
        $redirections = [
            'checkout' => 'shopping_cart_checkout',
            'profile' => 'profile_page'
        ];

        if ($addressToEdit == null || $user->getId() != $addressToEdit->getUserId()) {
            return $this->redirectToRoute($redirections[$redirection], ['error' => "Имаше проблем с редакцията!"]);
        }

        $address = new UserAddress();
        $form = $this->createForm(UserAddressType::class, $address);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            try {
                $address = $this->createAddress($address);

                $addressToEdit->setTownship($address->getTownShip());
                $addressToEdit->setFullName($address->getFullName());
                $addressToEdit->setPostCode($address->getPostCode());
                $addressToEdit->setResidential($address->getResidential());
                $addressToEdit->setPhoneNumber($address->getPhoneNumber());
                $addressToEdit->setTownshipId($address->getTownshipId());
                $addressToEdit->setAddress($address->getAddress());

                $entityManager = $this->entityManager;
                $entityManager->persist($addressToEdit);
                $entityManager->flush();

                return $this->redirectToRoute($redirections[$redirection], ['success' => "Успешно редактирахте вашия адрес"]);
            } catch (Exception $e) {
                return $this->redirectToRoute($redirections[$redirection], ['error' => $e->getMessage()]);
            }
        }

        return $this->redirectToRoute($redirections[$redirection], ['error' => 'Имаше грешка с изпращането на формата. Ако продължавате да имате този проблем, свържете се с нас']);
    }

    #[Route('/user/address/remove/{addressId}', name: 'remove_address', defaults: ['addressId' => null])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function removeAddressAction($addressId)
    {
        $user = $this->getUser();
        $address = $this->entityManager->getRepository(UserAddress::class)->findOneBy(array('id' => $addressId));
        if ($address == null || $address->getUserId() != $user->getId()) {
            return $this->redirectToRoute('profile_page', ['error' => "Имаше проблем при изтриването! Ако проблемът продължава, свържете се с нас"]);
        }

        $entityManager = $this->entityManager;
        $entityManager->remove($address);
        $entityManager->flush();

        return $this->redirectToRoute('profile_page', ['success' => "Успешно премахнахте ваш адрес!"]);
    }

    #[Route('/user/password/change', name: 'change_password', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function changePasswordAction(Request $request, UserPasswordHasherInterface $passwordHasher)
    {
        $appUser = $this->getUser();
        $user = $this->entityManager->getRepository(User::class)->findOneBy(array('id' => $appUser->getId()));

        $pass = new UserPasswordChange();
        $form = $this->createForm(UserPasswordType::class, $pass);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!password_verify($pass->getOldPassword(), $user->getPassword())) {
                return $this->redirectToRoute('profile_page', ['error' => "Неправилна парола"]);
            }
            if (!$pass->isPasswordsSame()) {
                return $this->redirectToRoute('profile_page', ['error' => "Паролите не съвпадат"]);
            }
            if (strlen($pass->getNewPassword()) < 6) {
                return $this->redirectToRoute('profile_page', ['error' => "Въведете парола с поне 6 знака"]);
            }

            $hashedPassword = $passwordHasher->hashPassword($user, $pass->getNewPassword());
            $user->setPassword($hashedPassword);

            $entityManager = $this->entityManager;
            $entityManager->persist($user);
            $entityManager->flush();

            return $this->redirectToRoute("security_logout");
        } else {
            return $this->redirectToRoute('profile_page', ['error' => "Имаше проблем с изпращането на формата. Ако продължите да получавате тази грешка, свържете се с нас"]);
        }
    }

    #[Route('/user/destroy', name: 'remove_profile')]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function removeProfileAction(Request $request, TokenStorageInterface $tokenStorage)
    {
        $appUser = $this->getUser();
        $user = $this->entityManager->getRepository(User::class)->findOneBy(['id' => $appUser->getId()]);
        $cart = $user->getCart();

        $confirmation = $request->get('conf');
        if ($confirmation != 'yes')
            return $this->render('queries/generic-query-aftermath-message.twig',
                [
                    'error' => 'account NOT',
                ]);

        $addresses = $this->entityManager->getRepository(UserAddress::class)->findBy(array('userId' => $user->getId()));

        $entityManager = $this->entityManager;
        if ($cart !== null) {
            $entityManager->remove($cart);
        }
        $entityManager->remove($user);
        foreach ($addresses as $address)
            $entityManager->remove($address);
        $entityManager->flush();
        $tokenStorage->setToken(null);

        return $this->render('queries/generic-query-aftermath-message.twig',
            [
                'error' => 'account removed',
            ]);
    }

    #[Route('/user/notifications/request', name: 'get_notifications')]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function loadNotificationsAction()
    {
        $user = $this->getUser();
        $notifications = $this->entityManager->getRepository(Notification::class)->findBy(array('targetId' => $user->getId()));

        return $this->render('user-related/templates/notification-update-result.html.twig',
            [
                'notis' => $notifications,
            ]);
    }

    #[Route('/user/notifications/mobile', name: 'get_mobile_notifications')]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function mobileNotificationsAction()
    {
        $user = $this->getUser();
        $notifications = $this->entityManager->getRepository(Notification::class)->findBy(array('targetId' => $user->getId()));

        return $this->render('user-related/notifications-mobile.html.twig',
            [
                'notis' => $notifications,
            ]);
    }

    #[Route('/user/notifications/remove-all', name: 'remove_notifications')]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function removeAllNotisAction()
    {
        $notifications = $this->entityManager->getRepository(Notification::class)->findBy(array('targetId' => $this->getUser()->getId()));
        if ($notifications != null) {
            $entityManager = $this->entityManager;
            foreach ($notifications as $notification)
                $entityManager->remove($notification);
            $entityManager->flush();
        }

        return $this->render('user-related/templates/notification-update-result.html.twig',
            [
                'notis' => null,
            ]);
    }

    #[Route('/user/notifications/remove', name: 'remove_single_notification')]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function removeSingleNotificationAction(Request $request)
    {
        $id = $request->get('notificationId');
        $notification = $this->entityManager->getRepository(Notification::class)->findOneBy(array('id' => $id));
        if ($notification != null && $notification->getTargetId() == $this->getUser()->getid()) {
            $entityManager = $this->entityManager;
            $entityManager->remove($notification);
            $entityManager->flush();
        }

        return $this->redirectToRoute('get_notifications');
    }

    #[Route('/user/notifications/view/{notificationId}', name: 'view_single_notification', defaults: ['notificationId' => null])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function viewSingleNotification(Request $request, $notificationId)
    {
        $user = $this->getUser();
        $notification = $this->entityManager->getRepository(Notification::class)->findOneBy(array('id' => $notificationId));
        if ($notification == null || $user->getId() != $notification->getTargetId())
            return $this->redirectToRoute('homepage');

        return $this->render('user-related/single-notification-view.html.twig',
            [
                'notification' => $notification,
            ]);
    }

    private function createAddress(UserAddress $address): UserAddress
    {
        if (!$address->isAddressValid())
            throw new Exception("Навалиден адрес! Попълнете всички полета");
        $township = $this->entityManager->getRepository(Township::class)->findOneBy(array('id' => $address->getTownshipId()));
        if ($township == null)
            throw new Exception("Навалиден адрес! Тази област не съществува");
        $address->setTownship($township);
        return $address;
    }
}