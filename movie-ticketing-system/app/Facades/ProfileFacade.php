<?php

namespace App\Facades;

use App\Services\Profile\ProfileService;
use App\Services\Profile\ValidationService;

/**
 * ProfileFacade - Simple interface for profile management
 * This facade handles user profile operations
 */
class ProfileFacade
{
    private $profileService;
    private $validationService;

    public function __construct()
    {
        $this->profileService = new ProfileService();
        $this->validationService = new ValidationService();
    }

    /**
     * Get user profile data
     */
    public function getProfile($userId)
    {
        return $this->profileService->getUserProfile($userId);
    }

    /**
     * Update user profile
     */
    public function updateProfile($userId, $profileData)
    {
        return $this->profileService->updateUserProfile($userId, $profileData);
    }

    /**
     * Delete user account
     */
    public function deleteAccount($userId)
    {
        return $this->profileService->deleteUserAccount($userId);
    }

    /**
     * Validate profile data
     */
    public function validateProfileData($data)
    {
        return $this->validationService->validateProfile($data);
    }

    /**
     * Check if email is available for update
     */
    public function isEmailAvailable($email, $userId)
    {
        return $this->validationService->isEmailAvailable($email, $userId);
    }
}