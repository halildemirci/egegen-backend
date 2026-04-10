<?php

namespace App\Console\Commands;

use App\Actions\Auth\IssueAdminApiTokenAction;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('admin:token {email : The admin e-mail address} {name=frontend : A human friendly token name} {--days= : Token lifetime in days}')]
#[Description('Generate a hashed admin API token')]
class GenerateAdminApiToken extends Command
{
    public function __construct(protected IssueAdminApiTokenAction $issueAdminApiTokenAction)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->where('is_admin', true)->first();

        if ($user === null) {
            $this->components->error('Admin user not found.');

            return self::FAILURE;
        }

        $token = $this->issueAdminApiTokenAction->handle(
            $user,
            (string) $this->argument('name'),
            $this->option('days') !== null ? (int) $this->option('days') : null,
        );

        $this->components->info('Store this token now. It will not be shown again.');
        $this->line($token['plain_text_token']);

        return self::SUCCESS;
    }
}
