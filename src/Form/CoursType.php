<?php
// src/Form/CoursType.php

namespace App\Form;

use App\Entity\Cours;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Validator\Constraints\File;

class CoursType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nomMatiere', TextType::class, [
                'label' => 'Nom de la matière',
                'attr' => [
                    'placeholder' => 'Ex: Anglais, Français, Espagnol...',
                    'class' => 'form-control'
                ]
            ])
            ->add('nomRessource', TextType::class, [
                'label' => 'Nom de la ressource',
                'attr' => [
                    'placeholder' => 'Ex: Cours complet débutant, Grammaire avancée...',
                    'class' => 'form-control'
                ]
            ])
            ->add('niveau', ChoiceType::class, [
                'label' => 'Niveau',
                'choices' => [
                    'Débutant' => 'débutant',
                    'Intermédiaire' => 'intermédiaire',
                    'Avancé' => 'avancé',
                ],
                'attr' => [
                    'class' => 'form-select'
                ]
            ])
            ->add('pdfFile', FileType::class, [
                'label' => 'Fichier PDF du cours',
                'required' => false,
                'mapped' => false,
                'constraints' => [
                    new File([
                        'maxSize' => '10M',
                        'mimeTypes' => [
                            'application/pdf',
                        ],
                        'mimeTypesMessage' => 'Veuillez uploader un fichier PDF valide',
                    ])
                ],
                'attr' => [
                    'class' => 'form-control',
                    'accept' => '.pdf'
                ]
            ])
            ->add('quiz', UrlType::class, [
                'label' => 'Lien vers le quiz (optionnel)',
                'required' => false,
                'attr' => [
                    'placeholder' => 'https://...',
                    'class' => 'form-control'
                ]
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Cours::class,
        ]);
    }
}