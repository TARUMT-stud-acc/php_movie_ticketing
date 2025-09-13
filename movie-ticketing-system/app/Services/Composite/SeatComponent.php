<?php

namespace App\Services\Composite;

abstract class SeatComponent
{
    protected $id;
    protected $name;

    public function __construct($id, $name)
    {
        $this->id = $id;
        $this->name = $name;
    }

    abstract public function getStatus(): string;
    abstract public function setStatus(string $status): void;
    abstract public function getPrice(): float;
    abstract public function setPrice(float $price): void;
    abstract public function isAvailable(): bool;
    abstract public function isLocked(): bool;
    abstract public function isReserved(): bool;
    abstract public function isDisabled(): bool;
    abstract public function canBeSelected(): bool;
    abstract public function getSeatInfo(): array;
    abstract public function getType(): string;

    public function getId()
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    // Default implementations for composite operations
    public function add(SeatComponent $component): void
    {
        throw new \Exception("Cannot add component to a leaf seat");
    }

    public function remove(SeatComponent $component): void
    {
        throw new \Exception("Cannot remove component from a leaf seat");
    }

    public function getChild(int $index): ?SeatComponent
    {
        throw new \Exception("Cannot get child from a leaf seat");
    }

    public function getChildren(): array
    {
        return [];
    }
}