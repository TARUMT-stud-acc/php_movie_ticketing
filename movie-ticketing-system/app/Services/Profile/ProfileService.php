<?php

namespace App\Services\Profile;

use App\Models\User;
use App\Models\Booking;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

/**
 * ProfileService - Handles user profile operations
 * Simple service for managing user profiles
 */
class ProfileService
{
    /**
     * Get user profile information
     */
    public function getUserProfile($userId)
    {
        try {
            $user = User::where('userID', $userId)->first();
            
            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'User profile not found.'
                ];
            }
            
            return [
                'success' => true,
                'user' => $user
            ];
            
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error loading profile data.'
            ];
        }
    }

    /**
     * Update user profile information
     */
    public function updateUserProfile($userId, $profileData)
    {
        try {
            $user = User::where('userID', $userId)->first();
            
            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'User not found.'
                ];
            }
            
            // Update user information using database column names
            // Split the full name into firstName and lastName
            $nameParts = explode(' ', trim($profileData['name']), 2);
            $user->firstName = $nameParts[0] ?? '';
            $user->lastName = $nameParts[1] ?? '';
            $user->email = trim(strtolower($profileData['email']));
            
            // Update phone if provided
            if (isset($profileData['phone']) && !empty($profileData['phone'])) {
                $user->phoneNo = trim($profileData['phone']); // Use phoneNo column
            } else {
                $user->phoneNo = null; // Allow empty phone
            }
            
            $user->save();
            
            // Update session data
            Session::put('user_name', $user->firstName . ' ' . ($user->lastName ?? ''));
            Session::put('user_email', $user->email);
            
            return [
                'success' => true,
                'message' => 'Profile updated successfully!',
                'user' => $user
            ];
            
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to update profile. Please try again.'
            ];
        }
    }

    /**
     * Delete user account and all related data
     */
    public function deleteUserAccount($userId)
    {
        try {
            // Start database transaction
            DB::beginTransaction();
            
            $user = User::where('userID', $userId)->first();
            if (!$user) {
                DB::rollback();
                return [
                    'success' => false,
                    'message' => 'User account not found.'
                ];
            }
            
            // Delete user bookings and related data
            $this->deleteUserBookings($userId);
            
            // Delete the user account
            $user->delete();
            
            // Commit the transaction
            DB::commit();
            
            // Don't clear session here - let controller handle it
            // Session clearing should happen after response is sent
            
            return [
                'success' => true,
                'message' => 'Account deleted successfully.'
            ];
            
        } catch (\Exception $e) {
            // Rollback on error
            DB::rollback();
            
            return [
                'success' => false,
                'message' => 'Failed to delete account. Please try again.'
            ];
        }
    }
    
    /**
     * Delete all user bookings and related data
     */
    private function deleteUserBookings($userId)
    {
        // Get all user bookings using correct column name
        $bookings = Booking::where('userID', $userId)->get();
        
        foreach ($bookings as $booking) {
            // Delete booking seats using correct column names
            DB::table('booking_seats')->where('bookingID', $booking->bookingID)->delete();
            
            // Delete payments related to this booking using correct column names
            DB::table('payments')->where('bookingID', $booking->bookingID)->delete();
            
            // Delete the booking itself
            $booking->delete();
        }
    }
    
    /**
     * Get user statistics for profile page
     */
    public function getUserStatistics($userId)
    {
        try {
            $stats = [
                'total_bookings' => Booking::where('userID', $userId)->count(),
                'confirmed_bookings' => Booking::where('userID', $userId)->where('status', 'confirmed')->count(),
                'total_spent' => Booking::where('userID', $userId)->where('status', 'confirmed')->sum('totalAmount'),
                'member_since' => User::where('userID', $userId)->first()->created_at
            ];
            
            return [
                'success' => true,
                'stats' => $stats
            ];
            
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error loading statistics.'
            ];
        }
    }
}