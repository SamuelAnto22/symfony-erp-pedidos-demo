<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Cliente;
use App\Entity\Factura;
use App\Entity\LineaPedido;
use App\Entity\Pedido;
use App\Entity\Producto;
use App\Repository\ClienteRepository;
use App\Repository\PedidoRepository;
use App\Repository\ProductoRepository;
use Doctrine\ORM\EntityManagerInterface;

class PedidoManager
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PedidoRepository $pedidoRepo,
        private readonly ClienteRepository $clienteRepo,
        private readonly ProductoRepository $productoRepo,
    ) {}

    /**
     * Crea un pedido nuevo (y el cliente si no existe) con compatibilidad hacia atrás.
     */
    public function crearPedido(string $nombreCliente, string $email, string $referencia, string $total, string $canal = 'web'): Pedido
    {
        $cliente = $this->clienteRepo->findOneBy(['email' => $email]);
        if (!$cliente) {
            $cliente = new Cliente();
            $cliente->setNombre($nombreCliente);
            $cliente->setEmail($email);
            $this->em->persist($cliente);
        }

        $pedido = new Pedido();
        $pedido->setReferencia($referencia);
        $pedido->setCanal($canal);
        $pedido->setEstado('pendiente');
        $pedido->setTotal($total);
        $pedido->setFechaCreacion(new \DateTimeImmutable());
        $pedido->setCliente($cliente);

        $this->em->persist($pedido);
        $this->em->flush();

        return $pedido;
    }

    /**
     * Crea un pedido completo con líneas de producto y descuento automático de stock en transacción.
     *
     * @param array<int, array{productoId: int, cantidad: int}> $items
     */
    public function crearPedidoConLineas(int $clienteId, string $referencia, string $canal, array $items): Pedido
    {
        $cliente = $this->clienteRepo->find($clienteId);
        if (!$cliente) {
            throw new \InvalidArgumentException("Cliente con ID {$clienteId} no encontrado.");
        }

        $this->em->beginTransaction();
        try {
            $pedido = new Pedido();
            $pedido->setReferencia($referencia);
            $pedido->setCanal($canal);
            $pedido->setEstado('pendiente');
            $pedido->setCliente($cliente);
            $pedido->setFechaCreacion(new \DateTimeImmutable());

            $totalGeneral = '0.00';

            foreach ($items as $item) {
                $producto = $this->productoRepo->find($item['productoId']);
                if (!$producto) {
                    throw new \InvalidArgumentException("Producto con ID {$item['productoId']} no encontrado.");
                }

                $cantidad = (int) $item['cantidad'];
                if ($cantidad <= 0) {
                    throw new \InvalidArgumentException("La cantidad debe ser mayor a 0.");
                }

                if ($producto->getStockActual() < $cantidad) {
                    throw new \RuntimeException("Stock insuficiente para el producto '{$producto->getNombre()}'. Stock actual: {$producto->getStockActual()}, solicitado: {$cantidad}");
                }

                // Descontar stock
                $producto->setStockActual($producto->getStockActual() - $cantidad);

                $precioUnitario = $producto->getPrecioUnitario();
                $subtotal = bcmul($precioUnitario, (string) $cantidad, 2);
                $totalGeneral = bcadd($totalGeneral, $subtotal, 2);

                $linea = new LineaPedido();
                $linea->setProducto($producto);
                $linea->setCantidad($cantidad);
                $linea->setPrecioUnitario($precioUnitario);
                $linea->setSubtotal($subtotal);

                $pedido->addLineaPedido($linea);
                $this->em->persist($producto);
                $this->em->persist($linea);
            }

            $pedido->setTotal($totalGeneral);
            $this->em->persist($pedido);
            $this->em->flush();
            $this->em->commit();

            return $pedido;
        } catch (\Throwable $e) {
            $this->em->rollback();
            throw $e;
        }
    }

    /**
     * Factura pedidos pendientes en lote, generando Factura y actualizando estados.
     *
     * @param array<int> $pedidosIds
     * @return array{facturados: int, omitidos: int, errores: array<string>}
     */
    public function facturarLote(array $pedidosIds): array
    {
        $facturados = 0;
        $omitidos = 0;
        $errores = [];

        $this->em->beginTransaction();
        try {
            $pedidos = $this->pedidoRepo->createQueryBuilder('p')
                ->where('p.id IN (:ids)')
                ->andWhere('p.estado = :pendiente')
                ->setParameters([
                    'ids' => $pedidosIds ?: [0],
                    'pendiente' => 'pendiente',
                ])
                ->getQuery()
                ->getResult();

            $year = (new \DateTimeImmutable())->format('Y');

            foreach ($pedidos as $pedido) {
                $pedido->setEstado('facturado');

                // Generar número de factura correlativo
                $countFacturas = $this->em->getRepository(Factura::class)->count([]);
                $numFactura = sprintf('FAC-%s-%04d', $year, $countFacturas + 1 + $facturados);

                $total = (float) $pedido->getTotal();
                $baseImponible = round($total / 1.21, 2);
                $iva = round($total - $baseImponible, 2);

                $factura = new Factura();
                $factura->setNumero($numFactura);
                $factura->setPedido($pedido);
                $factura->setBaseImponible((string) $baseImponible);
                $factura->setIva((string) $iva);
                $factura->setTotal($pedido->getTotal());
                $factura->setFechaEmision(new \DateTimeImmutable());
                $factura->setEstadoPago('pendiente');

                $pedido->setFactura($factura);

                $this->em->persist($factura);
                $this->em->persist($pedido);
                $facturados++;
            }

            $omitidos = count($pedidosIds) - $facturados;
            $this->em->flush();
            $this->em->commit();
        } catch (\Throwable $e) {
            $this->em->rollback();
            $errores[] = $e->getMessage();
        }

        return compact('facturados', 'omitidos', 'errores');
    }

    /**
     * Busca todos los pedidos en estado 'pendiente' y los factura (para el comando CRON).
     */
    public function facturarPendientes(): int
    {
        $pendientes = $this->pedidoRepo->findBy(['estado' => 'pendiente']);
        $ids = array_map(fn(Pedido $p) => $p->getId(), $pendientes);

        if (empty($ids)) {
            return 0;
        }

        $resultado = $this->facturarLote($ids);
        return $resultado['facturados'];
    }

    /**
     * @return array<int>
     */
    public function getPendientesIds(int $limit = 500): array
    {
        return $this->pedidoRepo->createQueryBuilder('p')
            ->select('p.id')
            ->where('p.estado = :estado')
            ->setParameter('estado', 'pendiente')
            ->orderBy('p.fechaCreacion', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getSingleColumnResult();
    }
}
