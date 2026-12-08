<?php

namespace AppBundle\Entity;

use AppBundle\Repository\TownshipRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'townships')]
#[ORM\Entity(repositoryClass: TownshipRepository::class)]
class Township
{
    #[ORM\Column(name: 'id', type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private $id;

    #[ORM\Column(name: 'town_name', type: 'string', length: 45, unique: true)]
    private $townName;

    #[ORM\OneToMany(targetEntity: UserAddress::class, mappedBy: 'townShip')]
    private $addresses;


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
     * Set townName
     *
     * @param string $townName
     *
     * @return Township
     */
    public function setTownName($townName)
    {
        $this->townName = $townName;

        return $this;
    }

    /**
     * Get townName
     *
     * @return string
     */
    public function getTownName()
    {
        return $this->townName;
    }
}

