<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Введите название товара.')]
    #[Assert\Length(max: 120, maxMessage: 'Название должно содержать не больше 120 символов.')]
    private string $name = '';

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank(message: 'Введите описание товара.')]
    #[Assert\Length(max: 1000, maxMessage: 'Описание должно содержать не больше 1000 символов.')]
    private string $description = '';

    // Цена в рублях. Два знака после точки нужны для копеек.
    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Assert\NotBlank(message: 'Введите цену.')]
    #[Assert\Regex(
        pattern: '/^\d{1,8}(\.\d{1,2})?$/',
        message: 'Укажите цену от 0 до 99999999,99 рубля, до двух знаков после запятой.',
    )]
    private string $price = '';

    // Вес в килограммах. Три знака после точки позволяют указать граммы.
    #[ORM\Column(type: 'decimal', precision: 10, scale: 3)]
    #[Assert\NotBlank(message: 'Введите вес.')]
    #[Assert\Positive(message: 'Вес должен быть больше нуля.')]
    #[Assert\Regex(
        pattern: '/^\d{1,7}(\.\d{1,3})?$/',
        message: 'Укажите вес до 9999999,999 кг, до трёх знаков после запятой.',
    )]
    private string $weight = '';

    // У товара один склад. Поле обязательно при сохранении.
    #[ORM\ManyToOne(inversedBy: 'products')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Выберите склад.')]
    private ?Warehouse $warehouse = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function getPrice(): string
    {
        return $this->price;
    }

    public function setPrice(string $price): void
    {
        // В форме можно ввести число с запятой. В базе используем точку.
        $this->price = str_replace(',', '.', $price);
    }

    public function getWeight(): string
    {
        return $this->weight;
    }

    public function setWeight(string $weight): void
    {
        $this->weight = str_replace(',', '.', $weight);
    }

    public function getWarehouse(): ?Warehouse
    {
        return $this->warehouse;
    }

    public function setWarehouse(?Warehouse $warehouse): void
    {
        $this->warehouse = $warehouse;
    }
}
