<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Warranty;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\LessThanOrEqual;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Positive;

class WarrantyType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $user = $options['user'];

        $builder
            ->add('title', null, [
                'label' => 'Titre de la garantie',
                'attr' => [
                    'placeholder' => 'Ex. : Garantie téléviseur 2 ans',
                    'class' => 'form-control',
                ],
                'label_attr' => ['class' => 'form-label fw-semibold'],
                'help' => 'Donnez un nom facilement reconnaissable.',
                'constraints' => [
                    new NotBlank(['message' => 'Veuillez entrer un titre.']),
                ],
            ])
            ->add('category', EntityType::class, [
                'label' => 'Catégorie',
                'class' => Category::class,
                'choice_label' => 'name',
                'placeholder' => 'Pas de catégorie',
                'required' => false,
                'query_builder' => function (EntityRepository $er) use ($user) {
                    return $er->createQueryBuilder('c')
                        ->where('c.user = :user')
                        ->setParameter('user', $user);
                },
                'attr' => ['class' => 'form-select'],
                'label_attr' => ['class' => 'form-label fw-semibold'],
            ])
            ->add('startDate', DateType::class, [
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'label' => 'Date de début',
                'attr' => ['class' => 'form-control'],
                'label_attr' => ['class' => 'form-label fw-semibold'],
                'help' => 'La date à partir de laquelle la garantie commence.',
                'constraints' => [
                    new NotBlank(['message' => 'Veuillez entrer une date de début.']),
                    new LessThanOrEqual([
                        'value' => 'today',
                        'message' => 'La date de début ne peut pas être dans le futur.',
                    ]),
                ],
            ])
            ->add('duration', IntegerType::class, [
                'label' => 'Durée',
                'attr' => ['placeholder' => 'Ex. : 12', 'class' => 'form-control'],
                'label_attr' => ['class' => 'form-label fw-semibold'],
                'help' => 'Nombre de mois ou d’années selon l’unité choisie.',
                'constraints' => [
                    new NotBlank(['message' => 'Veuillez entrer une durée.']),
                    new Positive(['message' => 'La durée doit être un nombre positif.']),
                ],
            ])
            ->add('durationUnit', ChoiceType::class, [
                'label' => 'Unité',
                'choices' => [
                    'Mois' => 'M',
                    'Années' => 'Y',
                ],
                'attr' => [
                    'class' => 'd-flex gap-3'
                ],
                'expanded' => true,
                'multiple' => false,
                'label_attr' => ['class' => 'form-label fw-semibold me-3'],
                'constraints' => [
                    new NotBlank(['message' => 'Veuillez sélectionner une unité.']),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Warranty::class,
            'user' => false,
        ]);
    }
}
