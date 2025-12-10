<?php

namespace App\Form;

use App\Entity\Vehicle;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

class VehicleType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('brand', TextType::class, [
                'label' => 'Marque',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: Toyota']
            ])
            ->add('model', TextType::class, [
                'label' => 'Modèle',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: Corolla']
            ])
            ->add('year', IntegerType::class, [
                'label' => 'Année',
                'attr' => ['class' => 'form-control', 'min' => 1900, 'max' => date('Y') + 1]
            ])
            ->add('fuel', ChoiceType::class, [
                'label' => 'Carburant',
                'choices' => [
                    'Essence' => 'gasoline',
                    'Diesel' => 'diesel',
                    'Électrique' => 'electric',
                    'Hybride' => 'hybrid',
                    'GPL' => 'lpg',
                ],
                'attr' => ['class' => 'form-control']
            ])
            ->add('mileage', IntegerType::class, [
                'label' => 'Kilométrage actuel',
                'attr' => ['class' => 'form-control', 'min' => 0]
            ])
            ->add('pricePerDay', MoneyType::class, [
                'label' => 'Prix par jour (€)',
                'currency' => 'EUR',
                'attr' => ['class' => 'form-control', 'step' => 0.01]
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => ['class' => 'form-control', 'rows' => 5, 'placeholder' => 'Description du véhicule...']
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Vehicle::class,
        ]);
    }
}
