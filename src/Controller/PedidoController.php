<?php

namespace App\Controller;

use App\Repository\PedidoRepository;
use App\Service\PedidoManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PedidoController extends AbstractController
{
    // 1. PANTALLA INTERNA DEL ERP (Twig)
    #[Route('/pedidos', name: 'app_pedidos', methods: ['GET'])]
    public function index(PedidoRepository $pedidoRepo): Response
    {
        return $this->render('pedido/index.html.twig', [
            'pedidos' => $pedidoRepo->findBy([], ['id' => 'DESC']),
        ]);
    }

    // 2. API REST: Listar pedidos en JSON (ej. para app móvil externa)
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
                'total' => $p->getTotal(),
                'cliente' => $p->getCliente()->getNombre(),
            ];
        }

        return $this->json($data, Response::HTTP_OK);
    }

    // 3. API REST: Crear un pedido nuevo desde JSON (ej. webhook de Marketplace)
    #[Route('/api/pedidos', name: 'api_pedidos_create', methods: ['POST'])]
    public function apiCreate(Request $request, PedidoManager $pedidoManager): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        if (empty($payload['referencia']) || empty($payload['total']) || empty($payload['cliente'])) {
            return $this->json(['error' => 'Faltan campos obligatorios'], Response::HTTP_BAD_REQUEST);
        }

        $pedido = $pedidoManager->crearPedido(
            $payload['cliente'],
            $payload['email'] ?? 'cliente@ejemplo.com',
            $payload['referencia'],
            (string) $payload['total']
        );

        return $this->json([
            'mensaje' => 'Pedido importado correctamente',
            'id' => $pedido->getId(),
            'estado' => $pedido->getEstado(),
        ], Response::HTTP_CREATED);
    }

    // 4. ENDPOINT AJAX: Facturar pendientes desde el panel web
    #[Route('/api/pedidos/facturar', name: 'api_pedidos_facturar', methods: ['POST'])]
    public function apiFacturar(PedidoManager $pedidoManager): JsonResponse
    {
        $count = $pedidoManager->facturarPendientes();
        return $this->json(['facturados' => $count]);
    }
}
