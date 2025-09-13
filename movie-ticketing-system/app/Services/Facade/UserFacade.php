<?php

namespace App\Services\Facade;

use App\Services\Auth\LoginService;
use App\Services\Auth\RegisterService;
use App\Services\Profile\ProfileService;
use App\Services\Booking\BookingHistoryService;

class UserFacade
{
    private $loginService;
    private $registerService;
    private $profileService;
    private $bookingHistoryService;

    public function __construct(
        LoginService $loginService,
        RegisterService $registerService,
        ProfileService $profileService,
        BookingHistoryService $bookingHistoryService
    ) {
        $this->loginService = $loginService;
        $this->registerService = $registerService;
        $this->profileService = $profileService;
        $this->bookingHistoryService = $bookingHistoryService;
    }

    // Authentication operations
    public function login(array $credentials)
    {
        return $this->loginService->login($credentials);
    }

    public function register(array $userData)
    {
        return $this->registerService->register($userData);
    }

    public function logout()
    {
        return $this->loginService->logout();
    }

    // Profile operations
    public function getProfile($userId)
    {
        return $this->profileService->getProfile($userId);
    }

    public function updateProfile($userId, array $data)
    {
        return $this->profileService->updateProfile($userId, $data);
    }

    public function deleteAccount($userId)
    {
        return $this->profileService->deleteAccount($userId);
    }

    // Booking operations
    public function getBookingHistory($userId, array $filters = [])
    {
        return $this->bookingHistoryService->getBookingHistory($userId, $filters);
    }

    public function getBookingDetails($userId, $bookingId)
    {
        return $this->bookingHistoryService->getBookingDetails($userId, $bookingId);
    }
}