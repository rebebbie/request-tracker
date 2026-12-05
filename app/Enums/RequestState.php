<?php

namespace App\Enums;

enum RequestState: int
{
    case New = 1;
    case InProgress = 2;
    case OnHold = 3;
    case Resolved = 4;
    case Closed = 5;


    public static function agentTransitions(): array
    {
        return [
            self::New->value => [
                self::InProgress,
            ],
            self::InProgress->value => [
                self::OnHold,
                self::Resolved,
            ],
            self::OnHold->value => [
                self::InProgress,
            ],
            self::Resolved->value => [
                self::Closed,
            ],
        ];
    }

    public static function requesterTransitions(): array
    {
        return [
            self::Resolved->value => [
                self::Closed,
                self::InProgress,
            ],
        ];
    }
    
    /**
     * Validates state lifecycle permissions.
     * 'Closed' is final.
     */
    public function agentCanChangeTo(self $newState): bool
    {
        return in_array($newState, self::agentTransitions()[$this->value] ?? []);
    }

    // note: does not cover ownership (handled by RequestWorkflow) 
    public function requesterCanChangeTo(self $newState): bool
    {
        return in_array($newState, self::requesterTransitions()[$this->value] ?? []);
    }

}
