<?php
// src/Controller/TrainingLogController.php
namespace App\Controller;

use App\Entity\TrainingLog;
use App\Form\TrainingLogType;
use App\Repository\TrainingLogRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('')]  // ← ПУСТОЙ префикс
final class TrainingLogController extends AbstractController
{
    #[Route('/progress', name: 'app_training_log_index', methods: ['GET'])]
    public function index(TrainingLogRepository $repository): Response
    {
        $user = $this->getUser();
        
        if (!$user) {
            throw $this->createAccessDeniedException('Войдите, чтобы просмотреть прогресс');
        }

        $logs = $repository->findBy(['user' => $user], ['date' => 'DESC']);

        return $this->render('training_log/index.html.twig', [
            'training_logs' => $logs,
        ]);
    }

    #[Route('/progress/new', name: 'app_training_log_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $trainingLog = new TrainingLog();
        $form = $this->createForm(TrainingLogType::class, $trainingLog);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // ✅ Автоматически привязываем к текущему пользователю
            /** @var User $user */
            $user = $this->getUser();
            $trainingLog->setUser($user);
            
            $entityManager->persist($trainingLog);
            $entityManager->flush();

            return $this->redirectToRoute('app_training_log_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('training_log/new.html.twig', [
            'training_log' => $trainingLog,
            'form' => $form,
        ]);
    }

    #[Route('/progress/{id}', name: 'app_training_log_show', methods: ['GET'])]
    public function show(TrainingLog $trainingLog): Response
    {
        return $this->render('training_log/show.html.twig', [
            'training_log' => $trainingLog,
        ]);
    }

    #[Route('/progress/{id}/edit', name: 'app_training_log_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, TrainingLog $trainingLog, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(TrainingLogType::class, $trainingLog);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_training_log_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('training_log/edit.html.twig', [
            'training_log' => $trainingLog,
            'form' => $form,
        ]);
    }

    #[Route('/progress/{id}', name: 'app_training_log_delete', methods: ['POST'])]
    public function delete(Request $request, TrainingLog $trainingLog, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$trainingLog->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($trainingLog);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_training_log_index', [], Response::HTTP_SEE_OTHER);
    }
}
