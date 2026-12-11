<?php

namespace App\Form;

use App\Entity\OpeningHours;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class OpeningHoursFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('isOpen', CheckboxType::class, [
                'label' => 'Ouvert',
                'required' => false,
            ])
            ->add('morningStart', TimeType::class, [
                'label' => 'Ouverture matin',
                'input' => 'datetime',
                'widget' => 'single_text',
                'required' => false
            ])
            ->add('morningEnd', TimeType::class, [
                'label' => 'Fermeture matin',
                'input' => 'datetime',
                'widget' => 'single_text',
                'required' => false
            ])
            ->add('eveningStart', TimeType::class, [
                'label' => 'Ouverture soir',
                'input' => 'datetime',
                'widget' => 'single_text',
                'required' => false
            ])
            ->add('eveningEnd', TimeType::class, [
                'label' => 'Fermeture soir',
                'input' => 'datetime',
                'widget' => 'single_text',
                'required' => false
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => OpeningHours::class,
            'error_bubbling' => false,
        ]);
    }
}