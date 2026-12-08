<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Producto;
use App\Repository\ProductoRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ProductoController extends AbstractController
{
    #[Route('/productos', name: 'app_productos', methods: ['GET'])]
    public function index(Request $request, ProductoRepository $productoRepo): Response
    {
        $q = $request->query->get('q');
        $filtro = $request->query->get('filtro');

        $qb = $productoRepo->createQueryBuilder('p')
            ->orderBy('p.nombre', 'ASC');

        if ($q) {
            $qb->andWhere('p.nombre LIKE :q OR p.sku LIKE :q')
               ->setParameter('q', '%' . $q . '%');
        }

        if ($filtro === 'bajo') {
            $qb->andWhere('p.stockActual <= p.stockMinimo');
        }

        $productos = $qb->getQuery()->getResult();
        $stockBajoCount = count($productoRepo->findStockBajo());

        return $this->render('producto/index.html.twig', [
            'productos' => $productos,
            'stockBajoCount' => $stockBajoCount,
            'currentQ' => $q,
            'currentFiltro' => $filtro,
        ]);
    }

    #[Route('/productos/{id}', name: 'app_producto_detalle', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function detalle(int $id, ProductoRepository $productoRepo): Response
    {
        $producto = $productoRepo->find($id);
        if (!$producto) {
            throw $this->createNotFoundException('Producto no encontrado');
        }

        return $this->render('producto/detalle.html.twig', [
            'producto' => $producto,
        ]);
    }

    #[Route('/productos/nuevo', name: 'app_producto_nuevo', methods: ['POST'])]
    public function nuevo(Request $request, EntityManagerInterface $em, ProductoRepository $productoRepo): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? $request->request->all();

        $sku = trim($data['sku'] ?? '');
        $nombre = trim($data['nombre'] ?? '');
        $precio = $data['precioUnitario'] ?? $data['precio'] ?? '0';
        $stock = (int)($data['stockActual'] ?? $data['stock'] ?? 0);
        $min = (int)($data['stockMinimo'] ?? $data['min'] ?? 5);
        $imagenUrl = trim($data['imagenUrl'] ?? '');

        if (!$sku || !$nombre) {
            return $this->json(['success' => false, 'message' => 'SKU y nombre son obligatorios'], 400);
        }

        if ($productoRepo->findOneBy(['sku' => $sku])) {
            return $this->json(['success' => false, 'message' => 'El SKU ya existe'], 400);
        }

        $producto = new Producto();
        $producto->setSku($sku);
        $producto->setNombre($nombre);
        $producto->setPrecioUnitario((string)$precio);
        $producto->setStockActual($stock);
        $producto->setStockMinimo($min);
        $producto->setActivo(true);
        $producto->setImagenUrl($imagenUrl ?: null);

        $em->persist($producto);
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Producto creado correctamente',
        ]);
    }

    #[Route('/productos/{id}/editar', name: 'app_producto_editar', methods: ['POST'])]
    public function editar(int $id, Request $request, ProductoRepository $productoRepo, EntityManagerInterface $em): JsonResponse
    {
        $producto = $productoRepo->find($id);
        if (!$producto) {
            return $this->json(['success' => false, 'message' => 'Producto no encontrado'], 404);
        }

        $data = json_decode($request->getContent(), true) ?? $request->request->all();

        $sku = trim($data['sku'] ?? '');
        $nombre = trim($data['nombre'] ?? '');
        $precio = $data['precioUnitario'] ?? $data['precio'] ?? '0';
        $stock = (int)($data['stockActual'] ?? $data['stock'] ?? 0);
        $min = (int)($data['stockMinimo'] ?? $data['min'] ?? 5);
        $imagenUrl = trim($data['imagenUrl'] ?? '');

        if (!$sku || !$nombre) {
            return $this->json(['success' => false, 'message' => 'SKU y nombre son obligatorios'], 400);
        }

        $existing = $productoRepo->findOneBy(['sku' => $sku]);
        if ($existing && $existing->getId() !== $producto->getId()) {
            return $this->json(['success' => false, 'message' => 'El SKU ya está en uso por otro producto'], 400);
        }

        $producto->setSku($sku);
        $producto->setNombre($nombre);
        $producto->setPrecioUnitario((string)$precio);
        $producto->setStockActual($stock);
        $producto->setStockMinimo($min);
        $producto->setImagenUrl($imagenUrl ?: null);

        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Producto actualizado correctamente',
        ]);
    }

    #[Route('/productos/{id}/eliminar', name: 'app_producto_eliminar', methods: ['POST'])]
    public function eliminar(int $id, ProductoRepository $productoRepo, EntityManagerInterface $em): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->json(['success' => false, 'message' => 'Acceso denegado. Se requiere rol ADMIN.'], 403);
        }

        $producto = $productoRepo->find($id);
        if (!$producto) {
            return $this->json(['success' => false, 'message' => 'Producto no encontrado'], 404);
        }

        if (!$producto->getLineasPedido()->isEmpty()) {
            // Tiene pedidos asociados: soft delete / archivar
            $producto->setActivo(false);
            $em->flush();
            return $this->json([
                'success' => true,
                'message' => 'El producto tiene pedidos asociados; ha sido archivado (descontinuado) correctamente.',
            ]);
        } else {
            // Sin pedidos: eliminar de BD
            $em->remove($producto);
            $em->flush();
            return $this->json([
                'success' => true,
                'message' => 'Producto eliminado correctamente de la base de datos.',
            ]);
        }
    }

    #[Route('/productos/{id}/stock', name: 'app_producto_stock_update', methods: ['POST'])]
    public function updateStock(int $id, Request $request, ProductoRepository $productoRepo, EntityManagerInterface $em): JsonResponse
    {
        $producto = $productoRepo->find($id);
        if (!$producto) {
            return $this->json(['success' => false, 'message' => 'Producto no encontrado'], 404);
        }

        $payload = json_decode($request->getContent(), true) ?? $request->request->all();
        $delta = isset($payload['delta']) ? (int)$payload['delta'] : (int)$request->request->get('delta', 0);
        $nuevoStock = isset($payload['stock']) ? (int)$payload['stock'] : null;

        if ($nuevoStock !== null) {
            $producto->setStockActual(max(0, $nuevoStock));
        } else {
            $producto->setStockActual(max(0, $producto->getStockActual() + $delta));
        }

        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Stock actualizado correctamente',
            'stockActual' => $producto->getStockActual(),
            'stockMinimo' => $producto->getStockMinimo(),
        ]);
    }
}
