<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Base class for all controllers: shared helpers for rendering and access control.
 */
abstract class Controller
{
    /** Renders a page inside the main layout. Old form input and errors are always available. */
    protected function render(string $view, array $data = []): void
    {
        $formState = Session::pullFormState();
        $data += [
            'old'    => $formState['old'],
            'errors' => $formState['errors'],
        ];
        echo View::render($view, $data);
    }

    /** Stops with a 403 page if the current user lacks the permission. */
    protected function authorize(string $permission): void
    {
        if (!Auth::can($permission)) {
            abort(403, "Votre rôle ne permet pas d'effectuer cette action.");
        }
    }

    /** Stops with a 404 page when a record does not exist. */
    protected function findOrFail(?array $record): array
    {
        if ($record === null) {
            abort(404, "Cet élément n'existe pas ou a été supprimé.");
        }
        return $record;
    }

    /** Sends the user back to the form with their input and the validation errors. */
    protected function backWithErrors(string $path, Validator $validator): never
    {
        Session::keepFormState($_POST, $validator->errors());
        Session::flash('error', 'Le formulaire contient des erreurs. Corrigez les champs signalés.');
        redirect($path);
    }
}
