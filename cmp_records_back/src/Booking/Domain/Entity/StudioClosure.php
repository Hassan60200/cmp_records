<?php

namespace App\Booking\Domain\Entity;

use App\Booking\Domain\Enum\ClosureReason;
use App\Booking\Domain\Exception\InvalidStudioClosureException;
use App\Booking\Domain\ValueObject\StudioWallClock;
use Symfony\Component\Uid\Uuid;

/**
 * Fermeture exceptionnelle du studio sur une période [startAt, endAt[ (heures murales du studio).
 *
 * - Période horaire : début et fin libres (fin après début).
 * - Journée(s) entière(s) : du premier jour 00:00 au lendemain du dernier jour 00:00 (dernier jour inclus).
 *
 * Fin exclue : une fermeture qui se termine à 14:00 laisse réserver une séance qui commence à 14:00.
 * Créer une fermeture n'annule aucune réservation (l'admin les annule lui-même s'il le souhaite).
 *
 * Pas "final" : proxies Doctrine (PHP < 8.4).
 */
class StudioClosure
{
    public const COMMENT_MAX_LENGTH = 255;

    private function __construct(
        private readonly Uuid $id,
        private readonly \DateTimeImmutable $startAt,
        private readonly \DateTimeImmutable $endAt,
        private readonly bool $allDay,
        private readonly ClosureReason $reason,
        private readonly ?string $comment,
        private readonly \DateTimeImmutable $createdAt,
    ) {}

    /**
     * Fermeture sur une période horaire.
     *
     * @throws InvalidStudioClosureException si la fin n'est pas après le début ou si la période est déjà passée
     */
    public static function forPeriod(
        \DateTimeImmutable $startAt,
        \DateTimeImmutable $endAt,
        ClosureReason $reason,
        ?string $comment,
        \DateTimeImmutable $now,
    ): self {
        $start = StudioWallClock::normalize($startAt);
        $end = StudioWallClock::normalize($endAt);
        if ($end <= $start) {
            throw new InvalidStudioClosureException('La fin de la fermeture doit être après son début.');
        }

        return self::build($start, $end, false, $reason, $comment, $now);
    }

    /**
     * Fermeture sur des journées entières, du premier au dernier jour inclus (heures des dates ignorées).
     *
     * @throws InvalidStudioClosureException si le dernier jour précède le premier ou si la période est déjà passée
     */
    public static function forFullDays(
        \DateTimeImmutable $firstDay,
        \DateTimeImmutable $lastDay,
        ClosureReason $reason,
        ?string $comment,
        \DateTimeImmutable $now,
    ): self {
        $start = StudioWallClock::normalize($firstDay)->setTime(0, 0);
        $last = StudioWallClock::normalize($lastDay)->setTime(0, 0);
        if ($last < $start) {
            throw new InvalidStudioClosureException('Le dernier jour de la fermeture ne peut pas précéder le premier.');
        }

        return self::build($start, $last->modify('+1 day'), true, $reason, $comment, $now);
    }

    /**
     * Chevauchement avec [start, end[ : this.start < end ET start < this.end (des périodes bout à bout ne se
     * chevauchent pas). Comparaison sur les heures murales.
     */
    public function overlaps(\DateTimeImmutable $start, \DateTimeImmutable $end): bool
    {
        return StudioWallClock::normalize($this->startAt) < StudioWallClock::normalize($end)
            && StudioWallClock::normalize($start) < StudioWallClock::normalize($this->endAt);
    }

    public function getId(): Uuid { return $this->id; }
    public function getStartAt(): \DateTimeImmutable { return $this->startAt; }
    public function getEndAt(): \DateTimeImmutable { return $this->endAt; }
    public function isAllDay(): bool { return $this->allDay; }
    public function getReason(): ClosureReason { return $this->reason; }
    public function getComment(): ?string { return $this->comment; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    private static function build(
        \DateTimeImmutable $start,
        \DateTimeImmutable $end,
        bool $allDay,
        ClosureReason $reason,
        ?string $comment,
        \DateTimeImmutable $now,
    ): self {
        if ($end <= StudioWallClock::normalize($now)) {
            throw new InvalidStudioClosureException('Cette fermeture est entièrement dans le passé.');
        }

        $comment = null === $comment ? null : trim($comment);
        if ('' === $comment) {
            $comment = null;
        }
        if (null !== $comment && mb_strlen($comment) > self::COMMENT_MAX_LENGTH) {
            throw new InvalidStudioClosureException(sprintf('Le commentaire ne peut pas dépasser %d caractères.', self::COMMENT_MAX_LENGTH));
        }

        return new self(Uuid::v4(), $start, $end, $allDay, $reason, $comment, $now);
    }
}
