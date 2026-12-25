<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /**
     * "Page expired" (419, the form's security token no longer matches the session) is handled
     * gently instead of showing an error page:
     *  - the session ended (logged out / timed out) on an admin page -> log in again, then come back here
     *  - otherwise (website form, login page, a page left open in another tab) -> back to the form with
     *    what was typed (passwords never) and a note to send it again; the page then has a fresh token.
     */
    public function render($request, Throwable $e)
    {
        if ($e instanceof \Illuminate\Session\TokenMismatchException) {
            $message = __('The page had expired, so nothing was saved. Please check the form and submit it again.');
            if ($request->expectsJson()) {
                return response()->json(['message' => __('Your session expired. Please refresh the page and try again.'), 'expired' => true], 419);
            }
            if ($request->routeIs('logout')) { // they asked to log out: do it, even from a stale page
                auth()->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('login');
            }
            if ($request->is('login')) {
                $message = __('The page had expired. Please sign in again.');
            }
            $input = \Illuminate\Support\Arr::except($request->except('_token', '_method'), $this->dontFlash);
            if (! auth()->check() && $request->is('admin', 'admin/*')) {
                session()->put('url.intended', url()->previous());
                return redirect()->route('login')->with('warning', __('Your session expired. Please log in again.'));
            }
            return redirect()->to(url()->previous() ?: url('/'))->withInput($input)->with('warning', $message);
        }

        return parent::render($request, $e);
    }

    /** Flash the form as it was sent: record keys go back as unique ids, not the numeric ids they were turned into */
    protected function invalid($request, \Illuminate\Validation\ValidationException $exception)
    {
        $input = array_replace($request->input(), $request->attributes->get('uid_original', []));

        return redirect($exception->redirectTo ?? url()->previous())
            ->withInput(\Illuminate\Support\Arr::except($input, $this->dontFlash))
            ->withErrors($exception->errors(), $request->input('_error_bag', $exception->errorBag));
    }
}
