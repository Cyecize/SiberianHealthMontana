<?php

namespace AppBundle\Entity;

use AppBundle\Repository\ProductCategoryRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'product_categories')]
#[ORM\Entity(repositoryClass: ProductCategoryRepository::class)]
class ProductCategoryForCreation
{
    #[ORM\Column(name: 'id', type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private $id;

    #[ORM\Column(name: 'parent_id', type: 'integer')]
    public $parentId;

    #[ORM\Column(name: 'category_name', type: 'string', length: 50)]
    private $categoryName;

    #[ORM\Column(name: 'latin_name', type: 'string', length: 70)]
    private $latinName;


    public function __construct()
    {
        $this->parentId = 0; //main category by default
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
     * Set parentId
     *
     * @param integer $parentId
     *
     * @return ProductCategory
     */
    public function setParentId($parentId)
    {
        if ($parentId != null)
            $this->parentId = $parentId;
        return $this;
    }

    /**
     * Get parentId
     *
     * @return int
     */
    public function getParentId()
    {
        return $this->parentId;
    }

    /**
     * Set categoryName
     *
     * @param string $categoryName
     *
     * @return ProductCategory
     */
    public function setCategoryName($categoryName)
    {
        $this->categoryName = $categoryName;

        return $this;
    }

    /**
     * Get categoryName
     *
     * @return string
     */
    public function getCategoryName()
    {
        return $this->categoryName;
    }

    /**
     * Set latinName
     *
     * @param string $latinName
     *
     * @return ProductCategory
     */
    public function setLatinName($latinName)
    {
        $this->latinName = $latinName;

        return $this;
    }

    /**
     * Get latinName
     *
     * @return string
     */
    public function getLatinName()
    {
        return $this->latinName;
    }

}

