<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Client profile. The email is the login, so it is shown but not editable here.
 * Validation comes from the constraints on the User entity.
 */
class ProfileType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // empty_data '': an emptied field reaches NotBlank instead of crashing the non-nullable setter.
            ->add('firstName', null, ['empty_data' => ''])
            ->add('lastName', null, ['empty_data' => ''])
            ->add('phone', TelType::class, ['required' => false])
            ->add('driverLicenseNumber', null, ['required' => false, 'label' => 'Driver license number']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => User::class]);
    }
}
