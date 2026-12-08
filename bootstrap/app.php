<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Fehlerprotokoll (08.12.2026): jeder gemeldete Fehler wird zusätzlich in der Datenbank mitgeschrieben
        // und ist unter Einstellungen → System → Fehlerprotokoll zu sehen. Seite nicht gefunden, abgelaufene
        // Sitzungen, falsche Eingaben usw. meldet Laravel nicht, die stehen also nicht darin.
        $exceptions->report(function (\Throwable $e): void {
            \App\Support\Fehlerprotokoll::erfassen($e);
        });
        // Zu große Uploads (zum Beispiel viele Fotos auf einmal) freundlich abfangen.
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, Request $request) {
            if ($request->expectsJson()) {
                return null;
            }

            return response(
                '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
                .'<title>Dateien zu groß</title></head><body style="font:16px/1.5 system-ui,sans-serif;max-width:32rem;margin:2rem auto;padding:0 1rem">'
                .'<h1>Die Dateien sind zu groß</h1>'
                .'<p>Der Server hat die Dateien nicht angenommen, weil sie zusammen zu groß sind. '
                .'Bitte weniger oder kleinere Fotos auf einmal auswählen. Es wurde nichts gespeichert.</p>'
                .'<p><a href="javascript:history.back()">Zurück zum Formular</a></p></body></html>',
                413
            );
        });
        // 419 „Page expired“ (Formular zu lange offen, Sitzung abgelaufen): zurück mit Hinweis statt leerer Seite (03.12.2026)
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson() || $request->is('api/*')) {
                return null;
            }
            $referer = (string) $request->headers->get('referer', '');
            $sameHost = $referer !== '' && parse_url($referer, PHP_URL_HOST) === $request->getHost();
            if (! $request->user() || str_contains($request->path(), 'logout')) {
                return redirect()->route('login')->with('status', 'Die Anmeldung war abgelaufen. Bitte neu anmelden.');
            }

            return redirect()->to($sameHost ? $referer : url('/'))->with('status', 'Die Seite war zu lange offen. Bitte noch einmal versuchen – es wurde nichts gespeichert.');
        });
        // Zu viele Klicks (z. B. „Jetzt abrufen“): statt leerer Seite „429 Too Many Requests“ zurück mit Hinweis (03.12.2026)
        $exceptions->render(function (\Illuminate\Http\Exceptions\ThrottleRequestsException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return null;
            }
            $wait = max(1, (int) ($e->getHeaders()['Retry-After'] ?? 60));
            $msg = 'Zu viele Klicks hintereinander. Bitte '.$wait.' Sekunden warten und dann noch einmal versuchen.';
            $back = url()->previous();
            if ($back === '' || $back === $request->fullUrl()) {
                $back = $request->is('posteingang*', 'email*') ? route('inbox.index') : ($request->user() ? url('/') : route('login'));
            }

            return redirect()->to($back)->with('status', $msg);
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
