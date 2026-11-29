<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesData;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase, MakesData;

    private function search(User $viewer, string $term)
    {
        return $this->actingAs($viewer, 'sanctum')->getJson('/api/posts?' . http_build_query(['search' => $term]));
    }

    public function test_search_matches_words_and_treats_wildcards_as_plain_characters(): void
    {
        $author = $this->makeUser();
        $viewer = $this->makeUser();
        $category = $this->makeCategory();

        $this->makePost($author, $category, ['title' => 'Bicycle for sale']);
        $this->makePost($author, $category, ['title' => 'Lost keys near library']);
        $this->makePost($author, $category, ['title' => 'file_name tips']);
        $this->makePost($author, $category, ['title' => 'fileXname tips']);

        $this->search($viewer, 'bicycle')->assertOk()->assertJsonCount(1, 'data');
        $this->search($viewer, 'bicycle sale')->assertOk()->assertJsonCount(1, 'data'); // all words must match
        $this->search($viewer, 'bicycle keys')->assertOk()->assertJsonCount(0, 'data'); // words from different posts
        $this->search($viewer, '%')->assertOk()->assertJsonCount(0, 'data');            // must not match everything
        $this->search($viewer, "' OR 1=1 --")->assertOk()->assertJsonCount(0, 'data');  // injection string is harmless
        $this->search($viewer, 'file_name')->assertOk()->assertJsonCount(1, 'data');    // "_" is a plain character
    }

    public function test_invalid_search_input_is_rejected(): void
    {
        $viewer = $this->makeUser();

        $this->search($viewer, str_repeat('a', 101))->assertUnprocessable();
        $this->actingAs($viewer, 'sanctum')->getJson('/api/posts?search[]=x')->assertUnprocessable();
    }

    public function test_search_requires_login(): void
    {
        $this->getJson('/api/posts?search=bike')->assertUnauthorized();
    }
}