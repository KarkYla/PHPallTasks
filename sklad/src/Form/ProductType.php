<?php

namespace App\Form;

use App\Entity\Product;
use App\Entity\Warehouse;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('name', TextType::class, [
            'label' => 'Название',
            'empty_data' => '',
            'attr' => ['maxlength' => 120],
        ]);

        $builder->add('description', TextareaType::class, [
            'label' => 'Описание',
            'empty_data' => '',
            'attr' => ['maxlength' => 1000, 'rows' => 4],
        ]);

        // inputmode открывает клавиатуру для десятичных чисел на телефоне.
        $builder->add('price', TextType::class, [
            'label' => 'Цена, ₽',
            'empty_data' => '',
            'attr' => ['inputmode' => 'decimal'],
        ]);

        $builder->add('weight', TextType::class, [
            'label' => 'Вес, кг',
            'empty_data' => '',
            'attr' => ['inputmode' => 'decimal'],
        ]);

        // Symfony берёт варианты склада из таблицы warehouse.
        $builder->add('warehouse', EntityType::class, [
            'class' => Warehouse::class,
            'choice_label' => 'name',
            'label' => 'Склад',
            'placeholder' => 'Выберите склад',
            'invalid_message' => 'Выберите склад из списка.',
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        // Значения формы записываются в объект товара.
        $resolver->setDefaults([
            'data_class' => Product::class,
            'csrf_message' => 'Форма устарела. Отправьте её ещё раз.',
        ]);
    }
}
