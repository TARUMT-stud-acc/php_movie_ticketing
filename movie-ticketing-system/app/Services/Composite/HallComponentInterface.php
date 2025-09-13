<?php

namespace App\Services\Composite;

interface HallComponentInterface
{
    public function getName(): string;
    public function getInfo(): array;
    public function getStatus(string $date): string;
    public function isAvailable(string $date): bool;
    public function getShowtimes(string $date): array;
    public function updateStatus(string $status): void;
    public function canChangeStatus(string $date, string $newStatus): bool;
}