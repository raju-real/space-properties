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

    /** Flash the form as it was sent: record keys go back as unique ids, not the numeric ids they were turned into */
    protected function invalid($request, \Illuminate\Validation\ValidationException $exception)
    {
        $input = array_replace($request->input(), $request->attributes->get('uid_original', []));

        return redirect($exception->redirectTo ?? url()->previous())
            ->withInput(\Illuminate\Support\Arr::except($input, $this->dontFlash))
            ->withErrors($exception->errors(), $request->input('_error_bag', $exception->errorBag));
    }
}
