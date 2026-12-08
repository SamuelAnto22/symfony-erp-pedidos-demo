<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Cliente;
use App\Entity\Factura;
use App\Entity\Incidencia;
use App\Entity\LineaPedido;
use App\Entity\Pedido;
use App\Entity\Producto;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:seed-demo',
    description: 'Pobla la base de datos con datos de prueba realistas de e-commerce de muebles (Nexus ERP)',
)]
class SeedDemoCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Poblando base de datos con catálogo de muebles y clientes demo...');

        // 1. Clientes
        $clientesData = [
            ['nombre' => 'Mobiliario Moderno SL', 'email' => 'contacto@mobiliariomoderno.es', 'telefono' => '+34 912 345 678', 'nifCif' => 'B12345678'],
            ['nombre' => 'Decoración Hogar Express', 'email' => 'pedidos@decoraexpress.com', 'telefono' => '+34 933 444 555', 'nifCif' => 'A87654321'],
            ['nombre' => 'Hogar & Confort B2B', 'email' => 'compras@hogaryconfort.es', 'telefono' => '+34 965 111 222', 'nifCif' => 'B88888888'],
            ['nombre' => 'E-commerce Muebles Online', 'email' => 'logistica@mueblesonline.net', 'telefono' => '+34 954 777 888', 'nifCif' => 'B99999999'],
        ];

        $clientes = [];
        foreach ($clientesData as $cData) {
            $cliente = $this->em->getRepository(Cliente::class)->findOneBy(['email' => $cData['email']]);
            if (!$cliente) {
                $cliente = new Cliente();
                $cliente->setNombre($cData['nombre']);
                $cliente->setEmail($cData['email']);
                $cliente->setTelefono($cData['telefono']);
                $cliente->setNifCif($cData['nifCif']);
                $this->em->persist($cliente);
            } else {
                $cliente->setTelefono($cData['telefono']);
                $cliente->setNifCif($cData['nifCif']);
            }
            $clientes[] = $cliente;
        }

        // 2. Productos (Muebles)
        $productosData = [
            ['sku' => 'MUE-SOFA-01', 'nombre' => 'Sofá 3 Plazas Oslo Tela Gris', 'precio' => '349.99', 'stock' => 12, 'min' => 3],
            ['sku' => 'MUE-MESA-02', 'nombre' => 'Mesa de Comedor Extensible Roble 140-180cm', 'precio' => '219.50', 'stock' => 6, 'min' => 2],
            ['sku' => 'MUE-ESTA-03', 'nombre' => 'Estantería Librería Nórdica 5 Baldas', 'precio' => '89.90', 'stock' => 25, 'min' => 5],
            ['sku' => 'MUE-COMO-04', 'nombre' => 'Cómoda Dormitorio 4 Cajones Blanco Artico', 'precio' => '129.00', 'stock' => 15, 'min' => 4],
            ['sku' => 'MUE-TV-05', 'nombre' => 'Mueble TV Salón Moderno 160cm', 'precio' => '159.00', 'stock' => 3, 'min' => 5], // stock bajo stock mínimo (3 <= 5)
            ['sku' => 'MUE-MESITA-06', 'nombre' => 'Mesita de Noche 2 Cajones Estilo Industrial', 'precio' => '45.00', 'stock' => 20, 'min' => 4],
        ];

        $productos = [];
        foreach ($productosData as $pData) {
            $producto = $this->em->getRepository(Producto::class)->findOneBy(['sku' => $pData['sku']]);
            if (!$producto) {
                $producto = new Producto();
                $producto->setSku($pData['sku']);
                $producto->setNombre($pData['nombre']);
                $producto->setPrecioUnitario($pData['precio']);
                $producto->setStockActual($pData['stock']);
                $producto->setStockMinimo($pData['min']);
                $producto->setActivo(true);
                $this->em->persist($producto);
            } else {
                $producto->setNombre($pData['nombre']);
                $producto->setPrecioUnitario($pData['precio']);
                $producto->setStockActual($pData['stock']);
                $producto->setStockMinimo($pData['min']);
            }
            $productos[] = $producto;
        }

        $this->em->flush();

        // 3. Pedidos con líneas, facturas e incidencias
        $pedidosData = [
            ['ref' => 'PED-2026-001', 'canal' => 'web', 'estado' => 'pendiente', 'clienteIdx' => 0, 'items' => [[0, 1], [2, 2]]],
            ['ref' => 'PED-2026-002', 'canal' => 'amazon', 'estado' => 'pendiente', 'clienteIdx' => 1, 'items' => [[1, 1], [3, 3]]],
            ['ref' => 'PED-2026-003', 'canal' => 'miravia', 'estado' => 'facturado', 'clienteIdx' => 2, 'items' => [[2, 1], [4, 1]]],
            ['ref' => 'PED-2026-004', 'canal' => 'pccomponentes', 'estado' => 'enviado', 'clienteIdx' => 3, 'items' => [[3, 2], [5, 1]]],
            ['ref' => 'PED-2026-005', 'canal' => 'web', 'estado' => 'cancelado', 'clienteIdx' => 0, 'items' => [[0, 1]]],
        ];

        $createdPedidos = [];
        foreach ($pedidosData as $idx => $pedData) {
            $pedido = $this->em->getRepository(Pedido::class)->findOneBy(['referencia' => $pedData['ref']]);
            if (!$pedido) {
                $pedido = new Pedido();
                $pedido->setReferencia($pedData['ref']);
                $pedido->setCanal($pedData['canal']);
                $pedido->setEstado($pedData['estado']);
                $pedido->setCliente($clientes[$pedData['clienteIdx']]);
                $pedido->setFechaCreacion(new \DateTimeImmutable(sprintf('-%d days', 10 - $idx)));

                $totalPedido = '0.00';
                foreach ($pedData['items'] as [$prodIdx, $cant]) {
                    $prod = $productos[$prodIdx];
                    $subtotal = bcmul($prod->getPrecioUnitario(), (string)$cant, 2);
                    $totalPedido = bcadd($totalPedido, $subtotal, 2);

                    $linea = new LineaPedido();
                    $linea->setProducto($prod);
                    $linea->setCantidad($cant);
                    $linea->setPrecioUnitario($prod->getPrecioUnitario());
                    $linea->setSubtotal($subtotal);

                    $pedido->addLineaPedido($linea);
                    $this->em->persist($linea);
                }

                $pedido->setTotal($totalPedido);
                $this->em->persist($pedido);

                if ($pedData['estado'] === 'facturado') {
                    $base = round((float)$totalPedido / 1.21, 2);
                    $iva = round((float)$totalPedido - $base, 2);

                    $factura = new Factura();
                    $factura->setNumero(sprintf('FAC-2026-%04d', $idx + 1));
                    $factura->setPedido($pedido);
                    $factura->setBaseImponible((string)$base);
                    $factura->setIva((string)$iva);
                    $factura->setTotal($totalPedido);
                    $factura->setFechaEmision(new \DateTimeImmutable());
                    $factura->setEstadoPago('pagado');

                    $pedido->setFactura($factura);
                    $this->em->persist($factura);
                }
            }
            $createdPedidos[] = $pedido;
        }

        $this->em->flush();

        // 4. Incidencias de prueba
        $incidenciaRepo = $this->em->getRepository(Incidencia::class);
        if (count($incidenciaRepo->findAll()) === 0 && count($createdPedidos) > 0) {
            $incidencia = new Incidencia();
            $incidencia->setPedido($createdPedidos[1]);
            $incidencia->setTipo('rotura_transporte');
            $incidencia->setEstado('abierta');
            $incidencia->setImporteReembolso('45.00');
            $incidencia->setObservaciones('Esquina del tablero de la mesa golpeada durante el transporte con XPO.');
            $this->em->persist($incidencia);

            $incidencia2 = new Incidencia();
            $incidencia2->setPedido($createdPedidos[3]);
            $incidencia2->setTipo('pieza_faltante');
            $incidencia2->setEstado('en_gestion');
            $incidencia2->setObservaciones('Faltan los herrajes y tornillería de la estantería.');
            $this->em->persist($incidencia2);

            $this->em->flush();
        }

        $io->success('¡Datos demo de muebles poblados correctamente!');
        return Command::SUCCESS;
    }
}
