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
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\LessThanOrEqual;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Positive;
use Symfony\Component\Form\FormEvents;

class WarrantyType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $user = $options['user'];

        $builder
            ->add('title', null, [
                'label' => 'Titre de la garantie',
                'attr' => ['placeholder' => 'Entrez un titre'],
                'constraints' => [
                    new NotBlank([
                        'message' => 'Veuillez entrer un titre.',
                    ]),
                ],
            ])
            // Écouteur d'événement pour modifier dynamiquement les choix de catégorie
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
            ])
            ->add('startDate', DateType::class, [
                'widget' => 'single_text', // Utilisation d'un champ de type date
                'input' => 'datetime_immutable', // Stockage de la date dans un objet DateTimeImmutable
                'label' => 'Date de début de la garantie',
                'constraints' => [
                    new NotBlank([
                        'message' => 'Veuillez entrer une date de début.',
                    ]),
                    new LessThanOrEqual([
                        'value' => 'today',
                        'message' => 'La date de début ne peut pas être dans le futur.',
                    ]),
                ],
            ])
            ->add('duration', IntegerType::class, [
                'label' => 'Durée de la garantie',
                'attr' => ['placeholder' => 'Entrez la durée (par exemple, 12 pour 1 an)'],
                'constraints' => [
                    new NotBlank([
                        'message' => 'Veuillez entrer une durée.',
                    ]),
                    new Positive([
                        'message' => 'La durée doit être un nombre positif.',
                    ]),
                ],
            ])
            ->add('durationUnit', ChoiceType::class, [
                'label' => 'Unité de durée',
                'choices' => [
                    'Mois' => 'M',
                    'Années' => 'Y',
                ],
                'expanded' => true, // Pour afficher sous forme de boutons radio
                'multiple' => false, // L'utilisateur peut choisir une seule option
                'constraints' => [
                    new NotBlank([
                        'message' => 'Veuillez sélectionner une unité.',
                    ]),
                ],
            ])
            ->add('save', SubmitType::class, [
                'label' => 'Créer la garantie',
                'attr' => ['class' => 'btn btn-primary'],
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
