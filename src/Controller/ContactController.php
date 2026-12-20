<?php

namespace App\Controller;

use App\Entity\Contact;
use App\Form\ContactType;
use App\Repository\ContactRepository;
use App\Service\AvatarUploader;
use App\Service\ContactExporter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/contacts')]
class ContactController extends AbstractController
{
    #[Route('', name: 'app_contact_index', methods: ['GET'])]
    public function index(Request $request, ContactRepository $contactRepository): Response
    {
        $query = trim((string) $request->query->get('q', ''));
        $contacts = $contactRepository->search($query !== '' ? $query : null);

        return $this->render('contact/index.html.twig', [
            'contacts' => $contacts,
            'query' => $query,
        ]);
    }

    #[Route('/new', name: 'app_contact_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        AvatarUploader $avatarUploader,
    ): Response {
        $contact = new Contact();
        $form = $this->createForm(ContactType::class, $contact);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $uploadedFileName = null;
            $avatarFile = $form->get('avatarFile')->getData();

            try {
                if ($avatarFile instanceof UploadedFile) {
                    $uploadedFileName = $avatarUploader->upload($avatarFile);
                    $contact->setAvatar($uploadedFileName);
                }

                $entityManager->persist($contact);
                $entityManager->flush();

                $this->addFlash(
                    'success',
                    sprintf('Контакт «%s» успешно создан.', $contact->getFullName())
                );

                return $this->redirectToRoute('app_contact_show', ['id' => $contact->getId()], Response::HTTP_SEE_OTHER);
            } catch (\Throwable $e) {
                if ($uploadedFileName !== null) {
                    $avatarUploader->delete($uploadedFileName);
                    $contact->setAvatar(null);
                }

                $this->addFlash('error', 'Не удалось сохранить контакт. Попробуйте ещё раз.');
            }
        }

        return $this->render('contact/new.html.twig', [
            'contact' => $contact,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_contact_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Contact $contact): Response
    {
        return $this->render('contact/show.html.twig', [
            'contact' => $contact,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_contact_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Contact $contact,
        EntityManagerInterface $entityManager,
        AvatarUploader $avatarUploader,
    ): Response {
        $form = $this->createForm(ContactType::class, $contact);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $oldAvatar = $contact->getAvatar();
            $newAvatar = null;
            $avatarFile = $form->get('avatarFile')->getData();

            try {
                if ($avatarFile instanceof UploadedFile) {
                    $newAvatar = $avatarUploader->upload($avatarFile);
                    $contact->setAvatar($newAvatar);
                }

                $entityManager->flush();

                if ($newAvatar !== null && $oldAvatar !== null) {
                    $avatarUploader->delete($oldAvatar);
                }

                $this->addFlash(
                    'success',
                    sprintf('Контакт «%s» успешно обновлён.', $contact->getFullName())
                );

                return $this->redirectToRoute('app_contact_show', ['id' => $contact->getId()], Response::HTTP_SEE_OTHER);
            } catch (\Throwable $e) {
                if ($newAvatar !== null) {
                    $avatarUploader->delete($newAvatar);
                    $contact->setAvatar($oldAvatar);
                }

                $this->addFlash('error', 'Не удалось обновить контакт. Попробуйте ещё раз.');
            }
        }

        return $this->render('contact/edit.html.twig', [
            'contact' => $contact,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_contact_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(
        Request $request,
        Contact $contact,
        EntityManagerInterface $entityManager,
        AvatarUploader $avatarUploader,
    ): Response {
        if (!$this->isCsrfTokenValid('delete_contact_'.$contact->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Неверный CSRF-токен. Контакт не был удалён.');

            return $this->redirectToRoute('app_contact_index');
        }

        $fullName = $contact->getFullName();
        $avatar = $contact->getAvatar();

        try {
            $entityManager->remove($contact);
            $entityManager->flush();
            $avatarUploader->delete($avatar);
            $this->addFlash('success', sprintf('Контакт «%s» удалён.', $fullName));
        } catch (\Throwable $e) {
            $this->addFlash('error', 'Не удалось удалить контакт. Попробуйте ещё раз.');
        }

        return $this->redirectToRoute('app_contact_index');
    }

    #[Route('/export', name: 'app_contact_export', methods: ['GET'])]
    public function export(
        Request $request,
        ContactRepository $contactRepository,
        ContactExporter $contactExporter,
    ): Response {
        $query = trim((string) $request->query->get('q', ''));
        $contacts = $contactRepository->search($query !== '' ? $query : null);

        try {
            $path = $contactExporter->exportToCsv($contacts);
        } catch (\Throwable $e) {
            $this->addFlash('error', 'Не удалось сформировать CSV-файл экспорта.');

            return $this->redirectToRoute('app_contact_index', ['q' => $query]);
        }

        $response = new BinaryFileResponse($path);
        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, basename($path));

        return $response;
    }
}
