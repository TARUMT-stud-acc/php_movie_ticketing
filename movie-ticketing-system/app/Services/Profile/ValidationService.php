<?php

namespace App\Services\Profile;

use App\Models\User;

/**
 * ValidationService - Handles profile data validation
 * Simple service for validating user profile updates
 */
class ValidationService
{
    /**
     * Validate profile update data
     */
    public function validateProfile($data)
    {
        $errors = [];

        // Validate name
        if (empty($data['name'])) {
            $errors[] = 'Name is required.';
        } elseif (!preg_match('/^[a-zA-Z0-9\s]+$/', trim($data['name']))) {
            $errors[] = 'Name must only contain letters, numbers, and spaces.';
        } elseif (strlen(trim($data['name'])) > 100) {
            $errors[] = 'Name cannot exceed 100 characters.';
        }

        // Validate email
        if (empty($data['email'])) {
            $errors[] = 'Email address is required.';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif (strlen($data['email']) > 100) {
            $errors[] = 'Email address cannot exceed 100 characters.';
        }

        // Validate phone (optional)
        if (isset($data['phone']) && !empty($data['phone'])) {
            $phoneValidation = $this->validatePhone($data['phone']);
            if (!$phoneValidation['valid']) {
                $errors[] = $phoneValidation['message'];
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'message' => empty($errors) ? 'Validation passed' : implode(' ', $errors)
        ];
    }

    /**
     * Check if email is available for this user
     */
    public function isEmailAvailable($email, $userId)
    {
        $existingUser = User::where('email', trim(strtolower($email)))
                           ->where('userID', '!=', $userId)
                           ->first();
        
        return $existingUser === null;
    }

    /**
     * Validate phone number (Malaysian format)
     */
    private function validatePhone($phone)
    {
        $phone = trim($phone);

        // Must contain only numbers
        if (!preg_match('/^\d+$/', $phone)) {
            return [
                'valid' => false,
                'message' => 'Phone number must contain numbers only.'
            ];
        }

        // Must start with 0
        if (!str_starts_with($phone, '0')) {
            return [
                'valid' => false,
                'message' => 'Phone number must start with 0.'
            ];
        }

        // Length validation based on prefix
        if (str_starts_with($phone, '011')) {
            if (strlen($phone) !== 11) {
                return [
                    'valid' => false,
                    'message' => 'Phone numbers starting with 011 must be exactly 11 digits long.'
                ];
            }
        } elseif (str_starts_with($phone, '01')) {
            if (strlen($phone) !== 10) {
                return [
                    'valid' => false,
                    'message' => 'Phone numbers starting with 01 must be exactly 10 digits long.'
                ];
            }
        } elseif (str_starts_with($phone, '03')) {
            if (strlen($phone) !== 10) {
                return [
                    'valid' => false,
                    'message' => 'Phone numbers starting with 03 must be exactly 10 digits long.'
                ];
            }
        } else {
            if (strlen($phone) < 10 || strlen($phone) > 11) {
                return [
                    'valid' => false,
                    'message' => 'Phone number must be between 10-11 digits long.'
                ];
            }
        }

        return [
            'valid' => true,
            'message' => 'Phone number is valid'
        ];
    }

    /**
     * Validate password (for password change feature)
     */
    public function validatePassword($password, $confirmPassword = null)
    {
        $errors = [];

        if (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters long.';
        }

        if ($confirmPassword !== null && $password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'message' => empty($errors) ? 'Password is valid' : implode(' ', $errors)
        ];
    }
}