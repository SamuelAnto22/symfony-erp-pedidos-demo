<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Pedido;
use App\Repository\ClienteRepository;
use App\Repository\PedidoRepository;
use App\Repository\ProductoRepository;
use App\Service\NotificacionService;
use App\Service\PedidoManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PedidoController extends AbstractController
{
    #[Route('/pedidos', name: 'app_pedidos', methods: ['GET'])]
    public function index(Request $request, PedidoRepository $pedidoRepo, ClienteRepository $clienteRepo, ProductoRepository $productoRepo): Response
    {
        $estado = $request->query->get('estado');
        $canal = $request->query->get('canal');
        $q = $request->query->get('q');

        $qb = $pedidoRepo->createQueryBuilder('p')
            ->leftJoin('p.cliente', 'c')
            ->leftJoin('p.notificaciones', 'n')
            ->addSelect('c', 'n')
            ->orderBy('p.fechaCreacion', 'DESC');

        if ($estado) {
            $qb->andWhere('p.estado = :estado')
               ->setParameter('estado', $estado);
        }

        if ($canal) {
            $qb->andWhere('p.canal = :canal')
               ->setParameter('canal', $canal);
        }

        if ($q) {
            $qb->andWhere('p.referencia LIKE :q OR c.nombre LIKE :q OR p.transportista LIKE :q OR p.codigoSeguimiento LIKE :q')
               ->setParameter('q', '%' . $q . '%');
        }

        $pedidos = $qb->getQuery()->getResult();

        return $this->render('pedido/index.html.twig', [
            'pedidos' => $pedidos,
            'clientes' => $clienteRepo->findAll(),
            'productos' => $productoRepo->findAll(),
            'currentEstado' => $estado,
            'currentCanal' => $canal,
            'currentQ' => $q,
        ]);
    }

    #[Route('/pedidos/{id}', name: 'app_pedido_detalle', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function detalle(int $id, PedidoRepository $pedidoRepo): Response
    {
        $pedido = $pedidoRepo->find($id);
        if (!$pedido) {
            throw $this->createNotFoundException('Pedido no encontrado');
        }

        return $this->render('pedido/detalle.html.twig', [
            'pedido' => $pedido,
        ]);
    }

    #[Route('/api/pedidos', name: 'api_pedidos_list', methods: ['GET'])]
    public function apiList(PedidoRepository $pedidoRepo): JsonResponse
    {
        $pedidos = $pedidoRepo->findAll();
        $data = [];

        foreach ($pedidos as $p) {
            $data[] = [
                'id' => $p->getId(),
                'referencia' => $p->getReferencia(),
                'estado' => $p->getEstado(),
                'canal' => $p->getCanal(),
                'transportista' => $p->getTransportista(),
                'codigoSeguimiento' => $p->getCodigoSeguimiento(),
                'total' => $p->getTotal(),
                'cliente' => $p->getCliente()?->getNombre(),
            ];
        }

        return $this->json($data, Response::HTTP_OK);
    }

    #[Route('/api/pedidos', name: 'api_pedidos_create', methods: ['POST'])]
    public function apiCreate(Request $request, PedidoManager $pedidoManager): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        if (!$payload) {
            $payload = $request->request->all();
        }

        $referencia = $payload['referencia'] ?? ('PED-' . date('Y') . '-' . rand(1000, 9999));
        $clienteId = isset($payload['clienteId']) ? (int)$payload['clienteId'] : null;
        $clienteNombre = $payload['cliente'] ?? $payload['nombreCliente'] ?? 'Cliente General';
        $email = $payload['email'] ?? 'cliente@nexus-erp.es';
        $canal = $payload['canal'] ?? 'web';
        $items = $payload['items'] ?? [];

        try {
            if (!empty($items) && $clienteId) {
                // Crear con líneas estructuradas y transaccionales
                $pedido = $pedidoManager->crearPedidoConLineas($clienteId, $referencia, $canal, $items);
            } else {
                // Creación simplificada por compatibilidad
                $total = $payload['total'] ?? '100.00';
                $pedido = $pedidoManager->crearPedido($clienteNombre, $email, $referencia, (string)$total, $canal);
            }

            return $this->json([
                'success' => true,
                'message' => 'Pedido creado correctamente',
                'id' => $pedido->getId(),
                'referencia' => $pedido->getReferencia(),
                'estado' => $pedido->getEstado(),
            ], Response::HTTP_CREATED);
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/pedidos/{id}/estado', name: 'app_pedido_estado', methods: ['POST'])]
    public function cambiarEstado(int $id, Request $request, PedidoRepository $pedidoRepo, EntityManagerInterface $em, NotificacionService $notificacionService): JsonResponse
    {
        $pedido = $pedidoRepo->find($id);
        if (!$pedido) {
            return $this->json(['success' => false, 'message' => 'Pedido no encontrado'], 404);
        }

        $payload = json_decode($request->getContent(), true) ?? $request->request->all();
        $nuevoEstado = $payload['estado'] ?? null;
        $transportista = $payload['transportista'] ?? null;
        $tracking = $payload['codigoSeguimiento'] ?? null;

        $estadosValidos = ['pendiente', 'preparando', 'enviado', 'entregado', 'facturado', 'cancelado'];
        if (!in_array($nuevoEstado, $estadosValidos)) {
            return $this->json(['success' => false, 'message' => 'Estado inválido'], 400);
        }

        $estadoAnterior = $pedido->getEstado();
        $pedido->setEstado($nuevoEstado);

        if ($transportista) {
            $pedido->setTransportista($transportista);
        }
        if ($tracking) {
            $pedido->setCodigoSeguimiento($tracking);
        }

        $em->flush();

        // Disparar notificaciones si pasa a enviado o entregado
        if ($nuevoEstado === 'enviado' && $estadoAnterior !== 'enviado') {
            $t = $pedido->getTransportista() ?? 'SEUR';
            $tr = $pedido->getCodigoSeguimiento();
            if (!$tr) {
                $tr = 'TRK-' . strtoupper(substr(md5((string)$pedido->getId() . time()), 0, 10));
                $pedido->setCodigoSeguimiento($tr);
                $em->flush();
            }
            if (!$pedido->getTransportista()) {
                $pedido->setTransportista('SEUR');
                $em->flush();
            }
            $notificacionService->registrarEnvio($pedido, $pedido->getTransportista(), $tr);
        } elseif ($nuevoEstado === 'entregado' && $estadoAnterior !== 'entregado') {
            $notificacionService->registrarTrustpilot($pedido);
        }

        return $this->json([
            'success' => true,
            'message' => 'Estado del pedido actualizado correctamente',
            'estado' => $pedido->getEstado(),
            'transportista' => $pedido->getTransportista(),
            'codigoSeguimiento' => $pedido->getCodigoSeguimiento(),
        ]);
    }

    #[Route('/api/pedidos/facturar', name: 'api_pedidos_facturar', methods: ['POST'])]
    public function apiFacturar(Request $request, PedidoManager $pedidoManager, NotificacionService $notificacionService, EntityManagerInterface $em): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);
        $ids = $payload['pedidosIds'] ?? [];

        if (empty($ids)) {
            $count = $pedidoManager->facturarPendientes();
            return $this->json([
                'success' => true,
                'facturados' => $count,
                'message' => "Se han facturado {$count} pedidos pendientes."
            ]);
        }

        $resultado = $pedidoManager->facturarLote($ids);

        // Disparar trustpilot para los facturados
        foreach ($ids as $pedidoId) {
            $ped = $em->getRepository(Pedido::class)->find($pedidoId);
            if ($ped && $ped->getEstado() === 'facturado') {
                $notificacionService->registrarTrustpilot($ped);
            }
        }

        return $this->json([
            'success' => true,
            'facturados' => $resultado['facturados'],
            'omitidos' => $resultado['omitidos'],
            'errores' => $resultado['errores'],
            'message' => "Facturados {$resultado['facturados']} pedidos correctamente."
        ]);
    }
}
