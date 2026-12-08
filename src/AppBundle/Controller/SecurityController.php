<?php
/**
 * Created by PhpStorm.
 * User: Cyecize
 * Date: 2/17/2018
 * Time: 10:10 PM
 */

namespace AppBundle\Controller;

use AppBundle\Constant\Config;
use AppBundle\Entity\ShoppingCart;
use AppBundle\Entity\User;
use AppBundle\Form\UserType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    function isUserLogged(): bool
    {
        return $this->isGranted('ROLE_USER');
    }

    #[Route('/login', name: 'security_login')]
    public function loginAction(AuthenticationUtils $authUtils, Request $request)
    {
        $info = $request->get('info');
        $user = new User();
        $userForm = $this->createForm(UserType::class, $user);
        if ($this->isUserLogged())
            return $this->redirectToRoute("homepage");
        $lastUsername = null;
        $error = $authUtils->getLastAuthenticationError();

        $lastUsername = $authUtils->getLastUsername();

        if ($error != null) {
            $error = "Wrong Password!";
            $repo = $this->entityManager->getRepository(User::class);
            $existingUser = $repo->findOneBy(array("username" => $lastUsername));
            if ($existingUser == null)
                $existingUser = $repo->findOneBy(array("email" => $lastUsername));
            if ($existingUser == null) {
                $lastUsername = null;
                $error = "Username or Email does not exist!";
            }
        }

        return $this->render("default/login-register.html.twig",
            array(
                "last_username" => $lastUsername,
                "error" => $error,
                "userform" => new User(),
                'form' => $userForm->createView(),
                'info' => $info
            ));
    }

    #[Route('/register', name: 'security_register')]
    public function registerAction(Request $request, UserPasswordHasherInterface $passwordHasher)
    {
        if ($this->isUserLogged())
            return $this->redirectToRoute("homepage");

        $userRepo = $this->entityManager->getRepository(User::class);
        $user = new User();
        $userForm = $this->createForm(UserType::class, $user);
        $userForm->handleRequest($request);
        $error = null;

        if ($userForm->isSubmitted()) {
            //validate Username
            $username = $userRepo->findOneBy(array('username' => $user->getUsername()));
            if ($username != null) {
                $error = "Потребителското име е заето!";
                $user->setUsername("");
                goto escape;
            }
            if (!$user->isValidUsername()) {
                $error = "Невалидно потребителско име!";
                $user->setUsername("");
                goto escape;
            }
            //end validate username
            //validate email
            $email = $userRepo->findOneBy(array('email' => $user->getEmail()));
            if ($email != null) {
                $error = "E-Mail адресът е зает!";
                $user->setEmail("");
                goto escape;
            }
            if (!filter_var($user->getEmail(), FILTER_VALIDATE_EMAIL)) {
                $error = "Невалиден E-Mail адрес!";
                $user->setEmail("");
                goto escape;
            }
            //end email validation
            //password validation
            if ($user->getPassword() != $user->getConfPassword()) {
                $error = "Паролите не съвпадат";
                goto escape;
            }
            if (strlen($user->getPassword()) < Config::$PASSWORD_MIN_LEN) {
                $error = "Паролата е под 6 знака";
                goto escape;
            }

            $user->setPassword($passwordHasher->hashPassword($user, $user->getPassword()));

            $entityManager = $this->entityManager;
            $entityManager->persist($user);
            $entityManager->flush();

            //IMPORTANT SET UP CART
            $userDb = $this->entityManager->getRepository(User::class)->findOneBy(array('username' => $user->getUsername()));
            $shoppingCart = new ShoppingCart();
            $shoppingCart->setUser($userDb);
            $shoppingCart->setRawProducts("");

            $entityManager->persist($shoppingCart);
            $entityManager->flush();

            return $this->redirectToRoute("security_login", ['info' => "Успешна регистрация!"]);
        }

        escape:

        return $this->render("default/login-register.html.twig", array(
            "formToLoad" => 'register',
            "userform" => $user,
            'form' => $userForm->createView(),
            "error" => $error,
            'info' => null,
        ));
    }

    #[Route('/logout/', name: 'security_logout')]
    public function logoutAction(): void
    {
        throw new \Exception('This should never be reached!');
    }
}