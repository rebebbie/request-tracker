<?php

namespace App\Enums;

enum RequestState: int
{
    case New = 1;
    case InProgress = 2;
    case OnHold = 3;
    case Resolved = 4;
    case Closed = 5;

    /**
     * states have specific lifecycle flow permissions
     * that this function validates. 'Closed' is final.
     */
    public function canChangeTo(self $newState): bool
    {
        if ($this === $newState) {
            return false;
        }

        return $this !== self::Closed;
    }
}
