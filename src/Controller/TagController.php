<?php

namespace App\Controller;

use App\Entity\Tag;
use App\Form\TagType;
use App\Repository\TagRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/tags')]
class TagController extends AbstractController
{
    #[Route('', name: 'app_tag_index', methods: ['GET'])]
    public function index(TagRepository $tagRepository): Response
    {
        return $this->render('tag/index.html.twig', [
            'tags' => $tagRepository->findAllOrdered(),
        ]);
    }

    #[Route('/new', name: 'app_tag_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $tag = new Tag();
        $form = $this->createForm(TagType::class, $tag);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $entityManager->persist($tag);
                $entityManager->flush();

                $this->addFlash('success', sprintf('Тег «%s» успешно создан.', $tag->getName()));

                return $this->redirectToRoute('app_tag_index', [], Response::HTTP_SEE_OTHER);
            } catch (\Throwable $e) {
                $this->addFlash('error', 'Не удалось сохранить тег. Попробуйте ещё раз.');
            }
        }

        return $this->render('tag/new.html.twig', [
            'tag' => $tag,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_tag_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Tag $tag, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(TagType::class, $tag);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $entityManager->flush();

                $this->addFlash('success', sprintf('Тег «%s» успешно обновлён.', $tag->getName()));

                return $this->redirectToRoute('app_tag_index', [], Response::HTTP_SEE_OTHER);
            } catch (\Throwable $e) {
                $this->addFlash('error', 'Не удалось обновить тег. Попробуйте ещё раз.');
            }
        }

        return $this->render('tag/edit.html.twig', [
            'tag' => $tag,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_tag_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Tag $tag, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete_tag_'.$tag->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Неверный CSRF-токен. Тег не был удалён.');

            return $this->redirectToRoute('app_tag_index');
        }

        $name = $tag->getName();

        try {
            foreach ($tag->getContacts()->toArray() as $contact) {
                $contact->removeTag($tag);
            }

            $entityManager->remove($tag);
            $entityManager->flush();
            $this->addFlash('success', sprintf('Тег «%s» удалён.', $name));
        } catch (\Throwable $e) {
            $this->addFlash('error', 'Не удалось удалить тег. Попробуйте ещё раз.');
        }

        return $this->redirectToRoute('app_tag_index');
    }
}
