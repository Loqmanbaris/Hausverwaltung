<?php

namespace App\Console\Commands;

use App\Http\Middleware\EnsureTwoFactor;
use App\Models\User;
use App\Support\ZweiFaktor;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Route;

/** Selbsttest Schalter Zwei-Faktor (seit 03.12.2026 standardmäßig aus). */
class ZweiFaktorSelbsttest extends Command
{
    protected $signature = 'zweifaktor:selbsttest';

    protected $description = 'Selbsttest Schalter Zwei-Faktor-Anmeldung';

    public function handle(): int
    {
        $pflicht = ZweiFaktor::pflicht();

        // Middleware mit einem Benutzer ohne bestandenen zweiten Faktor durchspielen (nichts wird gespeichert)
        $user = new User(['name' => 'Selbsttest', 'email' => 'selbsttest@example.invalid']);
        $user->forceFill(['is_active' => true, 'must_change_password' => false]);
        $request = Request::create('/dashboard');
        $session = new Store('selbsttest', new ArraySessionHandler(1));
        $session->put('two_factor_passed', false);
        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => $user);
        $response = (new EnsureTwoFactor())->handle($request, fn () => response('durch'));
        $durch = $response->getContent() === 'durch';

        $checks = [
            'Seiten' => Route::has('users.two-factor-required') && Route::has('two-factor.challenge') && Route::has('two-factor.setup') && Route::has('tag.index'),
            'Anmeldung prüft den Schalter' => $pflicht ? ! $durch : $durch,
            'Ansichten' => view()->exists('users.index') && view()->exists('two-factor.challenge') && view()->exists('two-factor.setup'),
        ];
        $this->line('Selbsttest Zwei-Faktor (zurzeit '.($pflicht ? 'eingeschaltet' : 'abgeschaltet').')');
        $failed = 0;
        foreach ($checks as $label => $ok) {
            $failed += $ok ? 0 : 1;
            $this->line(($ok ? '  [OK]     ' : '  [FEHLER] ').$label);
        }
        if ($failed > 0) {
            $this->error($failed.' Prüfung(en) fehlgeschlagen.');

            return self::FAILURE;
        }
        $this->info('Alle Prüfungen in Ordnung.');

        return self::SUCCESS;
    }
}
