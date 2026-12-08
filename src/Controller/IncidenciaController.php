<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Incidencia;
use App\Repository\IncidenciaRepository;
use App\Repository\PedidoRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class IncidenciaController extends AbstractController
{
    #[Route('/incidencias', name: 'app_incidencias', methods: ['GET'])]
    public function index(Request $request, IncidenciaRepository $incidenciaRepo, PedidoRepository $pedidoRepo): Response
    {
        $estado = $request->query->get('estado');
        $q = $request->query->get('q');

        $qb = $incidenciaRepo->createQueryBuilder('i')
            ->leftJoin('i.pedido', 'p')
            ->leftJoin('p.cliente', 'c')
            ->addSelect('p', 'c')
            ->orderBy('i.fechaCreacion', 'DESC');

        if ($estado) {
            $qb->andWhere('i.estado = :estado')
               ->setParameter('estado', $estado);
        }

        if ($q) {
            $qb->andWhere('i.observaciones LIKE :q OR p.referencia LIKE :q OR c.nombre LIKE :q')
               ->setParameter('q', '%' . $q . '%');
        }

        $incidencias = $qb->getQuery()->getResult();
        $totalAbiertas = $incidenciaRepo->count(['estado' => 'abierta']);
        $pedidos = $pedidoRepo->findBy([], ['fechaCreacion' => 'DESC'], 50);

        return $this->render('incidencia/index.html.twig', [
            'incidencias' => $incidencias,
            'totalAbiertas' => $totalAbiertas,
            'pedidos' => $pedidos,
            'currentEstado' => $estado,
            'currentQ' => $q,
        ]);
    }

    #[Route('/incidencias/nueva', name: 'app_incidencia_nueva', methods: ['POST'])]
    public function nueva(Request $request, EntityManagerInterface $em, PedidoRepository $pedidoRepo): JsonResponse
    {
        $payload = json_decode($request->getContent(), true) ?? $request->request->all();

        $pedidoId = isset($payload['pedidoId']) ? (int)$payload['pedidoId'] : 0;
        $tipo = trim($payload['tipo'] ?? 'rotura_transporte');
        $importe = $payload['importeReembolso'] ?? null;
        $observaciones = trim($payload['observaciones'] ?? '');

        $pedido = $pedidoRepo->find($pedidoId);
        if (!$pedido) {
            return $this->json(['success' => false, 'message' => 'Pedido asociado no encontrado'], 404);
        }

        $tiposValidos = ['rotura_transporte', 'pieza_faltante', 'devolucion', 'reembolso'];
        if (!in_array($tipo, $tiposValidos)) {
            return $this->json(['success' => false, 'message' => 'Tipo de incidencia inválido'], 400);
        }

        $incidencia = new Incidencia();
        $incidencia->setPedido($pedido);
        $incidencia->setTipo($tipo);
        $incidencia->setEstado('abierta');
        if ($importe !== null && $importe !== '') {
            $incidencia->setImporteReembolso((string)$importe);
        }
        $incidencia->setObservaciones($observaciones);

        $em->persist($incidencia);
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Incidencia creada correctamente',
            'id' => $incidencia->getId(),
        ], 201);
    }

    #[Route('/incidencias/{id}/estado', name: 'app_incidencia_estado', methods: ['POST'])]
    public function cambiarEstado(int $id, Request $request, IncidenciaRepository $incidenciaRepo, EntityManagerInterface $em): JsonResponse
    {
        $incidencia = $incidenciaRepo->find($id);
        if (!$incidencia) {
            return $this->json(['success' => false, 'message' => 'Incidencia no encontrada'], 404);
        }

        $payload = json_decode($request->getContent(), true) ?? $request->request->all();
        $nuevoEstado = $payload['estado'] ?? null;
        $reponerStock = !empty($payload['reponerStock']);

        $estadosValidos = ['abierta', 'en_gestion', 'resuelta'];
        if (!in_array($nuevoEstado, $estadosValidos)) {
            return $this->json(['success' => false, 'message' => 'Estado inválido'], 400);
        }

        $estadoAnterior = $incidencia->getEstado();
        $incidencia->setEstado($nuevoEstado);

        // Si se resuelve y se pide reponer stock (o por defecto en devolución/rotura al resolver)
        if ($nuevoEstado === 'resuelta' && $estadoAnterior !== 'resuelta' && ($reponerStock || in_array($incidencia->getTipo(), ['devolucion', 'rotura_transporte']))) {
            $pedido = $incidencia->getPedido();
            if ($pedido) {
                foreach ($pedido->getLineasPedido() as $linea) {
                    $producto = $linea->getProducto();
                    if ($producto) {
                        $producto->setStockActual($producto->getStockActual() + $linea->getCantidad());
                        $em->persist($producto);
                    }
                }
            }
        }

        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Estado de incidencia actualizado' . ($reponerStock ? ' y stock repondo correctamente' : ''),
            'estado' => $incidencia->getEstado(),
        ]);
    }
}
