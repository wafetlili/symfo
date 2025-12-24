<?php

namespace App\Form;

use App\Entity\Profile;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Range;

class ProfileFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'Nom *',
                'required' => true,
                'constraints' => [
                    new NotBlank([
                        'message' => 'Le nom est obligatoire'
                    ]),
                    new Length([
                        'min' => 2,
                        'max' => 50,
                        'minMessage' => 'Le nom doit contenir au moins {{ limit }} caractères',
                        'maxMessage' => 'Le nom ne peut pas dépasser {{ limit }} caractères'
                    ])
                ],
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Votre nom',
                    'minlength' => 2,
                    'maxlength' => 50
                ]
            ])
            ->add('prenom', TextType::class, [
                'label' => 'Prénom *',
                'required' => true,
                'constraints' => [
                    new NotBlank([
                        'message' => 'Le prénom est obligatoire'
                    ]),
                    new Length([
                        'min' => 2,
                        'max' => 50,
                        'minMessage' => 'Le prénom doit contenir au moins {{ limit }} caractères',
                        'maxMessage' => 'Le prénom ne peut pas dépasser {{ limit }} caractères'
                    ])
                ],
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Votre prénom',
                    'minlength' => 2,
                    'maxlength' => 50
                ]
            ])
            ->add('age', IntegerType::class, [
                'label' => 'Âge',
                'required' => false,
                'constraints' => [
                    new Range([
                        'min' => 1,
                        'max' => 120,
                        'notInRangeMessage' => 'L\'âge doit être compris entre {{ min }} et {{ max }} ans'
                    ])
                ],
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Votre âge',
                    'min' => 1,
                    'max' => 120
                ]
            ])
            ->add('nationalite', ChoiceType::class, [
                'label' => 'Nationalité *',
                'required' => true,
                'choices' => $this->getCountries(),
                'constraints' => [
                    new NotBlank([
                        'message' => 'La nationalité est obligatoire'
                    ])
                ],
                'attr' => [
                    'class' => 'form-control select-country',
                    'data-toggle' => 'select2'
                ],
                'placeholder' => 'Choisissez votre nationalité'
            ])
            ->add('telephone', TelType::class, [
                'label' => 'Numéro de téléphone *',
                'required' => true,
                'constraints' => [
                    new NotBlank([
                        'message' => 'Le numéro de téléphone est obligatoire'
                    ]),
                    new Length([
                        'min' => 8,
                        'max' => 20,
                        'minMessage' => 'Le numéro de téléphone doit contenir au moins {{ limit }} caractères',
                        'maxMessage' => 'Le numéro de téléphone ne peut pas dépasser {{ limit }} caractères'
                    ])
                ],
                'attr' => [
                    'class' => 'form-control phone-input',
                    'placeholder' => 'Votre numéro de téléphone',
                    'pattern' => '[0-9+\-\s()]+',
                    'minlength' => 8,
                    'maxlength' => 20
                ]
            ])
            ->add('adresse', TextType::class, [
                'label' => 'Adresse complète',
                'required' => false,
                'constraints' => [
                    new Length([
                        'max' => 255,
                        'maxMessage' => 'L\'adresse ne peut pas dépasser {{ limit }} caractères'
                    ])
                ],
                'attr' => [
                    'class' => 'form-control address-input',
                    'placeholder' => 'Ville, région, adresse...',
                    'maxlength' => 255
                ]
            ])
            ->add('email', EmailType::class, [
                'label' => 'Adresse email *',
                'required' => true,
                'constraints' => [
                    new NotBlank([
                        'message' => 'L\'email est obligatoire'
                    ]),
                    new Email([
                        'message' => 'Veuillez entrer une adresse email valide'
                    ]),
                    new Length([
                        'max' => 180,
                        'maxMessage' => 'L\'email ne peut pas dépasser {{ limit }} caractères'
                    ])
                ],
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'votre@email.com',
                    'maxlength' => 180
                ]
            ])
            ->add('langueMaternelle', ChoiceType::class, [
                'label' => 'Langue maternelle *',
                'required' => true,
                'choices' => $this->getLanguages(),
                'constraints' => [
                    new NotBlank([
                        'message' => 'La langue maternelle est obligatoire'
                    ])
                ],
                'attr' => [
                    'class' => 'form-control'
                ],
                'placeholder' => 'Choisissez votre langue maternelle'
            ])
            ->add('bio', TextareaType::class, [
                'label' => 'Biographie',
                'required' => false,
                'constraints' => [
                    new Length([
                        'max' => 1000,
                        'maxMessage' => 'La biographie ne peut pas dépasser {{ limit }} caractères'
                    ])
                ],
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Parlez-nous un peu de vous, vos centres d\'intérêt, vos objectifs linguistiques...',
                    'rows' => 4,
                    'maxlength' => 1000
                ]
            ])

            // ==========================================================
            // AJOUT DES CHAMPS POUR LES STATISTIQUES
            // ==========================================================
            ->add('languesAApprendre', TextType::class, [
                'label' => 'Langues que vous souhaitez apprendre (séparées par une virgule)',
                'required' => false,
                'help' => 'Ex: Anglais, Espagnol, Chinois. Ceci est utilisé pour les statistiques.',
                'constraints' => [
                    new Length([
                        'max' => 255,
                        'maxMessage' => 'Cette liste ne peut pas dépasser {{ limit }} caractères'
                    ])
                ],
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Anglais, Espagnol, ...',
                    'maxlength' => 255
                ]
            ])
            ->add('niveauLangues', ChoiceType::class, [
                'label' => 'Votre niveau actuel ou souhaité',
                // On garde required=false car ce sont des données de statistiques facultatives, mais on encourage le choix
                'required' => false,
                'choices' => [
                    'Débutant (A1/A2)' => 'Débutant',
                    'Intermédiaire (B1/B2)' => 'Intermédiaire',
                    'Avancé (C1/C2)' => 'Avancé',
                ],
                'placeholder' => 'Choisir un niveau pour les statistiques',
                'attr' => [
                    'class' => 'form-control'
                ]
            ])
            // ==========================================================

            ->add('photoFile', FileType::class, [
                'label' => 'Photo de profil',
                'required' => false,
                'mapped' => true,
                'constraints' => [
                    new File([
                        'maxSize' => '5M',
                        'maxSizeMessage' => 'Le fichier est trop volumineux ({{ size }} {{ suffix }}). La taille maximale autorisée est {{ limit }} {{ suffix }}.',
                        'mimeTypes' => [
                            'image/jpeg',
                            'image/png',
                            'image/gif',
                            'image/webp',
                            'image/bmp',
                        ],
                        'mimeTypesMessage' => 'Veuillez uploader une image valide (JPEG, PNG, GIF, WebP, BMP)',
                    ])
                ],
                'attr' => [
                    'class' => 'form-control',
                    'accept' => 'image/jpeg,image/png,image/gif,image/webp,image/bmp'
                ],
                'help' => 'Formats acceptés: JPG, PNG, GIF, WebP, BMP (max 5MB)'
            ]);
    }

    private function getCountries(): array
    {
        return [
            'Europe' => [
                'France' => 'France',
                'Allemagne' => 'Allemagne',
                'Belgique' => 'Belgique',
                'Suisse' => 'Suisse',
                'Espagne' => 'Espagne',
                'Italie' => 'Italie',
                'Portugal' => 'Portugal',
                'Royaume-Uni' => 'Royaume-Uni',
                'Pays-Bas' => 'Pays-Bas',
                'Suède' => 'Suède',
                'Norvège' => 'Norvège',
                'Danemark' => 'Danemark',
                'Finlande' => 'Finlande',
                'Pologne' => 'Pologne',
                'Grèce' => 'Grèce',
                'Autriche' => 'Autriche',
                'Irlande' => 'Irlande',
            ],
            'Afrique' => [
                'Tunisie' => 'Tunisie',
                'Algérie' => 'Algérie',
                'Maroc' => 'Maroc',
                'Égypte' => 'Égypte',
                'Sénégal' => 'Sénégal',
                'Côte d\'Ivoire' => 'Côte d\'Ivoire',
                'Cameroun' => 'Cameroun',
                'Nigéria' => 'Nigéria',
                'Afrique du Sud' => 'Afrique du Sud',
                'Mali' => 'Mali',
            ],
            'Amérique' => [
                'Canada' => 'Canada',
                'États-Unis' => 'États-Unis',
                'Brésil' => 'Brésil',
                'Mexique' => 'Mexique',
                'Argentine' => 'Argentine',
                'Chili' => 'Chili',
            ],
            'Asie' => [
                'Chine' => 'Chine',
                'Japon' => 'Japon',
                'Corée du Sud' => 'Corée du Sud',
                'Inde' => 'Inde',
                'Turquie' => 'Turquie',
                'Arabie Saoudite' => 'Arabie Saoudite',
                'Émirats Arabes Unis' => 'Émirats Arabes Unis',
                'Qatar' => 'Qatar',
            ],
            'Océanie' => [
                'Australie' => 'Australie',
                'Nouvelle-Zélande' => 'Nouvelle-Zélande',
            ]
        ];
    }

    private function getLanguages(): array
    {
        return [
            'Langues européennes' => [
                'Français' => 'Français',
                'Anglais' => 'Anglais',
                'Allemand' => 'Allemand',
                'Espagnol' => 'Espagnol',
                'Italien' => 'Italien',
                'Portugais' => 'Portugais',
                'Néerlandais' => 'Néerlandais',
                'Russe' => 'Russe',
                'Polonais' => 'Polonais',
                'Grec' => 'Grec',
                'Suédois' => 'Suédois',
                'Norvégien' => 'Norvégien',
                'Danois' => 'Danois',
                'Finnois' => 'Finnois',
            ],
            'Langues asiatiques' => [
                'Arabe' => 'Arabe',
                'Chinois (Mandarin)' => 'Chinois (Mandarin)',
                'Japonais' => 'Japonais',
                'Coréen' => 'Coréen',
                'Hindi' => 'Hindi',
                'Turc' => 'Turc',
                'Persan' => 'Persan',
                'Ourdou' => 'Ourdou',
            ],
            'Langues africaines' => [
                'Swahili' => 'Swahili',
                'Hausa' => 'Hausa',
                'Amharique' => 'Amharique',
                'Yoruba' => 'Yoruba',
                'Zoulou' => 'Zoulou',
            ],
            'Autres langues' => [
                'Autre' => 'Autre'
            ]
        ];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Profile::class,
            'attr' => [
                'class' => 'profile-form',
                'id' => 'profileForm',
                'novalidate' => 'novalidate'
            ]
        ]);
    }
}