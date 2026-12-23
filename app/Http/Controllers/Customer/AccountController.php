<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('pages.customer.account', ['user' => $request->user()]);
    }

    private function windowColumn(Request $request): string
    {
        $validated = $request->validate(['type' => ['sometimes', 'required', Rule::in(['gallery', 'document'])]]);

        return ($validated['type'] ?? 'gallery') === 'document' ? 'document_window' : 'gallery_window';
    }

    public function saveGalleryWindow(Request $request): Response
    {
        $window = $request->validate([
            'left' => ['required', 'integer', 'between:0,65535'],
            'top' => ['required', 'integer', 'between:0,65535'],
            'width' => ['required', 'integer', 'between:1,65535'],
            'height' => ['required', 'integer', 'between:1,65535'],
        ]);
        $request->user()->setAttribute($this->windowColumn($request), array_map('intval', $window));
        $request->user()->save();

        return response()->noContent();
    }

    public function resetGalleryWindow(Request $request): RedirectResponse|Response
    {
        $request->user()->setAttribute($this->windowColumn($request), null);
        $request->user()->save();

        return $request->expectsJson() ? response()->noContent()
            : back()->with('status', 'Obnovili sa predvolené rozmery a poloha okna.');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
        ]);

        $emailChanged = $validated['email'] !== $user->email;
        $user->fill($validated);

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();

            return redirect()->route('verification.notice')
                ->with('status', 'Údaje boli uložené. Novú e-mailovú adresu je potrebné overiť.');
        }

        return back()->with('status', 'Údaje účtu boli uložené.');
    }
}
