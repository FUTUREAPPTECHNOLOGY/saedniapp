<?php

namespace App\Traits;

use Illuminate\Http\RedirectResponse;

trait WebResponse
{
    /**
     * Redirect with success message.
     */
    public function success(string $route, string $message, array $parameters = []): RedirectResponse
    {
        return redirect()->route($route, $parameters)->with('success', $message);
    }

    /**
     * Redirect with error message.
     */
    public function error(string $route, string $message, array $parameters = []): RedirectResponse
    {
        return redirect()->route($route, $parameters)->with('error', $message);
    }

    /**
     * Redirect back with error message and old input.
     */
    public function backWithError(string $message): RedirectResponse
    {
        return redirect()->back()->withErrors(['error' => $message])->withInput();
    }

    /**
     * Redirect back with success message.
     */
    public function backWithSuccess(string $message): RedirectResponse
    {
        return redirect()->back()->with('success', $message);
    }
}
