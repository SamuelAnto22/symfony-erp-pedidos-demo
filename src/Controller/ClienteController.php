<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Cliente;
use App\Repository\ClienteRepository;
use App\Repository\PedidoRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ClienteController extends AbstractController
{
    #[Route('/clientes', name: 'app_clientes', methods: ['GET'])]
    public function index(Request $request, ClienteRepository $clienteRepo, PedidoRepository $pedidoRepo): Response
    {
        $q = $request->query->get('q');

        $qb = $clienteRepo->createQueryBuilder('c')
            ->leftJoin('c.pedidos', 'p')
            ->addSelect('p')
            ->orderBy('c.nombre', 'ASC');

        if ($q) {
            $qb->andWhere('c.nombre LIKE :q OR c.email LIKE :q OR c.telefono LIKE :q OR c.nifCif LIKE :q')
               ->setParameter('q', '%' . $q . '%');
        }

        $clientes = $qb->getQuery()->getResult();

        $stats = [];
        foreach ($clientes as $cliente) {
            $totalBilled = 0.0;
            $totalPedidos = count($cliente->getPedidos());
            foreach ($cliente->getPedidos() as $pedido) {
                if ($pedido->getEstado() === 'facturado') {
                    $totalBilled += (float)$pedido->getTotal();
                }
            }
            $stats[$cliente->getId()] = [
                'totalPedidos' => $totalPedidos,
                'totalFacturado' => $totalBilled,
            ];
        }

        return $this->render('cliente/index.html.twig', [
            'clientes' => $clientes,
            'stats' => $stats,
            'currentQ' => $q,
        ]);
    }

    #[Route('/clientes/nuevo', name: 'app_cliente_nuevo', methods: ['POST'])]
    public function nuevo(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? $request->request->all();

        $nombre = trim($data['nombre'] ?? '');
        $email = trim($data['email'] ?? '');
        $telefono = trim($data['telefono'] ?? '');
        $nifCif = trim($data['nifCif'] ?? '');

        if (!$nombre || !$email) {
            return $this->json(['success' => false, 'message' => 'Nombre y email son obligatorios'], 400);
        }

        $cliente = new Cliente();
        $cliente->setNombre($nombre);
        $cliente->setEmail($email);
        $cliente->setTelefono($telefono ?: null);
        $cliente->setNifCif($nifCif ?: null);

        $em->persist($cliente);
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Cliente creado correctamente',
        ]);
    }

    #[Route('/clientes/{id}/editar', name: 'app_cliente_editar', methods: ['POST'])]
    public function editar(int $id, Request $request, ClienteRepository $clienteRepo, EntityManagerInterface $em): JsonResponse
    {
        $cliente = $clienteRepo->find($id);
        if (!$cliente) {
            return $this->json(['success' => false, 'message' => 'Cliente no encontrado'], 404);
        }

        $data = json_decode($request->getContent(), true) ?? $request->request->all();

        $nombre = trim($data['nombre'] ?? '');
        $email = trim($data['email'] ?? '');
        $telefono = trim($data['telefono'] ?? '');
        $nifCif = trim($data['nifCif'] ?? '');

        if (!$nombre || !$email) {
            return $this->json(['success' => false, 'message' => 'Nombre y email son obligatorios'], 400);
        }

        $cliente->setNombre($nombre);
        $cliente->setEmail($email);
        $cliente->setTelefono($telefono ?: null);
        $cliente->setNifCif($nifCif ?: null);

        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Cliente actualizado correctamente',
        ]);
    }

    #[Route('/clientes/{id}', name: 'app_cliente_detalle', methods: ['GET'])]
    public function detalle(int $id, ClienteRepository $clienteRepo): Response
    {
        $cliente = $clienteRepo->find($id);
        if (!$cliente) {
            throw $this->createNotFoundException('Cliente no encontrado');
        }

        $totalFacturado = 0.0;
        foreach ($cliente->getPedidos() as $pedido) {
            if ($pedido->getEstado() === 'facturado') {
                $totalFacturado += (float)$pedido->getTotal();
            }
        }

        return $this->render('cliente/detalle.html.twig', [
            'cliente' => $cliente,
            'totalFacturado' => $totalFacturado,
        ]);
    }

    #[Route('/clientes/{id}/eliminar', name: 'app_cliente_eliminar', methods: ['POST'])]
    public function eliminar(int $id, ClienteRepository $clienteRepo, EntityManagerInterface $em): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->json(['success' => false, 'message' => 'Acceso denegado. Se requiere rol ADMIN.'], 403);
        }

        $cliente = $clienteRepo->find($id);
        if (!$cliente) {
            return $this->json(['success' => false, 'message' => 'Cliente no encontrado'], 404);
        }

        if (!$cliente->getPedidos()->isEmpty()) {
            $cliente->setActivo(false);
            $em->flush();
            return $this->json([
                'success' => true,
                'message' => 'El cliente tiene pedidos asociados; ha sido archivado correctamente.',
            ]);
        } else {
            $em->remove($cliente);
            $em->flush();
            return $this->json([
                'success' => true,
                'message' => 'Cliente eliminado correctamente de la base de datos.',
            ]);
        }
    }
}
