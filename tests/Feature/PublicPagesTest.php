<?php

use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the privacy notice is linked from registration, tracker entry and the footers (AC-F14-02)', function () {
    $this->get(route('privacy'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('privacy'));

    foreach (['pages/auth/register.tsx', 'pages/tracker/entry.tsx', 'pages/welcome.tsx', 'layouts/public-layout.tsx', 'pages/teams/create.tsx'] as $file) {
        expect(file_get_contents(resource_path("js/{$file}")))->toContain('privacy()');
    }
});

test('the demo panel is absent unless demo mode is on (AC-F14-03)', function () {
    config(['terumbu.demo' => false]);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('demo', null));
    $this->get(route('login'))->assertInertia(fn (Assert $page) => $page->where('demo', null));
});

test('in demo mode the panel lists demo logins and tracker codes on landing and login (PUB-006)', function () {
    config(['terumbu.demo' => true, 'terumbu.demo_password' => 'coba-demo']);
    $owner = User::factory()->withStudio()->create(['email' => 'sri@ruanglapang.test']);
    $owner->currentTeam->update(['is_demo' => true]);
    $client = Client::factory()->create(['team_id' => $owner->currentTeam->id, 'whatsapp_number' => '+6281234567890']);
    $project = Project::factory()->forStudio($owner->currentTeam)->create(['client_id' => $client->id]);
    User::factory()->withStudio()->create(['email' => 'bukan-demo@studio.test']);

    foreach (['home', 'login'] as $route) {
        $this->get(route($route))->assertInertia(fn (Assert $page) => $page
            ->where('demo.password', 'coba-demo')
            ->where('demo.accounts.0.email', 'sri@ruanglapang.test')
            ->has('demo.accounts', 1)
            ->where('demo.projects.0.code', $project->code)
            ->where('demo.projects.0.whatsapp', '+62 812-3456-7890'));
    }

    $this->get(route('privacy'))->assertInertia(fn (Assert $page) => $page->where('demo', null));
});

test('public pages carry a description and Open Graph tags (PUB-009)', function () {
    $html = $this->get(route('home'))->getContent();

    expect($html)->toContain('<meta name="description"')
        ->toContain('property="og:title"')
        ->toContain('property="og:image"');
});
