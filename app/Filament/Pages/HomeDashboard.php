<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard;

// shared by the requester and agent panels
// each panel's widgets are given in its provider
class HomeDashboard extends Dashboard
{
    protected static bool $shouldRegisterNavigation = false;
    public function getHeading(): string
    {
        return 'Welcome, ' . auth()->user()->name;
    }

    public function getSubheading(): ?string
    {
        return "Here is an overview of requests you're involved in.";
    }
}
