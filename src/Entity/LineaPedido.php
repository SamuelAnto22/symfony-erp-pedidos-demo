<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\LineaPedidoRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: LineaPedidoRepository::class)]
#[ORM\Table(name: 'lineas_pedido')]
class LineaPedido
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'lineasPedido')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Pedido $pedido = null;

    #[ORM\ManyToOne(inversedBy: 'lineasPedido')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?Producto $producto = null;

    #[ORM\Column(type: Types::INTEGER)]
    #[Assert\NotBlank(message: 'La cantidad es obligatoria')]
    #[Assert\Positive(message: 'La cantidad debe ser mayor a 0')]
    private int $cantidad = 1;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\NotBlank(message: 'El precio unitario es obligatorio')]
    #[Assert\Positive(message: 'El precio debe ser mayor a 0')]
    private ?string $precioUnitario = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\NotBlank(message: 'El subtotal es obligatorio')]
    #[Assert\Positive(message: 'El subtotal debe ser mayor a 0')]
    private ?string $subtotal = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPedido(): ?Pedido
    {
        return $this->pedido;
    }

    public function setPedido(?Pedido $pedido): static
    {
        $this->pedido = $pedido;
        return $this;
    }

    public function getProducto(): ?Producto
    {
        return $this->producto;
    }

    public function setProducto(?Producto $producto): static
    {
        $this->producto = $producto;
        return $this;
    }

    public function getCantidad(): int
    {
        return $this->cantidad;
    }

    public function setCantidad(int $cantidad): static
    {
        $this->cantidad = $cantidad;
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

    public function getSubtotal(): ?string
    {
        return $this->subtotal;
    }

    public function setSubtotal(string $subtotal): static
    {
        $this->subtotal = $subtotal;
        return $this;
    }
}
