<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Facades\ProfileFacade;
use Illuminate\Support\Facades\Session;

/**
 * ProfileController - Handles user profile operations
 * Simple controller for profile view, edit, and delete
 */
class ProfileController extends Controller
{
    private $profileFacade;

    public function __construct()
    {
        $this->profileFacade = new ProfileFacade();
        
        // Check if user is logged in (middleware alternative)
        // Skip middleware for delete method when it's an AJAX request
        $this->middleware(function ($request, $next) {
            if (!Session::has('user_id')) {
                // For AJAX delete requests, return JSON error instead of redirect
                if ($request->expectsJson() && $request->route()->getName() === 'profile.delete') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Session expired. Please login again.',
                        'redirect' => route('login')
                    ], 401);
                }
                return redirect()->route('login')->with('error', 'Please login to access your profile.');
            }
            return $next($request);
        });
    }

    /**
     * Show user profile page
     */
    public function index()
    {
        $userId = Session::get('user_id');
        
        // Get user profile data
        $result = $this->profileFacade->getProfile($userId);
        
        if ($result['success']) {
            return view('profile.index', [
                'user' => $result['user']
            ]);
        } else {
            return redirect()->route('login')->with('error', $result['message']);
        }
    }

    /**
     * Show edit profile page
     */
    public function edit()
    {
        $userId = Session::get('user_id');
        
        // Get user profile data
        $result = $this->profileFacade->getProfile($userId);
        
        if ($result['success']) {
            return view('profile.edit', [
                'user' => $result['user']
            ]);
        } else {
            return redirect()->route('profile.index')->with('error', $result['message']);
        }
    }

    /**
     * Handle profile update
     */
    public function update(Request $request)
    {
        $userId = Session::get('user_id');
        
        // Get form data
        $profileData = [
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'phone' => $request->input('phone')
        ];
        
        // Validate the data
        $validation = $this->profileFacade->validateProfileData($profileData);
        
        if (!$validation['valid']) {
            return back()->with('error', $validation['message'])->withInput();
        }
        
        // Check if email is available
        if (!$this->profileFacade->isEmailAvailable($profileData['email'], $userId)) {
            return back()->with('error', 'Email address is already registered to another account.')->withInput();
        }
        
        // Update the profile
        $result = $this->profileFacade->updateProfile($userId, $profileData);
        
        if ($result['success']) {
            return redirect()->route('profile.index')->with('success', $result['message']);
        } else {
            return back()->with('error', $result['message'])->withInput();
        }
    }

    /**
     * Show delete account confirmation page
     */
    public function confirmDelete()
    {
        $userId = Session::get('user_id');
        
        // Get user profile data
        $result = $this->profileFacade->getProfile($userId);
        
        if ($result['success']) {
            return view('profile.delete', [
                'user' => $result['user']
            ]);
        } else {
            return redirect()->route('profile.index')->with('error', $result['message']);
        }
    }

    /**
     * Handle account deletion
     */
    public function delete(Request $request)
    {
        $userId = Session::get('user_id');
        
        // Check if user confirmed deletion
        if ($request->input('confirm_delete') !== 'DELETE') {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please type DELETE to confirm account deletion.'
                ]);
            }
            return back()->with('error', 'Please type DELETE to confirm account deletion.');
        }
        
        // Delete the account
        $result = $this->profileFacade->deleteAccount($userId);
        
        if ($request->expectsJson()) {
            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => 'Account deleted successfully.',
                    'redirect' => route('login')
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['message']
                ]);
            }
        }
        
        if ($result['success']) {
            Session::flush();
            return redirect()->route('login')->with('success', 'Your account has been deleted successfully.');
        } else {
            return back()->with('error', $result['message']);
        }
    }

    /**
     * Check email availability (AJAX endpoint)
     */
    public function checkEmail(Request $request)
    {
        $email = $request->input('email');
        $userId = Session::get('user_id');
        
        $available = $this->profileFacade->isEmailAvailable($email, $userId);
        
        return response()->json([
            'available' => $available,
            'message' => $available ? 'Email is available' : 'Email is already taken'
        ]);
    }
}