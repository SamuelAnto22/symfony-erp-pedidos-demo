<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\PedidoRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PedidoRepository::class)]
#[ORM\Table(name: 'pedidos', indexes: [
    new ORM\Index(name: 'idx_pedido_estado_fecha', columns: ['estado', 'fecha_creacion']),
    new ORM\Index(name: 'idx_pedido_cliente', columns: ['cliente_id']),
], uniqueConstraints: [
    new ORM\UniqueConstraint(name: 'uniq_pedido_referencia', columns: ['referencia'])
])]
class Pedido
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50, unique: true)]
    #[Assert\NotBlank(message: 'La referencia es obligatoria')]
    #[Assert\Length(max: 50)]
    private ?string $referencia = null;

    #[ORM\Column(length: 30)]
    #[Assert\Choice(choices: ['web', 'amazon', 'miravia', 'pccomponentes'], message: 'Canal de venta inválido')]
    private string $canal = 'web';

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: ['pendiente', 'preparando', 'enviado', 'entregado', 'facturado', 'cancelado'], message: 'Estado inválido')]
    private string $estado = 'pendiente';

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Choice(choices: ['SEUR', 'DHL', 'XPO Muebles', 'Envialia'], message: 'Transportista inválido')]
    private ?string $transportista = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $codigoSeguimiento = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\NotBlank]
    #[Assert\Positive]
    private ?string $total = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $fechaCreacion = null;

    #[ORM\ManyToOne(inversedBy: 'pedidos')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?Cliente $cliente = null;

    /**
     * @var Collection<int, LineaPedido>
     */
    #[ORM\OneToMany(mappedBy: 'pedido', targetEntity: LineaPedido::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $lineasPedido;

    #[ORM\OneToOne(mappedBy: 'pedido', targetEntity: Factura::class, cascade: ['persist', 'remove'])]
    private ?Factura $factura = null;

    /**
     * @var Collection<int, Notificacion>
     */
    #[ORM\OneToMany(mappedBy: 'pedido', targetEntity: Notificacion::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $notificaciones;

    /**
     * @var Collection<int, Incidencia>
     */
    #[ORM\OneToMany(mappedBy: 'pedido', targetEntity: Incidencia::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $incidencias;

    public function __construct()
    {
        $this->lineasPedido = new ArrayCollection();
        $this->notificaciones = new ArrayCollection();
        $this->incidencias = new ArrayCollection();
        $this->fechaCreacion = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReferencia(): ?string
    {
        return $this->referencia;
    }

    public function setReferencia(string $referencia): static
    {
        $this->referencia = $referencia;
        return $this;
    }

    public function getCanal(): string
    {
        return $this->canal;
    }

    public function setCanal(string $canal): static
    {
        $this->canal = $canal;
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

    public function getTransportista(): ?string
    {
        return $this->transportista;
    }

    public function setTransportista(?string $transportista): static
    {
        $this->transportista = $transportista;
        return $this;
    }

    public function getCodigoSeguimiento(): ?string
    {
        return $this->codigoSeguimiento;
    }

    public function setCodigoSeguimiento(?string $codigoSeguimiento): static
    {
        $this->codigoSeguimiento = $codigoSeguimiento;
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

    public function getFechaCreacion(): ?\DateTimeImmutable
    {
        return $this->fechaCreacion;
    }

    public function setFechaCreacion(\DateTimeImmutable $fechaCreacion): static
    {
        $this->fechaCreacion = $fechaCreacion;
        return $this;
    }

    public function getCliente(): ?Cliente
    {
        return $this->cliente;
    }

    public function setCliente(?Cliente $cliente): static
    {
        $this->cliente = $cliente;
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
            $lineaPedido->setPedido($this);
        }
        return $this;
    }

    public function removeLineaPedido(LineaPedido $lineaPedido): static
    {
        if ($this->lineasPedido->removeElement($lineaPedido)) {
            if ($lineaPedido->getPedido() === $this) {
                $lineaPedido->setPedido(null);
            }
        }
        return $this;
    }

    public function getFactura(): ?Factura
    {
        return $this->factura;
    }

    public function setFactura(?Factura $factura): static
    {
        if ($factura !== null && $factura->getPedido() !== $this) {
            $factura->setPedido($this);
        }

        $this->factura = $factura;
        return $this;
    }

    /**
     * @return Collection<int, Notificacion>
     */
    public function getNotificaciones(): Collection
    {
        return $this->notificaciones;
    }

    public function addNotificacion(Notificacion $notificacion): static
    {
        if (!$this->notificaciones->contains($notificacion)) {
            $this->notificaciones->add($notificacion);
            $notificacion->setPedido($this);
        }
        return $this;
    }

    public function removeNotificacion(Notificacion $notificacion): static
    {
        if ($this->notificaciones->removeElement($notificacion)) {
            if ($notificacion->getPedido() === $this) {
                $notificacion->setPedido(null);
            }
        }
        return $this;
    }

    /**
     * @return Collection<int, Incidencia>
     */
    public function getIncidencias(): Collection
    {
        return $this->incidencias;
    }

    public function addIncidencia(Incidencia $incidencia): static
    {
        if (!$this->incidencias->contains($incidencia)) {
            $this->incidencias->add($incidencia);
            $incidencia->setPedido($this);
        }
        return $this;
    }

    public function removeIncidencia(Incidencia $incidencia): static
    {
        if ($this->incidencias->removeElement($incidencia)) {
            if ($incidencia->getPedido() === $this) {
                $incidencia->setPedido(null);
            }
        }
        return $this;
    }
}
