<?php

namespace App\Livewire;

use App\Enums\Role;
use App\Mail\MitgliedAntragEingereicht;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class MitgliedWerdenForm extends Component
{
    public string $vorname = '';

    public string $nachname = '';

    public string $strasse = '';

    public string $hausnummer = '';

    public string $plz = '';

    public string $stadt = '';

    public string $land = '';

    public string $mail = '';

    public string $passwort = '';

    public string $passwort_confirmation = '';

    public int $mitgliedsbeitrag = 12;

    public string $telefon = '';

    public string $verein_gefunden = '';

    public bool $satzung_check = false;

    #[Locked]
    public bool $reviewing = false;

    private function reviewKey(): string
    {
        return 'mitgliedsantrag.'.$this->getId();
    }

    protected function rules(): array
    {
        return [
            'vorname' => 'required|string|max:255',
            'nachname' => 'required|string|max:255',
            'strasse' => 'required|string|max:255',
            'hausnummer' => 'required|string|max:10',
            'plz' => 'required|string|max:10',
            'stadt' => 'required|string|max:255',
            'land' => 'required|string',
            'mail' => 'required|email|unique:users,email',
            'passwort' => ['required', 'confirmed', Password::default()],
            'mitgliedsbeitrag' => 'required|numeric|min:12|max:120',
            'telefon' => 'nullable|string|max:20',
            'verein_gefunden' => 'nullable|string|max:255',
            'satzung_check' => 'accepted',
        ];
    }

    protected function messages(): array
    {
        return [
            'vorname.required' => 'Vorname ist erforderlich.',
            'nachname.required' => 'Nachname ist erforderlich.',
            'strasse.required' => 'Straße ist erforderlich.',
            'hausnummer.required' => 'Hausnummer ist erforderlich.',
            'plz.required' => 'Bitte gültige PLZ eingeben.',
            'stadt.required' => 'Stadt ist erforderlich.',
            'land.required' => 'Bitte wähle dein Land.',
            'mail.required' => 'Bitte gültige Mailadresse eingeben.',
            'mail.email' => 'Bitte gültige Mailadresse eingeben.',
            'mail.unique' => 'Diese E-Mail-Adresse wird bereits verwendet.',
            'passwort.required' => 'Bitte gib ein Passwort ein.',
            'passwort.min' => 'Das Passwort muss mindestens :min Zeichen lang sein.',
            'passwort.confirmed' => 'Passwörter stimmen nicht überein.',
            'satzung_check.accepted' => 'Du musst die Satzung akzeptieren.',
        ];
    }

    public function updated(string $propertyName): void
    {
        if ($this->reviewing && $propertyName !== 'satzung_check') {
            $this->edit();
        }

        // Passwords are checked together on the way to the review screen.
        if (! in_array($propertyName, ['passwort', 'passwort_confirmation'], true)) {
            $this->validateOnly($propertyName);
        }
    }

    public function review(): void
    {
        try {
            $this->validate();
            // The review screen never needs the password or its hash in Livewire's snapshot.
            session()->put($this->reviewKey(), Hash::make($this->passwort));
            $this->reviewing = true;
            $this->dispatch('membership-step');
        } finally {
            $this->reset('passwort', 'passwort_confirmation');
        }
    }

    public function edit(): void
    {
        session()->forget($this->reviewKey());
        $this->reviewing = false;
        $this->resetValidation();
        $this->dispatch('membership-step');
    }

    public function submit(): void
    {
        $password = session()->get($this->reviewKey());
        if (! $this->reviewing || ! is_string($password)) {
            $this->edit();
            $this->addError('submit', 'Bitte prüfe deine Angaben erneut.');

            return;
        }

        $rules = $this->rules();
        unset($rules['passwort']);
        try {
            $this->validate($rules);
        } catch (ValidationException $exception) {
            // The email may have been registered in another request during review.
            $this->edit();
            throw $exception;
        }

        try {
            $team = Team::membersTeam();

            if (! $team) {
                throw new \RuntimeException('Das Mitglieder-Team existiert nicht. Bitte den Administrator kontaktieren.');
            }

            $user = DB::transaction(function () use ($team, $password) {
                $user = User::create([
                    'name' => $this->vorname.' '.$this->nachname,
                    'email' => $this->mail,
                    'password' => $password,
                    'vorname' => $this->vorname,
                    'nachname' => $this->nachname,
                    'strasse' => $this->strasse,
                    'hausnummer' => $this->hausnummer,
                    'plz' => $this->plz,
                    'stadt' => $this->stadt,
                    'land' => $this->land,
                    'telefon' => $this->telefon ?: null,
                    'verein_gefunden' => $this->verein_gefunden ?: null,
                    'mitgliedsbeitrag' => $this->mitgliedsbeitrag,
                ]);

                $team->users()->attach($user, ['role' => Role::Anwaerter->value]);
                $user->switchTeam($team);

                return $user;
            });

            session()->forget($this->reviewKey());
            Mail::to($user->email)->queue(new MitgliedAntragEingereicht($user));

            $this->redirect(route('mitglied.werden.erfolgreich'), navigate: true);
        } catch (\Throwable $e) {
            report($e);
            $this->addError('submit', 'Bei der Anmeldung ist ein Fehler aufgetreten. Bitte versuche es später erneut oder kontaktiere den Administrator.');
        }
    }

    public function render()
    {
        return view('livewire.mitglied-werden-form');
    }
}
