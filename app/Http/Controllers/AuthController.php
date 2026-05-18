<?php



namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        try {
/*              $request->validate([
                'phonenumber' => 'required|min:10|max:10|string|unique:users,phonenumber',
                'password' => 'required|string|min:8|max:20',
                'email' => 'required|email|string|unique:users,email',
                'username' => 'required|string|max:20',
            ]);*/

            // Create user
            $user = User::create([
                'phonenumber' => $request->phonenumber,
                'password' => Hash::make($request->post('password')),
                'email' => $request->email,
                'user_name'=> $request->user_name,
            ]);

            return $this->login($request);

            } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 400);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An unexpected error occurred during registration.',
                'details' => $e->getMessage(),
            ], 500);
        }
    }

    public function login(Request $request)
    {
        try {
            $request->validate([
                'phonenumber' => 'required|string|min:10|max:10',
                'password' => 'required|string|min:8|max:20',
            ]);

            $user = User::where('phonenumber', $request->phonenumber)->first();

            if ($user && Hash::check($request->password, $user->password)) {

                return $this->generateAuthResponse($user);
            }

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 400);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An unexpected error occurred during login.',
                'details' => $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'message' => 'Unauthorized'
        ], 401);

    }

    public function logout()
    {

        $user=Auth::user();

        if (!$user) {
            return response()->json(
                ['message' => 'Not authenticated'],
                401);
        }

        $user->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out successfully']);
    }

    private function generateAuthResponse($user)
    {
        $token = $user->createToken('auth_token');
        return response()->json([
            'token' => $token->plainTextToken,
            'user' => $user,
        ], 200);
    }
}
