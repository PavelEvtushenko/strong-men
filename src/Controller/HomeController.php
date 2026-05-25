<?php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request; // ← Убедись, что импортировано (если нужен Request)
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\UserProfile;
use App\Form\UserProfileType;
use App\Entity\User; // ← ДОБАВЬ этот импорт!

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET', 'POST'])]
public function index(EntityManagerInterface $em): Response
{
        $profile = null;
        $myPrograms = []; // ← Создай пустой массив по умолчанию

        if ($this->getUser()) {
            /** @var User $user */
            $user = $this->getUser();
            $profile = $user->getProfile();
            
            // ← ДОБАВЬ ЭТУ СТРОКУ: получаем избранные программы
            $myPrograms = $user->getFavoritePrograms()->toArray();
        }

        return $this->render('home/index.html.twig', [
            'profile' => $profile,
            'myPrograms' => $myPrograms, // ← Передай в шаблон
        ]);
}
}