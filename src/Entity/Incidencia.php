<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\IncidenciaRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: IncidenciaRepository::class)]
#[ORM\Table(name: 'incidencias', indexes: [
    new ORM\Index(name: 'idx_incidencia_estado', columns: ['estado']),
    new ORM\Index(name: 'idx_incidencia_tipo', columns: ['tipo']),
])]
class Incidencia
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'incidencias')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull(message: 'El pedido asociado es obligatorio')]
    private ?Pedido $pedido = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: 'El tipo de incidencia es obligatorio')]
    #[Assert\Choice(
        choices: ['rotura_transporte', 'pieza_faltante', 'devolucion', 'reembolso'],
        message: 'Tipo de incidencia inválido'
    )]
    private string $tipo = 'rotura_transporte';

    #[ORM\Column(length: 20)]
    #[Assert\Choice(
        choices: ['abierta', 'en_gestion', 'resuelta'],
        message: 'Estado inválido'
    )]
    private string $estado = 'abierta';

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    #[Assert\PositiveOrZero(message: 'El importe de reembolso debe ser positivo o cero')]
    private ?string $importeReembolso = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $observaciones = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $fechaCreacion = null;

    public function __construct()
    {
        $this->fechaCreacion = new \DateTimeImmutable();
    }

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

    public function getTipo(): string
    {
        return $this->tipo;
    }

    public function setTipo(string $tipo): static
    {
        $this->tipo = $tipo;
        return $this;
    }

    public function getEstado(): string
    {
        return $this->estado;
    }

    public function setEstado(string $estado): static
    {
        $this->estado = $estado;
        return $this;
    }

    public function getImporteReembolso(): ?string
    {
        return $this->importeReembolso;
    }

    public function setImporteReembolso(?string $importeReembolso): static
    {
        $this->importeReembolso = $importeReembolso;
        return $this;
    }

    public function getObservaciones(): ?string
    {
        return $this->observaciones;
    }

    public function setObservaciones(?string $observaciones): static
    {
        $this->observaciones = $observaciones;
        return $this;
    }

    public function getFechaCreacion(): ?\DateTimeImmutable
    {
        return $this->fechaCreacion;
    }

    public function setFechaCreacion(\DateTimeImmutable $fechaCreacion): static
    {
        $this->fechaCreacion = $fechaCreacion;
        return $this;
    }
}
