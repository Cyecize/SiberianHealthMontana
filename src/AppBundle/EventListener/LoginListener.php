<?php
/**
 * Created by PhpStorm.
 * User: Cyecize
 * Date: 2/18/2018
 * Time: 1:17 AM
 */

namespace AppBundle\EventListener;

use AppBundle\Entity\User;
use AppBundle\Service\CartManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Http\Event\InteractiveLoginEvent;

class LoginListener
{
    private EntityManagerInterface $entityManager;
    private CartManager $cartManager;

    public function __construct(EntityManagerInterface $entityManager, CartManager $cartManager)
    {
        $this->entityManager = $entityManager;
        $this->cartManager = $cartManager;
    }

    public function onSecurityInteractiveLogin(InteractiveLoginEvent $event): void
    {
        $user = $event->getAuthenticationToken()->getUser();
        if ($user instanceof User) {
            $this->cartManager->mergeCartWithDb($user, $this->entityManager);
        }
    }
}