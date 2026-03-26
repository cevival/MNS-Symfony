<?php

namespace App\Form;

use App\Entity\Candidature;
use App\Entity\Offer;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class CandidatureType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('message', TextareaType::class, [
                'label' => 'Message de candidature',
                'attr'  => ['rows' => 6],
            ])
            ->add('fichierJoint', FileType::class, [
                'label'       => 'Fichier joint (CV, lettre de motivation…)',
                'mapped'      => false,
                'required'    => false,
                'attr'        => ['accept' => '.pdf,.doc,.docx'],
                'help'        => 'Formats acceptés : PDF, DOC, DOCX — max 5 Mo',
                'constraints' => [
                    new File(
                        maxSize: '5M',
                        mimeTypes: [
                            'application/pdf',
                            'application/msword',
                            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        ],
                        mimeTypesMessage: 'Veuillez envoyer un fichier PDF ou Word (.pdf, .doc, .docx)',
                    ),
                ],
            ])
            ->add('offer', EntityType::class, [
                'class'        => Offer::class,
                'choice_label' => 'title',
                'label'        => 'Offre concernée',
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Envoyer la candidature',
                'attr'  => ['class' => 'btn btn-primary'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Candidature::class,
        ]);
    }
}
