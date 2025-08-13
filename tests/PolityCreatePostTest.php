<?php

namespace Tests\Feature\Controller\Polity;

use App\Models\Polity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Auth;

class PolityCreatePostTest extends TestCase
{
    use RefreshDatabase;

    public function testAnonymousUserIsRedirectedToLogin(): void
    {
        $response = $this->post('/polity/create', ['name' => 'Test Council']);
        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    public function testAuthenticatedUserHasTwoFactorEnrollmentEnforced(): void
    {
        $this->twoFactorEnforcedEnrolmentTest(url: '/polity/create', method: 'post');
    }

    public function testNormalUserIsUnauthorised(): void
    {
        $this->be(User::find(2));
        $response = $this->post('/polity/create', ['name' => 'Test Council']);
        $response->assertStatus(403);
    }

    public function testValidationRequiredField(): void
    {
        $this->be(User::find(1));
        Auth::user()->setCurrentLocalParty(1);
        $response = $this->followingRedirects()->post('/polity/create', ['name' => '']);
        $response->assertStatus(200);
        $response->assertSee('You must enter a name. Please try again');
    }

    public function testValidationInvalidCharacters(): void
    {
        $this->be(User::find(1));
        Auth::user()->setCurrentLocalParty(1);
        $response = $this->followingRedirects()->post('/polity/create', ['name' => 'Test123 Council']);
        $response->assertStatus(200);
        $response->assertSee('The name entered contains invalid characters. Only letters, hyphens and apostrophes are allowed. Please check the name and try again.');
    }

    public function testValidationDisallowedWords(): void
    {
        $this->be(User::find(1));
        Auth::user()->setCurrentLocalParty(1);
        $response = $this->followingRedirects()->post('/polity/create', ['name' => 'Test Town Council']);
        $response->assertStatus(200);
        $response->assertSee('The polity you create must be a city, district, borough or unitary council that maintains and and provides an electoral register. DO NOT create a polity that is a county, parish, or town council, the UK parliament, a devolved assembly or mayoralty.');
    }

    public function testValidationEndWithCouncil(): void
    {
        $this->be(User::find(1));
        Auth::user()->setCurrentLocalParty(1);
        $response = $this->followingRedirects()->post('/polity/create', ['name' => 'Test City']);
        $response->assertStatus(200);
        $response->assertSee('The polity name must end in \'Council\'');
    }

    public function testValidationDuplicateName(): void
    {
        Polity::create(['name' => 'Test City Council', 'polity_boundary_id' => 4]);
        $this->be(User::find(1));
        Auth::user()->setCurrentLocalParty(1);
        $response = $this->followingRedirects()->post('/polity/create', ['name' => 'Test City Council']);
        $response->assertStatus(200);
        $response->assertSee('\'Test City Council\' already exists in the database. Please check the name and try again.');
    }

    public function testValidationFirstWordMatch(): void
    {
        Polity::create(['name' => 'Leicester City Council', 'polity_boundary_id' => 4]);
        $this->be(User::find(1));
        Auth::user()->setCurrentLocalParty(1);
        $response = $this->followingRedirects()->post('/polity/create', ['name' => 'Leicester District Council']);
        $response->assertStatus(200);
        $response->assertSee('Leicester already exists in the database. Please check the name and try again.');
    }

    public function testSuccessfulCreate(): void
    {
        $this->be(User::find(1));
        Auth::user()->setCurrentLocalParty(1);
        $response = $this->followingRedirects()->post('/polity/create', ['name' => 'Birmingham City Council']);
        $response->assertStatus(200);
        $response->assertSee('/polity');
        $response->assertSee('Birmingham City Council created successfully.');
        $response->assertSee('All Polities');

        $this->assertDatabaseHas('polities', [
            'name' => 'Birmingham City Council',
            'polity_boundary_id' => 4
        ]);
    }

    public function testNameFormattingOnCreate(): void
    {
        $this->be(User::find(1));
        Auth::user()->setCurrentLocalParty(1);
        $response = $this->followingRedirects()->post('/polity/create', ['name' => 'birmingham city COUNCIL']);
        $response->assertStatus(200);
        $response->assertSee('/polity');
        $response->assertSee('Birmingham City Council created successfully.');
        $response->assertSee('All Polities');

        $this->assertDatabaseHas('polities', [
            'name' => 'Birmingham City Council',
            'polity_boundary_id' => 4
        ]);
    }
}
