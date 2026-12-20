<?php

namespace App\Controller;

use App\Entity\Product;
use App\Entity\Warehouse;
use App\Form\ProductType;
use Doctrine\DBAL\Exception as DatabaseException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ProductController extends AbstractController
{
    #[Route('/', name: 'product_index', methods: ['GET'])]
    public function index(EntityManagerInterface $entityManager): Response
    {
        // Загружаем каждый товар сразу с его складом.
        $query = $entityManager->createQuery('
            SELECT product, warehouse
            FROM App\Entity\Product product
            JOIN product.warehouse warehouse
            ORDER BY product.id DESC
        ');
        $products = $query->getResult();

        return $this->render('product/index.html.twig', ['products' => $products]);
    }

    #[Route('/products/new', name: 'product_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $product = new Product();

        // Если открыли форму из списка складов, выбираем этот склад заранее.
        $warehouseId = $request->query->getInt('warehouse');
        if ($warehouseId > 0) {
            $repository = $entityManager->getRepository(Warehouse::class);
            $warehouse = $repository->find($warehouseId);
            $product->setWarehouse($warehouse);
        }

        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                // persist готовит запись, а flush сохраняет её в базе.
                $entityManager->persist($product);
                $entityManager->flush();

                $this->addFlash('success', 'Товар добавлен на склад.');

                return $this->redirectToRoute('product_index', [], Response::HTTP_SEE_OTHER);
            } catch (DatabaseException) {
                $form->addError(new FormError('Не удалось сохранить товар. Попробуйте ещё раз.'));
            }
        }

        // Если в форме есть ошибки, показываем их рядом с полями.
        return $this->render('product/new.html.twig', ['form' => $form]);
    }
}
