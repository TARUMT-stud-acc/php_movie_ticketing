<?php

// app/Services/Commands/MovieCommandInterface.php
namespace App\Services\Commands;

interface MovieCommandInterface
{
    public function execute(): mixed;
    public function undo(): mixed;
    public function getDescription(): string;
}