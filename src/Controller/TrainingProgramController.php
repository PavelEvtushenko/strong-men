<?php

namespace App\Controller;

use App\Entity\TrainingProgram;
use App\Entity\User; // ✅ Обязательно
use App\Form\TrainingProgramType;
use App\Repository\TrainingProgramRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RedirectResponse; // ✅ ПРАВИЛЬНЫЙ импорт!
use Symfony\Component\Routing\Attribute\Route;

#[Route('/training/program')]
final class TrainingProgramController extends AbstractController
{
    
    #[Route(name: 'app_training_program_index', methods: ['GET'])]
    public function index(TrainingProgramRepository $trainingProgramRepository): Response
    {
        $programs = $trainingProgramRepository->findAll();
        $favIds = [];

        if ($this->getUser()) {
            /** @var User $user */
            $user = $this->getUser();
            $favIds = $user->getFavoritePrograms()
                ->map(fn($p) => $p->getId())
                ->toArray();
        }

        return $this->render('training_program/index.html.twig', [
            'training_programs' => $programs,
            'favIds' => $favIds,
        ]);
    }

    #[Route('/new', name: 'app_training_program_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $trainingProgram = new TrainingProgram();
        $form = $this->createForm(TrainingProgramType::class, $trainingProgram);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($trainingProgram);
            $entityManager->flush();

            return $this->redirectToRoute('app_training_program_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('training_program/new.html.twig', [
            'training_program' => $trainingProgram,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_training_program_show', methods: ['GET'])]
    public function show(TrainingProgram $trainingProgram): Response
    {
        return $this->render('training_program/show.html.twig', [
            'training_program' => $trainingProgram,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_training_program_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, TrainingProgram $trainingProgram, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(TrainingProgramType::class, $trainingProgram);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_training_program_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('training_program/edit.html.twig', [
            'training_program' => $trainingProgram,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_training_program_delete', methods: ['POST'])]
    public function delete(Request $request, TrainingProgram $trainingProgram, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$trainingProgram->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($trainingProgram);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_training_program_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/training/{id}/favorite', name: 'app_training_program_favorite', methods: ['POST'])]
    public function favorite(TrainingProgram $program, EntityManagerInterface $em): RedirectResponse
    {
    // 1. Получаем текущего авторизованного пользователя
    /** @var User $user */
    $user = $this->getUser();
    
    // 2. Если пользователь НЕ вошел — блокируем (ошибка 403)
    if (!$user) {
        throw $this->createAccessDeniedException();
    }

    // 3. Добавляем программу в коллекцию избранного пользователя
    // (внутри вызывается коллекция->add() и синхронизация обратной стороны)
    $user->addFavoriteProgram($program);
    
    // 4. Говорим Doctrine: "Запомни изменение в коллекции"
    $em->persist($user);
    
    // 5. Сохраняем всё в базу данных (запись в таблицу user_training_program)
    $em->flush();

    // 6. Показываем сообщение об успехе
    $this->addFlash('success', 'Добавлено в мои программы');
    
    // 7. Возвращаем пользователя обратно на страницу списка программ
    return $this->redirectToRoute('app_training_program_index');
    }

    #[Route('/training/{id}/unfavorite', name: 'app_training_program_unfavorite', methods: ['POST'])]
    public function unfavorite(TrainingProgram $program, EntityManagerInterface $em): RedirectResponse
    {
    // 1. Получаем пользователя
    $user = $this->getUser();
    
    // 2. Проверка: если не вошел — ошибка
    if (!$user) {
        throw $this->createAccessDeniedException();
    }

    // 3. Удаляем программу из коллекции избранного
    $user->removeFavoriteProgram($program);
    
    // 4. Сохраняем изменение
    $em->persist($user);
    $em->flush();

    // 5. Сообщение об успехе
    $this->addFlash('success', 'Удалено из моих программ');
    
    // 6. Возврат на список программ
    return $this->redirectToRoute('app_training_program_index');
    }

    
}
