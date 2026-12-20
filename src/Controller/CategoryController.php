<?php

namespace App\Controller;

use App\Entity\Category;
use App\Form\CategoryType;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/categories')]
class CategoryController extends AbstractController
{
    #[Route('', name: 'app_category_index', methods: ['GET'])]
    public function index(CategoryRepository $categoryRepository): Response
    {
        return $this->render('category/index.html.twig', [
            'categories' => $categoryRepository->findAllOrdered(),
        ]);
    }

    #[Route('/new', name: 'app_category_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $category = new Category();
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $entityManager->persist($category);
                $entityManager->flush();

                $this->addFlash('success', sprintf('Категория «%s» успешно создана.', $category->getName()));

                return $this->redirectToRoute('app_category_index', [], Response::HTTP_SEE_OTHER);
            } catch (\Throwable $e) {
                $this->addFlash('error', 'Не удалось сохранить категорию. Попробуйте ещё раз.');
            }
        }

        return $this->render('category/new.html.twig', [
            'category' => $category,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_category_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Category $category, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $entityManager->flush();

                $this->addFlash('success', sprintf('Категория «%s» успешно обновлена.', $category->getName()));

                return $this->redirectToRoute('app_category_index', [], Response::HTTP_SEE_OTHER);
            } catch (\Throwable $e) {
                $this->addFlash('error', 'Не удалось обновить категорию. Попробуйте ещё раз.');
            }
        }

        return $this->render('category/edit.html.twig', [
            'category' => $category,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_category_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Category $category, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete_category_'.$category->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Неверный CSRF-токен. Категория не была удалена.');

            return $this->redirectToRoute('app_category_index');
        }

        $contactsCount = $category->getContacts()->count();
        if ($contactsCount > 0) {
            $this->addFlash(
                'warning',
                sprintf('Нельзя удалить категорию «%s»: в ней %d контакт(ов). Сначала перенесите или удалите контакты.', $category->getName(), $contactsCount)
            );

            return $this->redirectToRoute('app_category_index');
        }

        $name = $category->getName();

        try {
            $entityManager->remove($category);
            $entityManager->flush();
            $this->addFlash('success', sprintf('Категория «%s» удалена.', $name));
        } catch (\Throwable $e) {
            $this->addFlash('error', 'Не удалось удалить категорию. Попробуйте ещё раз.');
        }

        return $this->redirectToRoute('app_category_index');
    }
}
