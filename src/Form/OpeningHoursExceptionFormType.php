<?php

namespace App\Form;

use App\Entity\OpeningHoursException;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;

use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class OpeningHoursExceptionFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('date', DateType::class, [
                'label' => 'Date',
                'required' => true,
                'input' => 'datetime_immutable',
                'widget' => 'single_text',
            ])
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
            ])
            ->add('reason', TextareaType::class, [
                'label' => 'Motif (facultatif)',
                'required' => false,
                'attr' => [
                    'rows' => 2,
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => OpeningHoursException::class,
            'error_bubbling' => false,
        ]);
    }
}
