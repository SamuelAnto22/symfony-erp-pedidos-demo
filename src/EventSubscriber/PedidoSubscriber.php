<?php

namespace App\EventSubscriber;

use App\Entity\Pedido;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;
use Psr\Log\LoggerInterface;

#[AsEntityListener(event: Events::postPersist, method: 'onPedidoCreado', entity: Pedido::class)]
#[AsEntityListener(event: Events::postUpdate, method: 'onPedidoActualizado', entity: Pedido::class)]
class PedidoSubscriber
{
    public function __construct(private LoggerInterface $logger) {}

    public function onPedidoCreado(Pedido $pedido): void
    {
        $this->logger->info(sprintf(
            '[ERP EVENT] Nuevo pedido %s registrado (%s €). Listo para sincronizar stock.',
            $pedido->getReferencia(),
            $pedido->getTotal()
        ));
    }

    public function onPedidoActualizado(Pedido $pedido): void
    {
        if ($pedido->getEstado() === 'facturado') {
            $this->logger->info(sprintf(
                '[ERP EVENT] Pedido %s facturado. Disparando aviso a WhatsApp/Trustpilot para %s.',
                $pedido->getReferencia(),
                $pedido->getCliente()->getEmail()
            ));
        }
    }
}
