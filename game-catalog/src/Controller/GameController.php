<?php

namespace App\Controller;

use App\Entity\Game;
use App\Form\GameType;
use App\Service\CoverStorage;
use Doctrine\DBAL\Exception as DatabaseException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class GameController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CoverStorage $covers,
    ) {
    }

    #[Route('/', name: 'game_index', methods: ['GET'])]
    public function index(): Response
    {
        $games = $this->entityManager->getRepository(Game::class)->findBy([], ['id' => 'DESC']);

        return $this->render('game/index.html.twig', ['games' => $games]);
    }

    #[Route('/games/new', name: 'game_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        return $this->handleForm($request, new Game());
    }

    #[Route('/games/{id}', name: 'game_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Game $game): Response
    {
        return $this->render('game/show.html.twig', ['game' => $game]);
    }

    #[Route('/games/{id}/edit', name: 'game_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Game $game): Response
    {
        return $this->handleForm($request, $game);
    }

    #[Route('/games/{id}/cover', name: 'game_cover', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function cover(Game $game): Response
    {
        $filename = $game->getCoverFilename();
        if ($filename === null || !is_file($this->covers->path($filename))) {
            throw $this->createNotFoundException('Обложка не найдена.');
        }

        $response = $this->file($this->covers->path($filename), null, 'inline');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    #[Route('/games/{id}/delete', name: 'game_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Game $game): Response
    {
        $id = $game->getId();
        $token = $request->request->getString('_token');
        if (!$this->isCsrfTokenValid('delete_game_' . $id, $token)) {
            $this->addFlash('error', 'Не удалось подтвердить удаление. Попробуйте ещё раз.');

            return $this->redirectToRoute('game_show', ['id' => $id], Response::HTTP_SEE_OTHER);
        }

        $filename = $game->getCoverFilename();
        try {
            $this->entityManager->remove($game);
            $this->entityManager->flush();
        } catch (DatabaseException) {
            $this->addFlash('error', 'Не удалось удалить игру. Попробуйте ещё раз.');

            return $this->redirectToRoute('game_show', ['id' => $id], Response::HTTP_SEE_OTHER);
        }

        if (!$this->covers->remove($filename)) {
            $this->addFlash('error', 'Игра удалена, но файл обложки остался на диске.');
        } else {
            $this->addFlash('success', 'Игра удалена.');
        }

        return $this->redirectToRoute('game_index', [], Response::HTTP_SEE_OTHER);
    }

    private function handleForm(Request $request, Game $game): Response
    {
        $isNew = $game->getId() === null;
        $form = $this->createForm(GameType::class, $game);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $oldFilename = $game->getCoverFilename();
            $newFilename = null;
            $cover = $form->get('cover')->getData();

            try {
                if ($cover !== null) {
                    $newFilename = $this->covers->save($cover);
                    $game->setCoverFilename($newFilename);
                }

                $game->updateTimestamp();
                $this->entityManager->persist($game);
                $this->entityManager->flush();

                // Удаляем старую обложку после успешной записи в базу.
                if ($newFilename !== null && !$this->covers->remove($oldFilename)) {
                    $this->addFlash('error', 'Старую обложку не удалось удалить с диска.');
                }

                $message = $isNew ? 'Игра добавлена.' : 'Изменения сохранены.';
                $this->addFlash('success', $message);

                return $this->redirectToRoute('game_show', ['id' => $game->getId()], Response::HTTP_SEE_OTHER);
            } catch (FileException) {
                $form->get('cover')->addError(new FormError('Не удалось сохранить обложку. Попробуйте ещё раз.'));
            } catch (DatabaseException) {
                $this->covers->remove($newFilename);
                $game->setCoverFilename($oldFilename);
                $form->addError(new FormError('Не удалось сохранить игру. Попробуйте ещё раз.'));
            }
        }

        return $this->render('game/form.html.twig', [
            'form' => $form,
            'game' => $game,
            'is_new' => $isNew,
        ]);
    }
}
