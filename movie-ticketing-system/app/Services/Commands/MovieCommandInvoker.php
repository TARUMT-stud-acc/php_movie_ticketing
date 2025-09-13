<?php

namespace App\Services\Commands;

use Illuminate\Support\Collection;

class MovieCommandInvoker
{
    private Collection $history;
    private int $currentPosition = -1;

    public function __construct()
    {
        $this->history = collect();
    }

    public function execute(MovieCommandInterface $command): mixed
    {
        try {
            $result = $command->execute();

            // Clear any commands after current position (for redo functionality)
            $this->history = $this->history->slice(0, $this->currentPosition + 1);
            
            // Add command to history
            $this->history->push($command);
            $this->currentPosition++;

            return $result;

        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function undo(): mixed
    {
        if ($this->currentPosition >= 0) {
            $command = $this->history[$this->currentPosition];
            $result = $command->undo();
            $this->currentPosition--;
            return $result;
        }
        return false;
    }

    public function redo(): mixed
    {
        if ($this->currentPosition < $this->history->count() - 1) {
            $this->currentPosition++;
            $command = $this->history[$this->currentPosition];
            return $command->execute();
        }
        return false;
    }

    public function getHistory(): Collection
    {
        return $this->history->map(function ($command) {
            return $command->getDescription();
        });
    }

    public function canUndo(): bool
    {
        return $this->currentPosition >= 0;
    }

    public function canRedo(): bool
    {
        return $this->currentPosition < $this->history->count() - 1;
    }
}