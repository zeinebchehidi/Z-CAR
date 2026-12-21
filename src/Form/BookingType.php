<?php

namespace App\Form;

use App\Entity\Reservation;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Only the dates come from the client. The date rules are the constraints on Reservation;
 * the price is computed on the server (PriceCalculator), never taken from the form.
 */
class BookingType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('startDate', DateType::class, [
                'label' => 'Pickup date',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            ->add('endDate', DateType::class, [
                'label' => 'Return date',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            // Two buttons: step 1 shows the price, step 2 saves the reservation.
            ->add('check', SubmitType::class, ['label' => 'Check price'])
            ->add('confirm', SubmitType::class, ['label' => 'Confirm booking'])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Reservation::class,
        ]);
    }
}
