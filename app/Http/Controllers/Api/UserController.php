<?php

namespace App\Http\Controllers\Api;
use App\Http\Resources\User\UserCollection;
use App\Http\Resources\User\UserResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\User;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use Intervention\Image\ImageManager;
class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        $users = User::with('image')->get();

        return UserCollection::make(
            UserResource::collection($users)
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUserRequest $request)
    {
        $data = $request->validated();
        $data['password'] = 'password123';
        $user = User::create($data);
        return UserResource::make($user);
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user)
    {
        //
        return UserResource::make($user);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUserRequest $request, User $user)
    {
        $user->update($request->validated());

        if ($request->hasFile('image')) {
             if ($user->image) {
                // Delete old file from storage
                $oldPath = str_replace('storage/', '', $user->image->url);
                \Illuminate\Support\Facades\Storage::disk('public')->delete($oldPath);
                
                $user->image()->delete();
             }
             $path = $this->compressAndStore($request->file('image'));
             $user->image()->create(['url' => 'storage/' . $path]);
        }
        
        return UserResource::make($user->load('image'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user)
    {
        $user->delete();
        return response()->noContent();
    }

    private function compressAndStore($file)
    {
        $manager = app(ImageManager::class);
        $image = $manager->read($file);
        
        // Resize if too large (max 1200px width)
        if ($image->width() > 1200) {
            $image->scale(width: 1200);
        }
        
        // Compress to JPEG with 75% quality
        $filename = uniqid() . '.jpg';
        $path = storage_path('app/public/images/' . $filename);
        
        $image->toJpeg(75)->save($path);
        
        return 'images/' . $filename;
    }
}