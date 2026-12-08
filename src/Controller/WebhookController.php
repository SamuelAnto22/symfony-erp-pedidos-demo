<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Cliente;
use App\Entity\LineaPedido;
use App\Entity\Pedido;
use App\Repository\ClienteRepository;
use App\Repository\ProductoRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class WebhookController extends AbstractController
{
    #[Route('/api/webhooks/marketplace', name: 'api_webhook_marketplace', methods: ['POST'])]
    public function marketplace(
        Request $request,
        EntityManagerInterface $em,
        ClienteRepository $clienteRepo,
        ProductoRepository $productoRepo
    ): JsonResponse {
        $payload = json_decode($request->getContent(), true);
        if (!$payload) {
            $payload = $request->request->all();
        }

        $canal = $payload['canal'] ?? 'amazon';
        $referencia = $payload['referencia'] ?? ('PED-WH-' . date('Ymd') . '-' . rand(100, 999));
        $clienteData = $payload['cliente'] ?? [];
        $items = $payload['lineas'] ?? $payload['items'] ?? [];

        if (empty($items)) {
            return $this->json(['success' => false, 'message' => 'El pedido debe contener al menos una línea de producto'], 400);
        }

        $em->beginTransaction();
        try {
            // 1. Get or create client
            $email = $clienteData['email'] ?? 'marketplace@nexus-erp.es';
            $cliente = $clienteRepo->findOneBy(['email' => $email]);
            if (!$cliente) {
                $cliente = new Cliente();
                $cliente->setNombre($clienteData['nombre'] ?? 'Cliente Marketplace ' . ucfirst($canal));
                $cliente->setEmail($email);
                $cliente->setTelefono($clienteData['telefono'] ?? '+34 900 123 456');
                $cliente->setNifCif($clienteData['nifCif'] ?? 'B00000000');
                $em->persist($cliente);
            }

            // Check if reference already exists
            $existing = $em->getRepository(Pedido::class)->findOneBy(['referencia' => $referencia]);
            if ($existing) {
                return $this->json(['success' => false, 'message' => 'La referencia de pedido ya existe'], 400);
            }

            $pedido = new Pedido();
            $pedido->setReferencia($referencia);
            $pedido->setCanal(in_array($canal, ['web', 'amazon', 'miravia', 'pccomponentes']) ? $canal : 'amazon');
            $pedido->setEstado('pendiente');
            $pedido->setCliente($cliente);
            $pedido->setFechaCreacion(new \DateTimeImmutable());

            $totalGeneral = '0.00';

            foreach ($items as $item) {
                $producto = null;
                if (isset($item['sku'])) {
                    $producto = $productoRepo->findOneBy(['sku' => $item['sku']]);
                } elseif (isset($item['productoId'])) {
                    $producto = $productoRepo->find($item['productoId']);
                }

                if (!$producto) {
                    throw new \InvalidArgumentException(sprintf('Producto no encontrado (SKU: %s)', $item['sku'] ?? 'N/A'));
                }

                $cantidad = (int)($item['cantidad'] ?? 1);
                if ($cantidad <= 0) {
                    throw new \InvalidArgumentException('La cantidad debe ser mayor a 0');
                }

                if ($producto->getStockActual() < $cantidad) {
                    throw new \RuntimeException(sprintf('Stock insuficiente para %s (Disponible: %d, Solicitado: %d)', $producto->getNombre(), $producto->getStockActual(), $cantidad));
                }

                // Descontar stock
                $producto->setStockActual($producto->getStockActual() - $cantidad);

                $precioUnitario = $producto->getPrecioUnitario();
                $subtotal = bcmul($precioUnitario, (string)$cantidad, 2);
                $totalGeneral = bcadd($totalGeneral, $subtotal, 2);

                $linea = new LineaPedido();
                $linea->setProducto($producto);
                $linea->setCantidad($cantidad);
                $linea->setPrecioUnitario($precioUnitario);
                $linea->setSubtotal($subtotal);

                $pedido->addLineaPedido($linea);
                $em->persist($producto);
                $em->persist($linea);
            }

            $pedido->setTotal($totalGeneral);
            $em->persist($pedido);
            $em->flush();
            $em->commit();

            return $this->json([
                'success' => true,
                'message' => 'Pedido de webhook procesado correctamente',
                'data' => [
                    'id' => $pedido->getId(),
                    'referencia' => $pedido->getReferencia(),
                    'canal' => $pedido->getCanal(),
                    'total' => $pedido->getTotal(),
                    'estado' => $pedido->getEstado(),
                ]
            ], 201);

        } catch (\Throwable $e) {
            $em->rollback();
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
}
