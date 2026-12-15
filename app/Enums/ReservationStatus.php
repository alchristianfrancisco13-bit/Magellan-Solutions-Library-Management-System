<?php

namespace App\Enums;

enum ReservationStatus: string
{
    case Waiting = 'waiting';
    case Notified = 'notified';
    case Fulfilled = 'fulfilled';
    case Cancelled = 'cancelled';
}
