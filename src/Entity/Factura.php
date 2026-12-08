<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\FacturaRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: FacturaRepository::class)]
#[ORM\Table(name: 'facturas')]
#[UniqueEntity(fields: ['numero'], message: 'Este número de factura ya existe')]
class Factura
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50, unique: true)]
    #[Assert\NotBlank(message: 'El número de factura es obligatorio')]
    #[Assert\Length(max: 50)]
    private ?string $numero = null;

    #[ORM\OneToOne(inversedBy: 'factura', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?Pedido $pedido = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\NotBlank]
    #[Assert\Positive]
    private ?string $baseImponible = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\NotBlank]
    #[Assert\PositiveOrZero]
    private ?string $iva = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\NotBlank]
    #[Assert\Positive]
    private ?string $total = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $fechaEmision = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: ['pendiente', 'pagado', 'vencido'], message: 'Estado de pago inválido')]
    private string $estadoPago = 'pendiente';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumero(): ?string
    {
        return $this->numero;
    }

    public function setNumero(string $numero): static
    {
        $this->numero = $numero;
        return $this;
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

    public function getBaseImponible(): ?string
    {
        return $this->baseImponible;
    }

    public function setBaseImponible(string $baseImponible): static
    {
        $this->baseImponible = $baseImponible;
        return $this;
    }

    public function getIva(): ?string
    {
        return $this->iva;
    }

    public function setIva(string $iva): static
    {
        $this->iva = $iva;
        return $this;
    }

    public function getTotal(): ?string
    {
        return $this->total;
    }

    public function setTotal(string $total): static
    {
        $this->total = $total;
        return $this;
    }

    public function getFechaEmision(): ?\DateTimeImmutable
    {
        return $this->fechaEmision;
    }

    public function setFechaEmision(\DateTimeImmutable $fechaEmision): static
    {
        $this->fechaEmision = $fechaEmision;
        return $this;
    }

    public function getEstadoPago(): string
    {
        return $this->estadoPago;
    }

    public function setEstadoPago(string $estadoPago): static
    {
        $this->estadoPago = $estadoPago;
        return $this;
    }
}
