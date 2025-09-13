<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

/**
 * RegisterService - Handles user registration
 * Simple service to create new user accounts
 */
class RegisterService
{
    /**
     * Create a new user account
     */
    public function createUser($userData)
    {
        try {
            // Validate required fields
            $validation = $this->validateUserData($userData);
            if (!$validation['valid']) {
                return [
                    'success' => false,
                    'message' => $validation['message']
                ];
            }
            
            // Check if email already exists
            if ($this->emailExists($userData['email'])) {
                return [
                    'success' => false,
                    'message' => 'Email address is already registered. Please use a different email.'
                ];
            }
            
            // Split the name into firstName and lastName
            $nameParts = explode(' ', trim($userData['name']), 2);
            $firstName = $nameParts[0] ?? '';
            $lastName = $nameParts[1] ?? '';
            
            // Map security question to ID (for now, use 1 as default)
            $securityQuestionID = 1;
            
            // Create the user using the correct database columns
            $user = User::create([
                'firstName' => $firstName,
                'lastName' => $lastName,
                'email' => trim(strtolower($userData['email'])),
                'password' => Hash::make($userData['password']),
                'phoneNo' => isset($userData['phone']) ? trim($userData['phone']) : null,
                'securityQuestionID' => $securityQuestionID,
                'securityAnswer' => isset($userData['security_answer']) ? Hash::make($userData['security_answer']) : Hash::make('default'),
                'loyaltyPoints' => 0, // Default loyalty points
                'created_at' => now(),
            ]);
            
            return [
                'success' => true,
                'message' => 'Registration successful! You can now login.',
                'user' => $user
            ];
            
        } catch (\Exception $e) {
            // Log the actual error for debugging
            \Log::error('Registration failed with error: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return [
                'success' => false,
                'message' => 'Registration failed. Please check your information and try again.'
            ];
        }
    }
    
    /**
     * Validate user registration data
     */
    private function validateUserData($data)
    {
        // Check required fields
        if (empty($data['name'])) {
            return ['valid' => false, 'message' => 'Full name is required.'];
        }
        
        if (empty($data['email'])) {
            return ['valid' => false, 'message' => 'Email address is required.'];
        }
        
        if (empty($data['password'])) {
            return ['valid' => false, 'message' => 'Password is required.'];
        }
        
        // Validate name (letters, numbers, and spaces only)
        if (!preg_match('/^[a-zA-Z0-9\s]+$/', trim($data['name']))) {
            return ['valid' => false, 'message' => 'Name must only contain letters, numbers, and spaces.'];
        }
        
        // Validate email format
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return ['valid' => false, 'message' => 'Please enter a valid email address.'];
        }
        
        // Validate password strength
        if (strlen($data['password']) < 6) {
            return ['valid' => false, 'message' => 'Password must be at least 6 characters long.'];
        }
        
        // Check password confirmation if provided
        if (isset($data['password_confirmation']) && $data['password'] !== $data['password_confirmation']) {
            return ['valid' => false, 'message' => 'Passwords do not match.'];
        }
        
        // Validate phone if provided
        if (isset($data['phone']) && !empty($data['phone'])) {
            if (!$this->isValidPhone($data['phone'])) {
                return ['valid' => false, 'message' => 'Please enter a valid phone number (10-11 digits, starting with 0).'];
            }
        }
        
        return ['valid' => true, 'message' => 'Validation passed'];
    }
    
    /**
     * Check if email already exists
     */
    public function emailExists($email)
    {
        return User::where('email', trim(strtolower($email)))->exists();
    }
    
    /**
     * Validate phone number (Malaysian format)
     */
    private function isValidPhone($phone)
    {
        $phone = trim($phone);
        
        // Must contain only numbers
        if (!preg_match('/^\d+$/', $phone)) {
            return false;
        }
        
        // Must start with 0
        if (!str_starts_with($phone, '0')) {
            return false;
        }
        
        // Length validation based on prefix
        if (str_starts_with($phone, '011')) {
            return strlen($phone) === 11; // 011 numbers are 11 digits
        } elseif (str_starts_with($phone, '01')) {
            return strlen($phone) === 10; // Other 01x numbers are 10 digits
        } elseif (str_starts_with($phone, '03')) {
            return strlen($phone) === 10; // 03x numbers are 10 digits
        } else {
            return strlen($phone) >= 10 && strlen($phone) <= 11; // Other numbers 10-11 digits
        }
    }
    
    /**
     * Get available security questions
     */
    public function getSecurityQuestions()
    {
        return [
            'pet' => 'What was the name of your first pet?',
            'town' => 'What is the name of the town where you were born?',
            'school' => 'What is the name of your favorite game?',
            'movie' => 'What was your favorite childhood movie?'
        ];
    }
}