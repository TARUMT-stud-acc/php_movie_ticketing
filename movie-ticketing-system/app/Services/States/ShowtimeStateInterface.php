<?php

namespace App\Services\States;

use App\Models\Showtime;

interface ShowtimeStateInterface
{
    public function getStatus(): string;
    public function canModify(): bool;
    public function canCancel(): bool;
    public function getDisplayColor(): string;
    public function getNextState(Showtime $showtime): ?ShowtimeStateInterface;
    public function handleStateChange(Showtime $showtime): void;
}