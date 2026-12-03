<?php

namespace App\Booking\Application\Port;

use App\Booking\Domain\Entity\Booking;

interface BookingNotifierInterface
{
    /**
     * Prévient le client que sa réservation est enregistrée.
     * Un échec d'envoi ne doit pas faire échouer la réservation.
     */
    public function bookingConfirmed(Booking $booking): void;

    /**
     * Prévient le client que sa réservation a été annulée par le studio.
     * Un échec d'envoi ne doit pas faire échouer l'annulation.
     */
    public function bookingCancelled(Booking $booking): void;
}
