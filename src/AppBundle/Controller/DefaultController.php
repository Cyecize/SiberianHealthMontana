<?php

namespace AppBundle\Controller;

use AppBundle\Constant\Config;
use AppBundle\Constant\ConstantValues;
use AppBundle\Entity\HomeFlexBanner;
use AppBundle\Entity\Notification;
use AppBundle\Entity\PasswordRecovery;
use AppBundle\Entity\User;
use AppBundle\Service\DoctrineNotificationManager;
use AppBundle\Service\ProductManager;
use AppBundle\Service\TwigInformer;
use AppBundle\Service\YamlParametersManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class DefaultController extends AbstractController
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    #[Route('/', name: 'homepage')]
    public function indexAction(Request $request, ProductManager $productManager, TwigInformer $informator)
    {
        $informator->setError($request->get('error'));
        $banners = $this->entityManager->getRepository(HomeFlexBanner::class)->findBy(array('hidden' => false));

        $trendingProds = $productManager->getTrendingProducts(ConstantValues::$MAX_PRODUCTS_PER_SLIDE, rand(0, 10));
        $trendingProdsP2 = $productManager->getTrendingProducts(ConstantValues::$MAX_PRODUCTS_PER_SLIDE, rand(10, 20));
        $newProds = $productManager->getNewestProducts(ConstantValues::$MAX_PRODUCTS_PER_SLIDE, rand(0, 50));
        $newProdsP2 = $productManager->getNewestProducts(ConstantValues::$MAX_PRODUCTS_PER_SLIDE, rand(50, 110));

        return $this->render('default/index.html.twig', [
            'flexBanners' => $banners,
            'trendingProds' => $trendingProds,
            'trendingProdsP2' => $trendingProdsP2,
            'newProds' => $newProds,
            'newProdsP2' => $newProdsP2,
        ]);
    }

    #[Route('/contacts', name: 'contacts')]
    public function contactsAction(Request $request, DoctrineNotificationManager $notificationManager)
    {
        $error = null;
        $info = null;

        $name = $request->get('name');
        $email = $request->get('email');
        $message = $request->get('body');

        if ($name != null) {
            if ($email == null || $message == null) {
                $error = "Поля попълнете всички полета!";
                goto escape;
            }

            $msgSkeleton = ConstantValues::$NEW_CONTACT_US_MESSAGE;
            $msg = preg_replace('/{{question}}/', $message, $msgSkeleton);
            $msg = preg_replace('/{{email}}/', $email, $msg);
            $msg = preg_replace('/{{name}}/', $name, $msg);

            $notification = new Notification();
            $notification->setNotificationType("Запитване");
            $notification->setContent($msg);

            $notificationManager->sendToAdmins($notification);

            $info = "Вашето запитване беше изпратено!";
        }

        escape:

        return $this->render("default/contact-us.html.twig",
            [
                'error' => $error,
                'success' => $info,
            ]);
    }

    #[Route('/about-us', name: 'about_us')]
    public function aboutUsPage()
    {
        return $this->render('default/about-us.html.twig');
    }

    #[Route('/user/recover/{userSearchParam}', name: 'recover_user_password', defaults: ['userSearchParam' => null])]
    public function recoverPasswordAction(Request $request, $userSearchParam)
    {
        if ($this->getUser() != null)
            return $this->redirectToRoute('homepage');

        $error = $request->get('error');
        $success = $request->get('success');

        $repo = $this->entityManager->getRepository(User::class);
        $user = null;
        $hiddenMail = "";
        if ($userSearchParam != null) {
            $user = $repo->findOneBy(array('id' => $userSearchParam));
            if ($user == null)
                $user = $repo->findOneBy(array('username' => $userSearchParam));
            if ($user == null)
                $user = $repo->findOneBy(array('email' => $userSearchParam));

            if ($user == null) {
                $error = "Не беше намерен потребител";
                goto escape;
            } else {
                $success = "Потребителя беше намерен";
                $hiddenMail = preg_replace("/.*?@/", "********", $user->getEmail());
            }
        }

        escape:

        return $this->render('user-related/recover-password.html.twig',
            [
                'user' => $user,
                'error' => $error,
                'success' => $success,
                'hiddenMail' => $hiddenMail,
                'searchParam' => $userSearchParam
            ]);
    }

    #[Route('/user/recovery/sendCode/{userId}', name: 'recovery_send_code', defaults: ['userId' => null])]
    public function sendCodeToUserAction($userId, MailerInterface $mailer)
    {
        $user = $this->entityManager->getRepository(User::class)->findOneBy(array('id' => $userId));
        if ($user == null)
            return $this->redirectToRoute('homepage');
        $entityManager = $this->entityManager;

        $passwordRecovery = new PasswordRecovery();
        $passwordRecovery->setUserId($user->getId());

        $entityManager->persist($passwordRecovery);
        $entityManager->flush();

        //send mail
        $message = (new Email())
            ->subject("Забравена парола - Сибирско Здраве - Монтана")
            ->from(new Address(YamlParametersManager::getMailerUsername(), Config::$MAILER_DISPLAY_NAME))
            ->to($user->getEmail())
            ->html($this->renderView(
                'mailing/forgotten-password.html.twig',
                array('user' => $user, 'recoveryCode' => $passwordRecovery->getCode())
            ));

        try {
            $mailer->send($message);
        } catch (TransportExceptionInterface $e) {
            return $this->redirectToRoute('recovery_retrieve_code', ['error' => "Имаше проблем с изпращането на адреса, моля свържете се с нас!"]);
        }
        //end send mail

        return $this->redirectToRoute('recovery_retrieve_code', ['success' => "Кодът за връщане на акаунта ви беше изпратен. Проверете в пощата."]);
    }

    #[Route('/user/recovery/enterCode', name: 'recovery_retrieve_code')]
    public function retrieveCodeAction(Request $request)
    {
        $code = $request->get('code');
        $username = $request->get('username');
        $isCodeValid = false;
        $error = $request->get('error');
        $success = $request->get('success');

        if ($code != null) {
            $passwordRecovery = $this->entityManager->getRepository(PasswordRecovery::class)->findOneBy(array('code' => $code));
            if ($passwordRecovery == null || time() - $passwordRecovery->getTime() > Config::$PASSWORD_RECOVERY_LEASE_TIME || $passwordRecovery->getIsUsed()) {
                $error = "Невалиден или вече употребяван код";
                goto escape;
            }

            $user = $this->entityManager->getRepository(User::class)->findOneBy(array('id' => $passwordRecovery->getUserId()));
            if ($user == null || $username != $user->getUsername()) {
                $error = "Невалидно потребилтеско име!";
                goto escape;
            }

            $isCodeValid = true;
            $success = "Въведете нова парола";
        }

        escape:

        return $this->render('user-related/retreive-code-change-password.html.twig',
            [
                'code' => $code,
                'error' => $error,
                'success' => $success,
                'isCodeValid' => $isCodeValid,
            ]);
    }

    #[Route('/user/recovery/commit/{code}', name: 'recovery_commit_code', defaults: ['code' => null])]
    public function commitRecoverPassword(Request $request, $code, UserPasswordHasherInterface $passwordHasher)
    {
        $passwordRecovery = $this->entityManager->getRepository(PasswordRecovery::class)->findOneBy(array('code' => $code));
        if ($passwordRecovery == null || time() - $passwordRecovery->getTime() > Config::$PASSWORD_RECOVERY_LEASE_TIME || $passwordRecovery->getIsUsed()) {
            $error = "Невалиден или вече употребяван код";
            return $this->redirectToRoute('recovery_retrieve_code', ['error' => $error]);
        }

        $user = $this->entityManager->getRepository(User::class)->findOneBy(array('id' => $passwordRecovery->getUserId()));
        if ($user == null) {
            $error = "Потребителя не съществува";
            return $this->redirectToRoute('recovery_retrieve_code', ['error' => $error]);
        }

        $password = $request->get('new-password');
        $passwordConf = $request->get('conf-password');
        if ($password == null || strlen($password) < 6) {
            $error = "Паролата трябва да е поне 6 знака";
            return $this->redirectToRoute('recovery_retrieve_code', ['error' => $error, 'code' => $code, 'username' => $user->getUsername()]);
        }

        if ($password != $passwordConf) {
            $error = "Паролите не съвпадат";
            return $this->redirectToRoute('recovery_retrieve_code', ['error' => $error, 'code' => $code, 'username' => $user->getUsername()]);
        }

        $passwordNew = $passwordHasher->hashPassword($user, $password);
        $user->setPassword($passwordNew);

        $entityManager = $this->entityManager;
        $entityManager->persist($user);
        $entityManager->flush();

        $recoveries = $this->entityManager->getRepository(PasswordRecovery::class)->findBy(array('userId' => $user->getId()));
        foreach ($recoveries as $recovery)
            $entityManager->remove($recovery);
        $entityManager->flush();

        return $this->redirectToRoute('security_login');
    }

    #[Route('/user/other/video', name: 'others_video')]
    public function videoPageAction()
    {
        return $this->render('static/video.html.twig');
    }

    #[Route('/user/other/catalog', name: 'others_catalog')]
    public function catalogPageAction()
    {
        return $this->render('static/catalog.html.twig');
    }

    #[Route('/user/other/certificates', name: 'others_certificates')]
    public function certificatesPageAction()
    {
        return $this->render('static/certificates.html.twig');
    }
}
