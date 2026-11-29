<?php

namespace App\Service;

use App\Entity\Cliente;
use App\Entity\Pedido;
use App\Repository\PedidoRepository;
use Doctrine\ORM\EntityManagerInterface;

class PedidoManager
{
    // Inyección de dependencias (Autowiring): Symfony nos entrega el EntityManager y el Repositorio solos
    public function __construct(
        private EntityManagerInterface $em,
        private PedidoRepository $pedidoRepo
    ) {}

    /**
     * Busca todos los pedidos en estado 'pendiente' y los pasa a 'facturado'.
     */
    public function facturarPendientes(): int
    {
        $pendientes = $this->pedidoRepo->findBy(['estado' => 'pendiente']);

        foreach ($pendientes as $pedido) {
            $pedido->setEstado('facturado');
            $this->em->persist($pedido); // Marca el objeto para guardar
        }

        $this->em->flush(); // Ejecuta todas las consultas UPDATE en la BD de una sola vez

        return count($pendientes);
    }

    /**
     * Crea un pedido nuevo (y el cliente si no existe) desde datos recibidos por API o formulario.
     */
    public function crearPedido(string $nombreCliente, string $email, string $referencia, string $total): Pedido
    {
        $cliente = new Cliente();
        $cliente->setNombre($nombreCliente);
        $cliente->setEmail($email);
        $this->em->persist($cliente);

        $pedido = new Pedido();
        $pedido->setReferencia($referencia);
        $pedido->setEstado('pendiente');
        $pedido->setTotal($total);
        $pedido->setFechaCreacion(new \DateTimeImmutable());
        $pedido->setCliente($cliente);

        $this->em->persist($pedido);
        $this->em->flush();

        return $pedido;
    }
}
