<?php

namespace App\Filament\Auth;

use Filament\Actions\Action;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;

class RequesterLogin extends Login
{
    public function getHeading(): string|Htmlable|null
    {
        return 'Requester sign in';
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Actions::make([
                    Action::make('requesterPortal')
                        ->label('Requester')
                        ->icon(Heroicon::User)
                        ->color('success')
                        ->url('/requester/login'),
                    Action::make('agentPortal')
                        ->label('Agent')
                        ->icon(Heroicon::Wrench)
                        ->color('gray')
                        ->outlined()
                        ->url('/agent/login'),
                ])->fullWidth(),

                // from parent
                RenderHook::make(PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE),
                $this->getFormContentComponent(),
                $this->getMultiFactorChallengeFormContentComponent(),
                RenderHook::make(PanelsRenderHook::AUTH_LOGIN_FORM_AFTER),
            ]);
    }

    public function authenticate(): ?LoginResponse
    {
        //prevents automatic redirecting to a stale link
        session()->forget('url.intended');

        return parent::authenticate();
    }

    protected function getAuthenticateFormAction(): Action
    {
        return parent::getAuthenticateFormAction()->color('success');
    }
}
