<?php

namespace App\Entity;

use App\Repository\ProductRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[ORM\Table(name: 'product')]
#[ORM\HasLifecycleCallbacks]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Название товара
    #[ORM\Column(length: 255)]
    private string $name;

    // Slug
    #[ORM\Column(length: 255, unique: true)]
    private string $slug;

    // Описание
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    // Цена товара
    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $price;

    // Статус (active, inactive, draft)
    #[ORM\Column(length: 32)]
    private string $status = 'active';

    // SKU
    #[ORM\Column(length: 100, unique: true)]
    private string $sku;

    // Фото (имя файла)
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    // Диапазон связей: много товаров → одна категория
    #[ORM\ManyToOne(targetEntity: Category::class, inversedBy: 'products')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Category $category = null;

    // HEX цвет (#RRGGBB)
    #[ORM\Column(length: 7 , nullable: true)]
    private ?string $colorHex = null;

    // LAB компоненты
    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $colorL = null;

    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $colorA = null;

    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $colorB = null;

    // Даты создания / обновления
    #[ORM\Column(type: 'datetime')]
    private \DateTimeInterface $createdAt;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $updatedAt = null;

    // Soft-delete
    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $deletedAt = null;


    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onUpdate()
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /* ----- BASIC FIELDS ----- */

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): self
    {
        $this->slug = $slug;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;
        return $this;
    }

    public function getPrice(): string
    {
        return $this->price;
    }

    public function setPrice(string $price): self
    {
        $this->price = $price;
        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function getSku(): string
    {
        return $this->sku;
    }

    public function setSku(string $sku): self
    {
        $this->sku = $sku;
        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): self
    {
        $this->image = $image;
        return $this;
    }

    /* ----- CATEGORY RELATION ----- */

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): self
    {
        $this->category = $category;
        return $this;
    }

    public function getColorHex(): ?string
    {
        return $this->colorHex;
    }


    /* ----- COLOR FIELDS ----- */

    public function setColorHex(?string $colorHex): self
    {
        $this->colorHex = $colorHex;
        return $this;
    }

    public function getColorL(): ?float
    {
        return $this->colorL;
    }

    public function setColorL(?float $colorL): self
    {
        $this->colorL = $colorL;
        return $this;
    }

    public function getColorA(): ?float
    {
        return $this->colorA;
    }

    public function setColorA(?float $colorA): self
    {
        $this->colorA = $colorA;
        return $this;
    }

    public function getColorB(): ?float
    {
        return $this->colorB;
    }

    public function setColorB(?float $colorB): self
    {
        $this->colorB = $colorB;
        return $this;
    }

    /* ----- DATES ----- */

    public function getCreatedAt(): \DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeInterface $dt): self
    {
        $this->createdAt = $dt;
        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeInterface $updatedAt): self
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function getDeletedAt(): ?\DateTimeInterface
    {
        return $this->deletedAt;
    }

    public function setDeletedAt(?\DateTimeInterface $dt): self
    {
        $this->deletedAt = $dt;
        return $this;
    }

    public function isDeleted(): bool
    {
        return $this->deletedAt !== null;
    }
}
