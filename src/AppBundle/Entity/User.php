<?php

namespace AppBundle\Entity;

use AppBundle\Constant\Config;
use AppBundle\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Table(name: 'users')]
#[ORM\Entity(repositoryClass: UserRepository::class)]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Column(name: 'id', type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private $id;

    #[ORM\Column(name: 'username', type: 'string', length: 50, unique: true)]
    private $username;

    #[ORM\Column(name: 'email', type: 'string', length: 50, unique: true)]
    private $email;

    #[ORM\Column(name: 'password', type: 'string', length: 255)]
    private $password;

    private $confPassword;

    #[ORM\Column(name: 'date_registered', type: 'datetime')]
    private $dateRegistered;

    #[ORM\Column(name: 'authority_level', type: 'integer')]
    private $authorityLevel;

    #[ORM\OneToOne(targetEntity: ShoppingCart::class, mappedBy: 'user')]
    private $cart;


    public function __construct()
    {
        $this->authorityLevel = Config::$CASUAL_USER_LEVEL;
        $this->dateRegistered = new \DateTime('now', new \DateTimeZone('Europe/Sofia'));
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
     * Set username
     *
     * @param string $username
     *
     * @return User
     */
    public function setUsername($username)
    {
        $this->username = $username;

        return $this;
    }

    /**
     * Get username
     *
     * @return string
     */
    public function getUsername()
    {
        return $this->username;
    }

    /**
     * Set email
     *
     * @param string $email
     *
     * @return User
     */
    public function setEmail($email)
    {
        $this->email = $email;

        return $this;
    }

    /**
     * Get email
     *
     * @return string
     */
    public function getEmail()
    {
        return $this->email;
    }

    /**
     * Set password
     *
     * @param string $password
     *
     * @return User
     */
    public function setPassword($password)
    {
        $this->password = $password;

        return $this;
    }

    /**
     * Get password
     *
     * @return string
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    /**
     * @return mixed
     */
    public function getConfPassword()
    {
        return $this->confPassword;
    }

    /**
     * @param mixed $confPassword
     */
    public function setConfPassword($confPassword)
    {
        $this->confPassword = $confPassword;
    }

    /**
     * Set dateRegistered
     *
     * @param \DateTime $dateRegistered
     *
     * @return User
     */
    public function setDateRegistered($dateRegistered)
    {
        $this->dateRegistered = $dateRegistered;

        return $this;
    }

    /**
     * Get dateRegistered
     *
     * @return \DateTime
     */
    public function getDateRegistered()
    {
        return $this->dateRegistered;
    }

    /**
     * Set authorityLevel
     *
     * @param integer $authorityLevel
     *
     * @return User
     */
    public function setAuthorityLevel($authorityLevel)
    {
        $this->authorityLevel = $authorityLevel;

        return $this;
    }

    /**
     * Get authorityLevel
     *
     * @return int
     */
    public function getAuthorityLevel()
    {
        return $this->authorityLevel;
    }


    /**
     * @return mixed
     */
    public function getCart(): ?ShoppingCart
    {
        return $this->cart;
    }

    public function getUserIdentifier(): string
    {
        return (string) $this->username;
    }

    public function getRoles(): array
    {
        return ['ROLE_USER'];
    }

    public function getSalt(): ?string
    {
        return null;
    }

    public function eraseCredentials(): void
    {
    }

    public function __serialize(): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'email' => $this->email,
            'password' => $this->password,
            'authorityLevel' => $this->authorityLevel,
        ];
    }

    public function __unserialize(array $data): void
    {
        $this->id = $data['id'] ?? null;
        $this->username = $data['username'] ?? null;
        $this->email = $data['email'] ?? null;
        $this->password = $data['password'] ?? null;
        $this->authorityLevel = $data['authorityLevel'] ?? Config::$CASUAL_USER_LEVEL;
    }

    public function isValidUsername(): bool
    {
        if ($this->username == null)
            return false;
        $username = trim($this->username);
        $username = explode(" ", $username);
        return count($username) == 1;
    }

    /**
     * @return string
     */
    public  function getRegisterDateAsString() : string{
        return $this->dateRegistered->format("d.m,Y (h:i:s)");
    }

}

