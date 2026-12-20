<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class WarehouseController extends AbstractController
{
    #[Route('/warehouses', name: 'warehouse_index', methods: ['GET'])]
    public function index(EntityManagerInterface $entityManager): Response
    {
        // LEFT JOIN оставляет в списке даже склады без товаров.
        $query = $entityManager->createQuery('
            SELECT warehouse.id, warehouse.name, warehouse.address, COUNT(product.id) AS productCount
            FROM App\Entity\Warehouse warehouse
            LEFT JOIN warehouse.products product
            GROUP BY warehouse.id, warehouse.name, warehouse.address
            ORDER BY warehouse.name
        ');
        $warehouses = $query->getArrayResult();

        return $this->render('warehouse/index.html.twig', ['warehouses' => $warehouses]);
    }
}
