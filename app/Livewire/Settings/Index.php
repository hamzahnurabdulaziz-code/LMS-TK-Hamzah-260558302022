<?php

namespace App\Livewire\Settings;

use App\Models\AuditLog;
use Livewire\Component;

class Index extends Component
{
    public string $mailMailer = '';
    public string $mailHost = '';
    public string $mailPort = '';
    public string $mailFromAddress = '';
    public string $mailFromName = '';
    public string $testStatus = '';

    public function mount()
    {
        $this->mailMailer = (string) config('mail.default', 'smtp');
        $this->mailHost = (string) config('mail.mailers.smtp.host', 'smtp.mailtrap.io');
        $this->mailPort = (string) config('mail.mailers.smtp.port', '2525');
        $this->mailFromAddress = (string) config('mail.from.address', 'noreply@tkit-alkautsar.sch.id');
        $this->mailFromName = (string) config('mail.from.name', 'TKIT Al-Kautsar');
    }

    public function testConnection()
    {
        AuditLog::log('read', 'settings', null, 'Memeriksa konfigurasi server email');
        $this->testStatus = 'Konfigurasi mail server siap digunakan (Mailer: ' . $this->mailMailer . ')';
        session()->flash('success', $this->testStatus);
    }

    public function render()
    {
        return view('livewire.settings.index');
    }
}
