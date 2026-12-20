<?php

namespace App\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'game')]
class Game
{
    // Doctrine выдаёт номер при добавлении игры.
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Название проверяется при отправке формы.
    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Введите название игры.')]
    #[Assert\Length(max: 120, maxMessage: 'Название должно содержать не больше 120 символов.')]
    private string $title = '';

    // До заполнения формы год может быть пустым.
    #[ORM\Column]
    #[Assert\NotNull(message: 'Введите год выпуска.')]
    #[Assert\Range(min: 1950, max: 2100, notInRangeMessage: 'Укажите год от 1950 до 2100.')]
    private ?int $releaseYear = null;

    // К одному жанру может относиться несколько игр.
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Выберите жанр.')]
    private ?Genre $genre = null;

    // Одна студия может выпустить несколько игр.
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Выберите студию.')]
    private ?Studio $studio = null;

    // В базе храним имя обложки, а сам файл лежит в var/covers.
    #[ORM\Column(length: 100, nullable: true)]
    private ?string $coverFilename = null;

    #[ORM\Column]
    private DateTimeImmutable $createdAt;

    #[ORM\Column]
    private DateTimeImmutable $updatedAt;

    public function __construct()
    {
        // У новой игры обе даты сначала одинаковые.
        $this->createdAt = new DateTimeImmutable();
        $this->updatedAt = $this->createdAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getReleaseYear(): ?int
    {
        return $this->releaseYear;
    }

    public function setReleaseYear(?int $releaseYear): void
    {
        $this->releaseYear = $releaseYear;
    }

    public function getGenre(): ?Genre
    {
        return $this->genre;
    }

    public function setGenre(?Genre $genre): void
    {
        $this->genre = $genre;
    }

    public function getStudio(): ?Studio
    {
        return $this->studio;
    }

    public function setStudio(?Studio $studio): void
    {
        $this->studio = $studio;
    }

    public function getCoverFilename(): ?string
    {
        return $this->coverFilename;
    }

    public function setCoverFilename(?string $coverFilename): void
    {
        $this->coverFilename = $coverFilename;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function updateTimestamp(): void
    {
        // При сохранении меняем дату обновления.
        $this->updatedAt = new DateTimeImmutable();
    }
}
