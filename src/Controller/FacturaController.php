<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\FacturaRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class FacturaController extends AbstractController
{
    #[Route('/facturas', name: 'app_facturas', methods: ['GET'])]
    public function index(Request $request, FacturaRepository $facturaRepo): Response
    {
        $estadoPago = $request->query->get('estadoPago');
        $q = $request->query->get('q');

        $qb = $facturaRepo->createQueryBuilder('f')
            ->leftJoin('f.pedido', 'p')
            ->leftJoin('p.cliente', 'c')
            ->addSelect('p', 'c')
            ->orderBy('f.fechaEmision', 'DESC');

        if ($estadoPago) {
            $qb->andWhere('f.estadoPago = :estadoPago')
               ->setParameter('estadoPago', $estadoPago);
        }

        if ($q) {
            $qb->andWhere('f.numero LIKE :q OR c.nombre LIKE :q OR p.referencia LIKE :q')
               ->setParameter('q', '%' . $q . '%');
        }

        $facturas = $qb->getQuery()->getResult();

        $totalGeneral = 0.0;
        $totalPendiente = 0.0;
        foreach ($facturaRepo->findAll() as $fact) {
            $totalGeneral += (float)$fact->getTotal();
            if ($fact->getEstadoPago() === 'pendiente') {
                $totalPendiente += (float)$fact->getTotal();
            }
        }

        return $this->render('factura/index.html.twig', [
            'facturas' => $facturas,
            'totalGeneral' => $totalGeneral,
            'totalPendiente' => $totalPendiente,
            'currentEstadoPago' => $estadoPago,
            'currentQ' => $q,
        ]);
    }

    #[Route('/api/facturas/{id}/pagar', name: 'api_factura_pagar', methods: ['POST'])]
    public function marcarPagada(int $id, FacturaRepository $facturaRepo, EntityManagerInterface $em): JsonResponse
    {
        $factura = $facturaRepo->find($id);
        if (!$factura) {
            return $this->json(['success' => false, 'message' => 'Factura no encontrada'], 404);
        }

        $factura->setEstadoPago('pagado');
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Factura marcada como pagada correctamente',
            'estadoPago' => 'pagado',
        ]);
    }

    #[Route('/facturas/{id}/imprimir', name: 'app_factura_imprimir', methods: ['GET'])]
    public function imprimir(int $id, FacturaRepository $facturaRepo): Response
    {
        $factura = $facturaRepo->find($id);
        if (!$factura) {
            throw $this->createNotFoundException('Factura no encontrada');
        }

        return $this->render('factura/imprimir.html.twig', [
            'factura' => $factura,
        ]);
    }
}
