<?php

namespace App\Facades;

use App\Services\Auth\LoginService;
use App\Services\Auth\RegisterService;

/**
 * AuthFacade - Simple interface for authentication operations
 * This facade provides easy access to login and register functions
 */
class AuthFacade
{
    private $loginService;
    private $registerService;

    public function __construct()
    {
        // Create service instances when facade is created
        $this->loginService = new LoginService();
        $this->registerService = new RegisterService();
    }

    /**
     * Handle user login
     */
    public function login($email, $password, $userType = 'customer')
    {
        return $this->loginService->authenticate($email, $password, $userType);
    }

    /**
     * Handle user registration
     */
    public function register($userData)
    {
        return $this->registerService->createUser($userData);
    }

    /**
     * Check if email already exists
     */
    public function emailExists($email)
    {
        return $this->registerService->emailExists($email);
    }

    /**
     * Logout user
     */
    public function logout()
    {
        return $this->loginService->logout();
    }

    /**
     * Check if user is logged in
     */
    public function isLoggedIn()
    {
        return $this->loginService->isLoggedIn();
    }
}