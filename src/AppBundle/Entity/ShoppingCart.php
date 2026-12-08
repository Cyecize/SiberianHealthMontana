<?php

namespace AppBundle\Entity;

use AppBundle\Repository\ShoppingCartRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'shopping_carts')]
#[ORM\Entity(repositoryClass: ShoppingCartRepository::class)]
class ShoppingCart
{
    #[ORM\Column(name: 'id', type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private $id;

    #[ORM\Column(name: 'user_id', type: 'integer', unique: true, insertable: false, updatable: false)]
    private $userId;

    #[ORM\Column(name: 'raw_products', type: 'text')]
    private $rawProducts;

    #[ORM\OneToOne(targetEntity: User::class, inversedBy: 'cart')]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false)]
    private $user;

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;
        if ($user !== null) {
            $this->userId = $user->getId();
        }

        return $this;
    }


    /**
     * Get id
     *
     * @return int
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * Set userId
     *
     * @param integer $userId
     *
     * @return ShoppingCart
     */
    public function setUserId($userId)
    {
        $this->userId = $userId;

        return $this;
    }

    /**
     * Get userId
     *
     * @return int
     */
    public function getUserId()
    {
        return $this->userId;
    }

    /**
     * Set rawProducts
     *
     * @param string $rawProducts
     *
     * @return ShoppingCart
     */
    public function setRawProducts($rawProducts)
    {
        $this->rawProducts = $rawProducts;

        return $this;
    }

    /**
     * Get rawProducts
     *
     * @return string
     */
    public function getRawProducts()
    {
        return $this->rawProducts;
    }

    public function getDecodedProducts(){
        $res = json_decode($this->rawProducts, true);
        if($res == null)
            return array();
        return $res;
    }
}

