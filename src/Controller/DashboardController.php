<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\PedidoRepository;
use App\Repository\ProductoRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    #[Route('/', name: 'app_dashboard', methods: ['GET'])]
    public function index(PedidoRepository $pedidoRepo, ProductoRepository $productoRepo): Response
    {
        $pedidos = $pedidoRepo->findBy([], ['fechaCreacion' => 'DESC'], 10);

        $totalFacturado = 0.0;
        $pendientesCount = 0;
        $totalPedidos = count($pedidoRepo->findAll());
        $sumaTotal = 0.0;

        foreach ($pedidoRepo->findAll() as $p) {
            $sumaTotal += (float) $p->getTotal();
            if ($p->getEstado() === 'facturado') {
                $totalFacturado += (float) $p->getTotal();
            }
            if ($p->getEstado() === 'pendiente') {
                $pendientesCount++;
            }
        }

        $ticketMedio = $totalPedidos > 0 ? $sumaTotal / $totalPedidos : 0.0;
        $stockBajo = $productoRepo->findStockBajo();

        return $this->render('dashboard/index.html.twig', [
            'pedidos' => $pedidos,
            'totalFacturado' => $totalFacturado,
            'pendientesCount' => $pendientesCount,
            'stockBajoCount' => count($stockBajo),
            'ticketMedio' => $ticketMedio,
            'stockBajo' => $stockBajo,
            'productos' => $productoRepo->findAll(),
        ]);
    }
}
