<?php

// app/Services/Composite/CinemaComponentInterface.php
namespace App\Services\Composite;

interface CinemaComponentInterface
{
    public function getName(): string;
    public function getInfo(): array;
    public function getCapacity(): int;
    public function isAvailable(): bool;
    public function getStatus(): string;
    public function add(CinemaComponentInterface $component): void;
    public function remove(CinemaComponentInterface $component): void;
    public function getChildren(): array;
}