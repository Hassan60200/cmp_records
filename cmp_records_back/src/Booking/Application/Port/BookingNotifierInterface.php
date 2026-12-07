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

    /**
     * Confirme au client l'annulation qu'il a lui-même demandée.
     * Un échec d'envoi ne doit pas faire échouer l'annulation.
     */
    public function bookingCancellationConfirmed(Booking $booking): void;

    /**
     * Confirme au client l'annulation d'une séance à venir, conséquence de la suppression de son compte.
     * Appelée avant l'effacement de l'adresse. Un échec d'envoi ne doit pas faire échouer la suppression.
     */
    public function bookingCancelledAfterAccountDeletion(Booking $booking): void;

    /**
     * Rappelle au client sa séance du lendemain.
     * Contrairement aux méthodes ci-dessus, un échec d'envoi est remonté (exception) : l'appelant
     * ne marque alors pas le rappel comme envoyé, pour le retenter au passage suivant.
     *
     * @throws \Throwable si l'e-mail n'a pas pu être envoyé (client introuvable, erreur de transport…)
     */
    public function bookingReminder(Booking $booking): void;
}
