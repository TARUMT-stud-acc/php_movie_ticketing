<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Facades\AuthFacade;

/**
 * AuthController - Handles authentication pages and requests
 * Simple controller for login, register, and logout
 */
class AuthController extends Controller
{
    private $authFacade;

    public function __construct()
    {
        $this->authFacade = new AuthFacade();
    }

    /**
     * Show login page
     */
    public function showLogin()
    {
        // If user is already logged in, redirect them
        if ($this->authFacade->isLoggedIn()) {
            return redirect('/booking');
        }
        
        return view('auth.login');
    }

    /**
     * Handle login form submission
     */
    public function handleLogin(Request $request)
    {
        // Get form data
        $email = $request->input('email');
        $password = $request->input('password');
        $userType = $request->input('user_type', 'customer'); // Default to customer
        
        // Attempt login using facade
        $result = $this->authFacade->login($email, $password, $userType);
        
        if ($result['success']) {
            // Login successful - redirect to appropriate page
            return redirect($result['redirect'])->with('success', $result['message']);
        } else {
            // Login failed - return to login with error
            return back()->with('error', $result['message'])->withInput();
        }
    }

    /**
     * Show registration page
     */
    public function showRegister()
    {
        // If user is already logged in, redirect them
        if ($this->authFacade->isLoggedIn()) {
            return redirect('/booking');
        }
        
        return view('auth.register');
    }

    /**
     * Handle registration form submission
     */
    public function handleRegister(Request $request)
    {
        // Validate form data with specific error messages
        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9\s]+$/'
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email'
            ],
            'password' => [
                'required',
                'string',
                'min:6'
            ],
            'password_confirmation' => [
                'required',
                'same:password'
            ],
            'phone' => [
                'nullable',
                'string',
                'regex:/^0[0-9]{9,10}$/'
            ],
            'security_question' => [
                'required',
                'string'
            ],
            'security_answer' => [
                'required',
                'string',
                'max:255'
            ]
        ], [
            'name.required' => 'Full name is required.',
            'name.regex' => 'Name must only contain letters, numbers, and spaces.',
            'email.required' => 'Email address is required.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email is already registered. Please use a different email.',
            'password.required' => 'Password is required.',
            'password.min' => 'Password must be at least 6 characters long.',
            'password_confirmation.required' => 'Please confirm your password.',
            'password_confirmation.same' => 'Passwords do not match.',
            'phone.regex' => 'Please enter a valid phone number (10-11 digits, starting with 0).',
            'security_question.required' => 'Please select a security question.',
            'security_answer.required' => 'Security answer is required.'
        ]);
        
        // Get form data
        $userData = [
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'password' => $request->input('password'),
            'password_confirmation' => $request->input('password_confirmation'),
            'phone' => $request->input('phone'),
            'security_question' => $request->input('security_question'),
            'security_answer' => $request->input('security_answer')
        ];
        
        // Attempt registration using facade
        $result = $this->authFacade->register($userData);
        
        if ($result['success']) {
            // Registration successful - redirect to login
            return redirect()->route('login')->with('success', $result['message']);
        } else {
            // Registration failed - return to register with error
            return back()->with('error', $result['message'])->withInput();
        }
    }

    /**
     * Handle logout
     */
    public function logout()
    {
        $result = $this->authFacade->logout();
        return redirect()->route('login')->with('success', $result['message']);
    }

    /**
     * Check if email exists (AJAX endpoint)
     * Useful for real-time validation
     */
    public function checkEmail(Request $request)
    {
        $email = $request->input('email');
        $exists = $this->authFacade->emailExists($email);
        
        return response()->json([
            'exists' => $exists,
            'message' => $exists ? 'Email is already registered' : 'Email is available'
        ]);
    }
}