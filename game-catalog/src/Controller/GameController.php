<?php

namespace App\Controller;

use App\Entity\Game;
use App\Form\GameType;
use App\Service\CoverStorage;
use Doctrine\DBAL\Exception as DatabaseException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class GameController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private CoverStorage $covers;

    public function __construct(EntityManagerInterface $entityManager, CoverStorage $covers)
    {
        $this->entityManager = $entityManager;
        $this->covers = $covers;
    }

    #[Route('/', name: 'game_index', methods: ['GET'])]
    public function index(): Response
    {
        $repository = $this->entityManager->getRepository(Game::class);

        // Сначала показываем игры, добавленные последними.
        $games = $repository->findBy([], ['id' => 'DESC']);

        return $this->render('game/index.html.twig', ['games' => $games]);
    }

    #[Route('/games/new', name: 'game_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $game = new Game();

        return $this->handleForm($request, $game);
    }

    #[Route('/games/{id}', name: 'game_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Game $game): Response
    {
        // Symfony находит игру по id из адреса страницы.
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
        if ($filename === null || !is_file($this->covers->getPath($filename))) {
            throw $this->createNotFoundException('Обложка не найдена.');
        }

        // inline позволяет показать обложку в браузере.
        $path = $this->covers->getPath($filename);
        $response = $this->file($path, null, 'inline');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    #[Route('/games/{id}/delete', name: 'game_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Game $game): Response
    {
        $id = $game->getId();

        // Проверяем код из скрытого поля формы удаления.
        $token = $request->request->getString('_token');
        if (!$this->isCsrfTokenValid('delete_game_' . $id, $token)) {
            $this->addFlash('error', 'Не удалось подтвердить удаление. Попробуйте ещё раз.');

            return $this->redirectToRoute('game_show', ['id' => $id], Response::HTTP_SEE_OTHER);
        }

        $filename = $game->getCoverFilename();
        try {
            $this->entityManager->remove($game);

            // flush выполняет удаление в базе.
            $this->entityManager->flush();
        } catch (DatabaseException) {
            $this->addFlash('error', 'Не удалось удалить игру. Попробуйте ещё раз.');

            return $this->redirectToRoute('game_show', ['id' => $id], Response::HTTP_SEE_OTHER);
        }

        // Удаляем файл, когда запись уже удалена.
        $coverRemoved = $this->covers->remove($filename);
        if (!$coverRemoved) {
            $this->addFlash('error', 'Игра удалена, но файл обложки остался на диске.');
        } else {
            $this->addFlash('success', 'Игра удалена.');
        }

        return $this->redirectToRoute('game_index', [], Response::HTTP_SEE_OTHER);
    }

    private function handleForm(Request $request, Game $game): Response
    {
        // Для новой и существующей игры используем одну форму.
        $isNew = $game->getId() === null;
        $form = $this->createForm(GameType::class, $game);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $saved = $this->saveGame($game, $form);

            if ($saved) {
                if ($isNew) {
                    $this->addFlash('success', 'Игра добавлена.');
                } else {
                    $this->addFlash('success', 'Изменения сохранены.');
                }

                // После сохранения открываем карточку игры.
                return $this->redirectToRoute(
                    'game_show',
                    ['id' => $game->getId()],
                    Response::HTTP_SEE_OTHER,
                );
            }
        }

        // Если форма отправлена с ошибками, показываем её снова.
        return $this->render('game/form.html.twig', [
            'form' => $form,
            'game' => $game,
            'is_new' => $isNew,
        ]);
    }

    private function saveGame(Game $game, FormInterface $form): bool
    {
        $oldFilename = $game->getCoverFilename();
        $newFilename = null;
        $coverField = $form->get('cover');
        $cover = $coverField->getData();

        // Меняем имя файла в игре только при загрузке новой обложки.
        try {
            if ($cover !== null) {
                $newFilename = $this->covers->save($cover);
                $game->setCoverFilename($newFilename);
            }
        } catch (FileException) {
            $coverField->addError(new FormError('Не удалось сохранить обложку. Попробуйте ещё раз.'));

            return false;
        }

        try {
            $game->updateTimestamp();
            $this->entityManager->persist($game);
            $this->entityManager->flush();
        } catch (DatabaseException) {
            // Если база не сохранила игру, убираем только что загруженный файл.
            $this->covers->remove($newFilename);
            $game->setCoverFilename($oldFilename);
            $form->addError(new FormError('Не удалось сохранить игру. Попробуйте ещё раз.'));

            return false;
        }

        // Старая обложка больше не нужна после успешной замены.
        if ($newFilename !== null && !$this->covers->remove($oldFilename)) {
            $this->addFlash('error', 'Старую обложку не удалось удалить с диска.');
        }

        return true;
    }
}
