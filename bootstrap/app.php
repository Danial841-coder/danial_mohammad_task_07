<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Routing\Exceptions\RouteNotFoundException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(api: __DIR__.'/../routes/api.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (Throwable $e, Request $request) {
            if (!$request->is('api/*')) return null;
            $status = 500; $message = 'An unexpected error occurred.'; $errors = null;
            if ($e instanceof ValidationException) { $status=422; $message='The given data was invalid.'; $errors=$e->errors(); }
            elseif ($e instanceof AuthenticationException) { $status=401; $message='Unauthenticated.'; }
            elseif ($e instanceof AuthorizationException || $e instanceof \Spatie\Permission\Exceptions\UnauthorizedException) { $status=403; $message='This action is unauthorized.'; }
            elseif ($e instanceof ModelNotFoundException || $e instanceof RouteNotFoundException) { $status=404; $message='Resource not found.'; }
            elseif ($e instanceof HttpExceptionInterface) { $status=$e->getStatusCode(); $message=$e->getMessage() ?: 'Request failed.'; }
            return response()->json(['success'=>false,'message'=>$message,'data'=>null,'errors'=>$errors], $status);
        });
    })->create();
