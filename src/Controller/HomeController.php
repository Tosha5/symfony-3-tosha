<?php

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\ContactRepository;
use App\Repository\TagRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        ContactRepository $contactRepository,
        CategoryRepository $categoryRepository,
        TagRepository $tagRepository,
    ): Response {
        return $this->render('home/index.html.twig', [
            'contactsCount' => $contactRepository->count([]),
            'categoriesCount' => $categoryRepository->count([]),
            'tagsCount' => $tagRepository->count([]),
            'recentContacts' => $contactRepository->findBy([], ['createdAt' => 'DESC'], 5),
        ]);
    }
}
