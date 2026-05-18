<?php


namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{


    public function editProfile(Request $request)
    {
        try {
            $validated = $request->validate([
                'image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
                'first_name' => 'required|string|max:20|min:3',
                'last_name' => 'required|string|max:20|min:3',
                'country' => 'required|string|max:15',
                'city' => 'required|string|max:20',
                'streetAddress' => 'required|string|max:15',
            ]);

            $user = $request->user();
            $imageUrl = $user->profile?->image; // Use null-safe operator to avoid errors

            if ($request->hasFile('image')) {
                // Delete old image if it exists
                if ($imageUrl) {
                    try {
                        $relativePath = str_replace(asset('storage') . '/', '', $imageUrl);
                        Storage::disk('public')->delete($relativePath);
                    } catch (Exception $e) {
                        logger()->error('Failed to delete old image: ' . $e->getMessage());
                    }
                }

                // Store the new image
                $path = $request->file('image')->store('users', 'public');
                $imageUrl = asset('storage/' . $path);
            }

            // Use a database transaction for atomic operations
            DB::transaction(function () use ($request, $user, $imageUrl) {
                if ($user->profile) {
                    // Update existing profile
                    $location = $user->profile->location;

                    if ($location) {
                        $location->update([
                            'country' => $request->country,
                            'city' => $request->city,
                            'street_address' => $request->streetAddress,
                        ]);
                    } else {
                        // Create a new location
                        $location = Location::create([
                            'country' => $request->country,
                            'city' => $request->city,
                            'street_address' => $request->streetAddress,
                        ]);
                    }

                    $user->profile->update([
                        'first_name' => $request->first_name,
                        'last_name' => $request->last_name,
                        'location_id' => $location->id,
                        'image' => $imageUrl,
                    ]);
                } else {
                    // Create a new profile and location
                    $location = Location::create([
                        'country' => $request->country,
                        'city' => $request->city,
                        'street_address' => $request->streetAddress,
                    ]);

                    $user->profile()->create([
                        'first_name' => $request->first_name,
                        'last_name' => $request->last_name,
                        'location_id' => $location->id,
                        'image' => $imageUrl,
                    ]);
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Profile updated successfully',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $e->errors(),
            ], 400);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An unexpected error occurred while updating the profile.',
                'details' => $e->getMessage(),
            ], 500);
        }
    }


     public function getMe()
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['message' => 'Please Login or Register!'], 401);
        }

        $user = $user->load([
            'profile',
            'profile.location',
        ]);


        return response()->json([
            'user' => $user,
        ], 200);
    }
}

