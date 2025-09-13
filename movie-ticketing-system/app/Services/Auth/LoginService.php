<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

/**
 * LoginService - Handles user authentication
 * Simple service to manage user login/logout
 */
class LoginService
{
    /**
     * Authenticate user with email and password
     */
    public function authenticate($email, $password, $userType = 'customer')
    {
        try {
            // Clean the email input (remove spaces, make lowercase)
            $email = trim(strtolower($email));
            
            // Find user by email
            $user = User::where('email', $email)->first();
            
            // Check if user exists
            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'User not found with this email address.'
                ];
            }
            
            // Check if password matches
            if (!Hash::check($password, $user->password)) {
                return [
                    'success' => false,
                    'message' => 'Incorrect password. Please try again.'
                ];
            }
            
            // Check user type if specified
            if ($userType !== 'any' && $user->user_type !== $userType) {
                return [
                    'success' => false,
                    'message' => 'Access denied. Wrong user type.'
                ];
            }
            
            // Create user session
            $this->createUserSession($user);
            
            return [
                'success' => true,
                'message' => 'Login successful!',
                'user' => $user,
                'redirect' => $this->getRedirectUrl($user->user_type)
            ];
            
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'An error occurred during login. Please try again.'
            ];
        }
    }
    
    /**
     * Create user session after successful login
     */
    private function createUserSession($user)
    {
        Session::put('user_id', $user->userID); // Use the correct primary key
        Session::put('user_name', $user->name); // This will use our accessor method
        Session::put('user_email', $user->email);
        Session::put('user_type', $user->user_type ?? 'customer'); // Default to customer
        Session::put('login_time', now());
    }
    
    /**
     * Get redirect URL based on user type
     */
    private function getRedirectUrl($userType)
    {
        switch($userType) {
            case 'admin':
                return '/admin/dashboard';
            case 'customer':
                return '/booking'; // Customer goes to booking page
            default:
                return '/';
        }
    }
    
    /**
     * Logout user and clear session
     */
    public function logout()
    {
        Session::flush(); // Clear all session data
        return [
            'success' => true,
            'message' => 'Logged out successfully!'
        ];
    }
    
    /**
     * Check if user is currently logged in
     */
    public function isLoggedIn()
    {
        return Session::has('user_id') && Session::has('user_email');
    }
    
    /**
     * Get current logged in user
     */
    public function getCurrentUser()
    {
        if ($this->isLoggedIn()) {
            return User::where('userID', Session::get('user_id'))->first();
        }
        return null;
    }
}