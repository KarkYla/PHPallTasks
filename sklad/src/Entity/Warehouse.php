<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Warehouse
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    private string $name;

    #[ORM\Column(length: 255)]
    private string $address;

    // Список товаров, которые ссылаются на этот склад.
    #[ORM\OneToMany(mappedBy: 'warehouse', targetEntity: Product::class)]
    private Collection $products;

    public function __construct(string $name, string $address)
    {
        $this->name = $name;
        $this->address = $address;
        $this->products = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getAddress(): string
    {
        return $this->address;
    }

    public function getProducts(): Collection
    {
        return $this->products;
    }
}
