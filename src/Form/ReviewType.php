<?php

namespace App\Form;

use App\Entity\Review;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ReviewType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('rating', ChoiceType::class, [
                'choices' => [
                    '★★★★★ Excellent' => 5,
                    '★★★★☆ Good' => 4,
                    '★★★☆☆ Average' => 3,
                    '★★☆☆☆ Poor' => 2,
                    '★☆☆☆☆ Bad' => 1,
                ],
            ])
            // empty_data '': an empty comment reaches NotBlank instead of crashing the non-nullable setter.
            ->add('comment', TextareaType::class, ['empty_data' => '', 'attr' => ['rows' => 5]]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Review::class]);
    }
}
