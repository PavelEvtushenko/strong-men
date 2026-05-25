<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use App\Entity\UserProfile;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use App\Entity\TrainingProgram;
use App\Entity\TrainingLog;


#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_USERNAME', fields: ['username'])]
#[UniqueEntity(fields: ['username'], message: 'There is already an account with this username')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private ?string $username = null;

    /**
     * @var list<string> The user roles
     */
    #[ORM\Column]
    private array $roles = [];

    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    private ?string $password = null;

    #[ORM\OneToOne(targetEntity: UserProfile::class, mappedBy: 'user', cascade: ['persist'])]
    private ?UserProfile $profile = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(string $username): static
    {
        $this->username = $username;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->username;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * Ensure the session doesn't contain actual password hashes by CRC32C-hashing them, as supported since Symfony 7.3.
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0".self::class."\0password"] = hash('crc32c', $this->password);

        return $data;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
        // @deprecated, to be removed when upgrading to Symfony 8
    }


    public function getProfile(): ?UserProfile
{
    return $this->profile;
}

public function setProfile(?UserProfile $profile): static
{
    $this->profile = $profile;
    if ($profile && $profile !== $this->profile) {
        $profile->setUser($this);
    }
    return $this;
}

    // 🔹 Коллекция избранных программ
    #[ORM\ManyToMany(targetEntity: TrainingProgram::class, inversedBy: 'users')]
    #[ORM\JoinTable(name: 'user_training_program')]
    private Collection $favoritePrograms;

    // 🔹 Коллекция записей прогресса
    #[ORM\OneToMany(targetEntity: TrainingLog::class, mappedBy: 'user', cascade: ['persist', 'remove'])]
    private Collection $trainingLogs;

    // ✅ ОДИН КОНСТРУКТОР с инициализацией ОБЕИХ коллекций
    public function __construct()
    {
        $this->favoritePrograms = new ArrayCollection();
        $this->trainingLogs = new ArrayCollection();
    }

    // ✅ Геттеры и сеттеры для favoritePrograms
    public function getFavoritePrograms(): Collection
    {
        return $this->favoritePrograms;
    }

    public function addFavoriteProgram(TrainingProgram $program): static
    {
        if (!$this->favoritePrograms->contains($program)) {
            $this->favoritePrograms->add($program);
            $program->addUser($this);
        }
        return $this;
    }

    public function removeFavoriteProgram(TrainingProgram $program): static
    {
        if ($this->favoritePrograms->removeElement($program)) {
            $program->removeUser($this);
        }
        return $this;
    }

    // ✅ Геттеры и сеттеры для trainingLogs
    public function getTrainingLogs(): Collection
    {
        return $this->trainingLogs;
    }

    public function addTrainingLog(TrainingLog $log): static
    {
        if (!$this->trainingLogs->contains($log)) {
            $this->trainingLogs->add($log);
            $log->setUser($this);
        }
        return $this;
    }

    public function removeTrainingLog(TrainingLog $log): static
    {
        if ($this->trainingLogs->removeElement($log)) {
            if ($log->getUser() === $this) {
                $log->setUser(null);
            }
        }
        return $this;
    }
    


}
