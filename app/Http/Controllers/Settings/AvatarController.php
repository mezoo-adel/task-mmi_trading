<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\AvatarUploadRequest;
use App\Models\User;
use App\Support\AvatarImages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Throwable;

class AvatarController extends Controller
{
    public function update(AvatarUploadRequest $request): RedirectResponse
    {
        $file = $request->file('avatar');
        $contents = $file instanceof UploadedFile ? $file->get() : false;
        $jpeg = is_string($contents) ? AvatarImages::toJpeg($contents) : null;

        if ($jpeg === null) {
            throw ValidationException::withMessages([
                'avatar' => __('The avatar image could not be processed.'),
            ]);
        }

        $path = Str::uuid()->toString().'.jpg';

        if (! Storage::disk('avatars')->put($path, $jpeg)) {
            Log::error('Avatar could not be written to storage.', [
                'user_id' => $request->user()->id,
            ]);

            throw ValidationException::withMessages([
                'avatar' => __('The avatar could not be stored. Please try again.'),
            ]);
        }

        $previousPath = null;

        try {
            DB::transaction(function () use ($request, $path, &$previousPath): void {
                $user = User::whereKey($request->user()->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $previousPath = $user->avatar_path;
                $user->avatar_path = $path;
                $user->save();
            });
        } catch (Throwable $exception) {
            Storage::disk('avatars')->delete($path);

            throw $exception;
        }

        if (is_string($previousPath) && $previousPath !== '' && $previousPath !== $path) {
            Storage::disk('avatars')->delete($previousPath);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile picture updated.')]);

        return to_route('profile.edit');
    }

    public function show(Request $request): Response
    {
        $path = $request->user()->avatar_path;

        $contents = is_string($path) && $path !== ''
            ? Storage::disk('avatars')->get($path)
            : null;

        abort_unless(is_string($contents), 404);

        return new Response($contents, 200, [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
