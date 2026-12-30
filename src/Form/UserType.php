<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Admin form to edit a user. There is no password field on purpose:
 * users choose their own password when they register.
 */
class UserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // empty_data '': an emptied field reaches NotBlank instead of crashing the non-nullable setter.
            ->add('firstName', null, ['empty_data' => ''])
            ->add('lastName', null, ['empty_data' => ''])
            ->add('email', EmailType::class, ['empty_data' => ''])
            ->add('phone', TelType::class, [
                'required' => false,
            ])
            ->add('driverLicenseNumber', null, [
                'label' => 'Driver license number',
                'required' => false,
            ])
            // Not mapped: the controller turns this checkbox into the ROLE_ADMIN role.
            ->add('isAdmin', CheckboxType::class, [
                'label' => 'Administrator (can access the admin area)',
                'mapped' => false,
                'required' => false,
                'data' => $options['is_admin'],
                'disabled' => $options['is_current_user'],
                'help' => $options['is_current_user'] ? 'You cannot remove your own admin role.' : null,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'is_admin' => false,
            'is_current_user' => false,
        ]);
        $resolver->setAllowedTypes('is_admin', 'bool');
        $resolver->setAllowedTypes('is_current_user', 'bool');
    }
}
