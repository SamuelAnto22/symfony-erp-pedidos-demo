<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Notificacion;
use App\Entity\Pedido;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class NotificacionService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
    ) {}

    public function registrarEnvio(Pedido $pedido, string $transportista, string $tracking): void
    {
        $cliente = $pedido->getCliente();
        $nombre = $cliente ? $cliente->getNombre() : 'Cliente';
        $telefono = $cliente ? $cliente->getTelefono() : 'N/A';
        $email = $cliente ? $cliente->getEmail() : 'N/A';

        // 1. WhatsApp simulation
        $msgWa = sprintf(
            'Hola %s, tu pedido de muebles %s ha sido enviado con %s. Seguimiento: %s. Gracias por confiar en Nexus ERP.',
            $nombre,
            $pedido->getReferencia(),
            $transportista,
            $tracking
        );
        $notifWa = new Notificacion();
        $notifWa->setPedido($pedido);
        $notifWa->setTipo('whatsapp');
        $notifWa->setMensaje($msgWa);
        $this->em->persist($notifWa);

        // 2. Email simulation
        $msgEmail = sprintf(
            'Estimado/a %s, su pedido %s va en camino con la empresa de transporte %s (Tracking: %s). Puede consultar el estado en su área de cliente.',
            $nombre,
            $pedido->getReferencia(),
            $transportista,
            $tracking
        );
        $notifEmail = new Notificacion();
        $notifEmail->setPedido($pedido);
        $notifEmail->setTipo('email');
        $notifEmail->setMensaje($msgEmail);
        $this->em->persist($notifEmail);

        $this->em->flush();

        $this->logger->info(sprintf('[NOTIF] WhatsApp enviado a %s (%s) sobre pedido %s', $nombre, $telefono, $pedido->getReferencia()));
        $this->logger->info(sprintf('[NOTIF] Email enviado a %s (%s) sobre pedido %s', $nombre, $email, $pedido->getReferencia()));
    }

    public function registrarTrustpilot(Pedido $pedido): void
    {
        $cliente = $pedido->getCliente();
        $nombre = $cliente ? $cliente->getNombre() : 'Cliente';
        $email = $cliente ? $cliente->getEmail() : 'N/A';

        $msgTrustpilot = sprintf(
            'Hola %s, ¿cómo ha sido tu experiencia con tu nuevo mobiliario (%s)? Valora tu compra en Trustpilot y ayúdanos a mejorar.',
            $nombre,
            $pedido->getReferencia()
        );

        $notif = new Notificacion();
        $notif->setPedido($pedido);
        $notif->setTipo('trustpilot');
        $notif->setMensaje($msgTrustpilot);
        $this->em->persist($notif->getPedido() ? $pedido : $pedido); // persist via entity manager
        $this->em->persist($notif);
        $this->em->flush();

        $this->logger->info(sprintf('[NOTIF] Invitación Trustpilot enviada a %s (%s) para el pedido %s', $nombre, $email, $pedido->getReferencia()));
    }
}
