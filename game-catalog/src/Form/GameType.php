<?php

namespace App\Form;

use App\Entity\Game;
use App\Entity\Genre;
use App\Entity\Studio;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;

class GameType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Пустое название становится строкой, которую проверит Game.
        $builder->add('title', TextType::class, [
            'label' => 'Название',
            'empty_data' => '',
            'attr' => ['maxlength' => 120],
        ]);

        // Для года используем поле с целыми числами.
        $builder->add('releaseYear', IntegerType::class, [
            'label' => 'Год выпуска',
            'invalid_message' => 'Введите год целым числом.',
            'attr' => ['min' => 1950, 'max' => 2100],
        ]);

        // Варианты жанра и студии берутся из базы.
        $builder->add('genre', EntityType::class, [
            'class' => Genre::class,
            'choice_label' => 'name',
            'label' => 'Жанр',
            'placeholder' => 'Выберите жанр',
            'invalid_message' => 'Выберите жанр из списка.',
        ]);

        $builder->add('studio', EntityType::class, [
            'class' => Studio::class,
            'choice_label' => 'name',
            'label' => 'Студия',
            'placeholder' => 'Выберите студию',
            'invalid_message' => 'Выберите студию из списка.',
        ]);

        // Форма получает файл, а в базе хранится только его имя.
        $builder->add('cover', FileType::class, [
            'label' => 'Обложка',
            'help' => 'Необязательно. Формат JPEG или PNG, до 2 МБ.',
            'mapped' => false,
            'required' => false,
            'attr' => ['accept' => 'image/jpeg,image/png'],
            'constraints' => [
                new Image(
                    maxSize: '2M',
                    mimeTypes: ['image/jpeg', 'image/png'],
                    maxSizeMessage: 'Размер файла не должен превышать 2 МБ.',
                    mimeTypesMessage: 'Загрузите изображение JPEG или PNG.',
                ),
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        // Symfony записывает значения полей в объект Game.
        $resolver->setDefaults([
            'data_class' => Game::class,
            'csrf_message' => 'Форма устарела. Отправьте её ещё раз.',
        ]);
    }
}
