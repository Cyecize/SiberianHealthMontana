<?php
/**
 * Created by PhpStorm.
 * User: ceci
 * Date: 5/31/2018
 * Time: 11:23 PM
 */

namespace AppBundle\EventListener;

use AppBundle\Entity\Notification;
use AppBundle\Entity\Product;
use AppBundle\Service\DoctrineNotificationManager;
use Doctrine\ORM\Event\PostUpdateEventArgs;

class OnProductChangeListener
{
    public function postUpdate(PostUpdateEventArgs $args): void
    {
        $em = $args->getObjectManager();
        $object = $args->getObject();
        if (!$object instanceof Product) {
            return;
        }
        $product = $this->castProduct($object);
        if ($product->getQuantity() <= 0) {
            $notification = new Notification();
            $notification->setNotificationType("Известие");
            $notification->setContent("Продукт с id: " . $product->getId() . " е изчерпан.");
            try {
                $notificationManager = new DoctrineNotificationManager($em);
                $notificationManager->sendToAdmins($notification);
            } catch (\Exception $e) {
            }
        }
    }

    private function castProduct($obj): Product
    {
        return $obj;
    }
}