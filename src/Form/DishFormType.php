<?php

namespace App\Form;

use App\Entity\Dish;
use App\Entity\Allergen;

use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\FileType;

use Symfony\Component\Validator\Constraints as Assert;

class DishFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Nom du plat',
                'attr' => ['maxlength' => 100]
            ])

            ->add('photo', FileType::class, [
                'label' => 'Modifier la photo (optionnel)',
                'mapped' => false,
                'required' => false,
                'help' => 'Formats acceptés : JPEG, PNG et WEBP',
                'constraints' => [
                    new Assert\Image(
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        mimeTypesMessage: 'Veuillez sélectionner une image au format JPEG, PNG ou WEBP'
                    )
                ],
                'attr' => ['class' => 'dish-photo-input']
            ])
            
            ->add('allergens', EntityType::class, [
                'class' => Allergen::class,
                'choice_label' => 'name',
                'label' => 'Allergènes',
                'multiple' => true,
                'expanded' => true,
                'required' => false
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Dish::class
        ]);
    }
}
