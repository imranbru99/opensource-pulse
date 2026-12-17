<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use App\Models\AuditLog;
use App\Models\Setting;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class SettingsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Platform Settings';

    protected static ?string $title = 'Platform Settings';

    protected static ?string $slug = 'settings';

    protected static ?int $navigationSort = 11;

    protected string $view = 'filament.admin.pages.settings';

    public int $backfillMonths = 24;

    public int $hotHours = 6;

    public int $warmHours = 24;

    public int $coldHours = 168;

    public bool $aiEnabled = false;

    public string $aiProvider = 'null';

    public float $aiMonthlyBudgetUsd = 10.0;

    public function mount(): void
    {
        $this->backfillMonths = (int) Setting::getValue('sync', 'backfill_months', config('pulse.sync.backfill_months', 24));
        $this->hotHours = (int) Setting::getValue('sync', 'hot_interval_hours', config('pulse.sync.hot_interval_hours', 6));
        $this->warmHours = (int) Setting::getValue('sync', 'warm_interval_hours', config('pulse.sync.warm_interval_hours', 24));
        $this->coldHours = (int) Setting::getValue('sync', 'cold_interval_hours', config('pulse.sync.cold_interval_hours', 168));
        $this->aiEnabled = (bool) Setting::getValue('ai', 'enabled', config('pulse.ai.enabled', false));
        $this->aiProvider = (string) Setting::getValue('ai', 'provider', config('pulse.ai.provider', 'null'));
        $this->aiMonthlyBudgetUsd = (float) Setting::getValue('ai', 'monthly_budget_usd', config('pulse.ai.monthly_budget_usd', 10.0));
    }

    public function save(): void
    {
        $this->validate([
            'backfillMonths' => ['required', 'integer', 'min:3', 'max:60'],
            'hotHours' => ['required', 'integer', 'min:1', 'max:48'],
            'warmHours' => ['required', 'integer', 'min:6', 'max:168'],
            'coldHours' => ['required', 'integer', 'min:24', 'max:720'],
            'aiProvider' => ['required', 'in:null,openai,gemini'],
            'aiMonthlyBudgetUsd' => ['required', 'numeric', 'min:0', 'max:5000'],
        ]);

        Setting::setValue('sync', 'backfill_months', $this->backfillMonths);
        Setting::setValue('sync', 'hot_interval_hours', $this->hotHours);
        Setting::setValue('sync', 'warm_interval_hours', $this->warmHours);
        Setting::setValue('sync', 'cold_interval_hours', $this->coldHours);
        Setting::setValue('ai', 'enabled', $this->aiEnabled);
        Setting::setValue('ai', 'provider', $this->aiProvider);
        Setting::setValue('ai', 'monthly_budget_usd', $this->aiMonthlyBudgetUsd);

        AuditLog::record('settings.updated', new: [
            'backfill_months' => $this->backfillMonths,
            'ai_enabled' => $this->aiEnabled,
            'ai_provider' => $this->aiProvider,
        ]);

        Notification::make()->title('Platform settings saved.')->success()->send();
    }
}
