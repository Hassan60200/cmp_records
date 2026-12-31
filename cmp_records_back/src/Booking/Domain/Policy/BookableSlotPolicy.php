<?php

namespace App\Booking\Domain\Policy;

use App\Booking\Domain\Entity\StudioClosure;
use App\Booking\Domain\Exception\SlotNotBookableException;
use App\Booking\Domain\ValueObject\StudioWallClock;
use App\Booking\Domain\ValueObject\TimeOfDay;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Booking\Domain\ValueObject\WeeklyOpeningHours;

/**
 * Un créneau est réservable si, dans cet ordre :
 *  1. son début et sa fin tombent sur la grille de 30 min (xx:00 ou xx:30, secondes à zéro) ;
 *  2. il se termine le jour où il commence, au plus tard à minuit (fin à 00:00 le lendemain acceptée,
 *     si le studio ferme à 24:00 ce jour-là) : une séance ne passe jamais minuit ;
 *  3. le studio est ouvert ce jour-là ;
 *  4. il tient entièrement dans les horaires : début ≥ ouverture et fin ≤ fermeture ;
 *  5. il ne chevauche aucune fermeture exceptionnelle (fin exclue : une fermeture qui finit à 14:00
 *     n'empêche pas une séance qui commence à 14:00, et inversement).
 *
 * Toutes les heures sont des heures murales du studio (Europe/Paris), voir StudioWallClock.
 * Saisie par le studio avec dérogation ($overrideOpeningHours, POST /admin/bookings avec override=true) : seuls les
 * points 3 et 4 (semaine type : jour fermé et horaires du jour) sont levés. La grille, l'interdiction de passer minuit
 * et les fermetures exceptionnelles (décision explicite du studio : congés, maintenance… à supprimer d'abord si besoin)
 * restent appliquées, comme le chevauchement avec les autres réservations.
 *
 * Le chevauchement avec les autres réservations n'est pas du ressort de cette politique (contrôlé sous verrou
 * par CreateBookingHandler).
 */
final class BookableSlotPolicy
{
    public const GRID_MINUTES = 30;

    /**
     * @param iterable<StudioClosure> $closures            fermetures susceptibles de chevaucher le créneau
     * @param bool                    $overrideOpeningHours dérogation du studio : jour fermé et horaires du jour ignorés
     *
     * @throws SlotNotBookableException si le créneau n'est pas réservable
     */
    public function assertBookable(TimeSlot $slot, WeeklyOpeningHours $openingHours, iterable $closures, bool $overrideOpeningHours = false): void
    {
        $start = StudioWallClock::normalize($slot->getStartAt());
        $end = StudioWallClock::normalize($slot->getEndAt());

        if (!self::isOnGrid($start) || !self::isOnGrid($end)) {
            throw SlotNotBookableException::offGrid(self::GRID_MINUTES);
        }

        $startTime = TimeOfDay::ofDateTime($start);
        $endTime = self::endTimeOnStartDay($start, $end);

        if (!$overrideOpeningHours) {
            $day = $openingHours->forDate($start);
            if (!$day->isOpen()) {
                throw SlotNotBookableException::dayClosed($day);
            }
            if (!$day->covers($startTime, $endTime)) {
                throw SlotNotBookableException::outsideOpeningHours($day);
            }
        }

        foreach ($closures as $closure) {
            if ($closure->overlaps($start, $end)) {
                throw SlotNotBookableException::duringClosure($closure);
            }
        }
    }

    private static function isOnGrid(\DateTimeImmutable $dateTime): bool
    {
        return '00' === $dateTime->format('s') && TimeOfDay::ofDateTime($dateTime)->isOnGrid(self::GRID_MINUTES);
    }

    /**
     * Heure de fin rapportée au jour de début : 24:00 si la séance finit à minuit pile.
     */
    private static function endTimeOnStartDay(\DateTimeImmutable $start, \DateTimeImmutable $end): TimeOfDay
    {
        if ($end->format('Y-m-d') === $start->format('Y-m-d')) {
            return TimeOfDay::ofDateTime($end);
        }
        if ($end == $start->setTime(0, 0)->modify('+1 day')) {
            return TimeOfDay::endOfDay();
        }

        throw SlotNotBookableException::crossesMidnight();
    }
}
