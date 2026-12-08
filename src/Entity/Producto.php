<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ProductoRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ProductoRepository::class)]
#[ORM\Table(name: 'productos')]
#[UniqueEntity(fields: ['sku'], message: 'Este SKU ya está registrado')]
class Producto
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50, unique: true)]
    #[Assert\NotBlank(message: 'El SKU es obligatorio')]
    #[Assert\Length(max: 50, maxMessage: 'Máximo 50 caracteres')]
    private ?string $sku = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'El nombre del producto es obligatorio')]
    #[Assert\Length(max: 150, maxMessage: 'Máximo 150 caracteres')]
    private ?string $nombre = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\NotBlank(message: 'El precio unitario es obligatorio')]
    #[Assert\Positive(message: 'El precio debe ser mayor a 0')]
    private ?string $precioUnitario = null;

    #[ORM\Column(type: Types::INTEGER)]
    #[Assert\NotNull]
    #[Assert\GreaterThanOrEqual(value: 0, message: 'El stock no puede ser negativo')]
    private int $stockActual = 0;

    #[ORM\Column(type: Types::INTEGER)]
    #[Assert\NotNull]
    #[Assert\GreaterThanOrEqual(value: 0, message: 'El stock mínimo no puede ser negativo')]
    private int $stockMinimo = 5;

    #[ORM\Column(type: Types::BOOLEAN)]
    private bool $activo = true;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imagenUrl = null;

    /**
     * @var Collection<int, LineaPedido>
     */
    #[ORM\OneToMany(mappedBy: 'producto', targetEntity: LineaPedido::class, orphanRemoval: false)]
    private Collection $lineasPedido;

    public function __construct()
    {
        $this->lineasPedido = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSku(): ?string
    {
        return $this->sku;
    }

    public function setSku(string $sku): static
    {
        $this->sku = $sku;
        return $this;
    }

    public function getNombre(): ?string
    {
        return $this->nombre;
    }

    public function setNombre(string $nombre): static
    {
        $this->nombre = $nombre;
        return $this;
    }

    public function getPrecioUnitario(): ?string
    {
        return $this->precioUnitario;
    }

    public function setPrecioUnitario(string $precioUnitario): static
    {
        $this->precioUnitario = $precioUnitario;
        return $this;
    }

    public function getStockActual(): int
    {
        return $this->stockActual;
    }

    public function setStockActual(int $stockActual): static
    {
        $this->stockActual = $stockActual;
        return $this;
    }

    public function getStockMinimo(): int
    {
        return $this->stockMinimo;
    }

    public function setStockMinimo(int $stockMinimo): static
    {
        $this->stockMinimo = $stockMinimo;
        return $this;
    }

    public function isActivo(): bool
    {
        return $this->activo;
    }

    public function setActivo(bool $activo): static
    {
        $this->activo = $activo;
        return $this;
    }

    public function getImagenUrl(): ?string
    {
        return $this->imagenUrl;
    }

    public function setImagenUrl(?string $imagenUrl): static
    {
        $this->imagenUrl = $imagenUrl;
        return $this;
    }

    /**
     * @return Collection<int, LineaPedido>
     */
    public function getLineasPedido(): Collection
    {
        return $this->lineasPedido;
    }

    public function addLineaPedido(LineaPedido $lineaPedido): static
    {
        if (!$this->lineasPedido->contains($lineaPedido)) {
            $this->lineasPedido->add($lineaPedido);
            $lineaPedido->setProducto($this);
        }
        return $this;
    }

    public function removeLineaPedido(LineaPedido $lineaPedido): static
    {
        if ($this->lineasPedido->removeElement($lineaPedido)) {
            if ($lineaPedido->getProducto() === $this) {
                $lineaPedido->setProducto(null);
            }
        }
        return $this;
    }
}
