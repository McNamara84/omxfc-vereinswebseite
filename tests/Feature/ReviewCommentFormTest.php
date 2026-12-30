<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use App\Models\ReviewComment;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\DomCrawler\Crawler;
use Tests\Concerns\CreatesUserWithRole;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(CreatesUserWithRole::class, RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    $this->book = Book::create(['roman_number' => 1, 'title' => 'Roman1', 'author' => 'Foo']);
    $user = $this->actingMember('Admin');
    foreach ([1, 2, 3] as $number) {
        $review = Review::create(['team_id' => Team::membersTeam()->id, 'user_id' => User::factory()->create()->id, 'book_id' => $this->book->id, 'title' => 'Rezension '.$number, 'content' => str_repeat('B', 140)]);
        ReviewComment::create(['review_id' => $review->id, 'user_id' => $user->id, 'content' => 'Eigener Kommentar '.$number]);
    }
    $this->actingAs($user);
});

test('review page has unique ids and a label for every comment field', function (): void {
    $page = new Crawler($this->get(route('reviews.show', $this->book))->assertOk()->getContent());
    $ids = $page->filter('[id]')->extract(['id']);
    $fields = $page->filter('textarea[name="content"]');
    expect(array_values(array_diff_assoc($ids, array_unique($ids))))->toBe([])
        ->and($fields)->toHaveCount(9);
    $fields->each(function (Crawler $field) use ($page): void {
        $label = $page->filter('label[for="'.$field->attr('id').'"]');
        expect($label)->toHaveCount(1)->and($label->text())->toContain('Kommentar');
    });
});

test('blank comment marks only the submitted field', function (string $method, string $prefix): void {
    $comment = ReviewComment::where('content', 'Eigener Kommentar 2')->firstOrFail();
    [$url, $id, $data] = match ($prefix) {
        'comment-content-' => [route('reviews.comments.store', $comment->review), $prefix.$comment->review_id, []],
        'reply-content-' => [route('reviews.comments.store', $comment->review), $prefix.$comment->id, ['parent_id' => $comment->id]],
        'edit-content-' => [route('reviews.comments.update', $comment), $prefix.$comment->id, []],
    };
    $response = $this->from(route('reviews.show', $this->book))->followingRedirects()
        ->{$method}($url, ['content' => '   ', 'comment_form' => $id, ...$data]);
    $page = new Crawler($response->assertOk()->getContent());
    $messages = array_filter($page->filter('[id$="-error"]')->each(fn (Crawler $error): string => trim($error->text())));
    expect($page->filter('textarea[aria-invalid="true"]')->extract(['id']))->toBe([$id])
        ->and($page->filter('textarea[autofocus]')->extract(['id']))->toBe([$id])
        ->and($messages)->toHaveCount(1)
        ->and(trim($page->filter('#'.$id.'-error')->text()))->toBe(reset($messages));
    foreach (ReviewComment::all() as $other) {
        $editId = 'edit-content-'.$other->id;
        if ($editId !== $id) {
            expect(trim($page->filter('#'.$editId)->text()))->toBe($other->content);
        }
    }
})->with([
    'comment' => ['post', 'comment-content-'],
    'reply' => ['post', 'reply-content-'],
    'edit' => ['put', 'edit-content-'],
]);

test('comment fields submit their own id', function (): void {
    $page = new Crawler($this->get(route('reviews.show', $this->book))->getContent());
    $page->filter('textarea[name="content"]')->each(function (Crawler $field): void {
        $form = $field->closest('form');
        expect($form?->filter('input[name="comment_form"]')->attr('value'))->toBe($field->attr('id'));
    });
});

test('failed edit keeps the edit form open', function (): void {
    $comment = ReviewComment::where('content', 'Eigener Kommentar 2')->firstOrFail();
    $response = $this->from(route('reviews.show', $this->book))->followingRedirects()
        ->put(route('reviews.comments.update', $comment), ['content' => '   ', 'comment_form' => 'edit-content-'.$comment->id]);
    $open = (new Crawler($response->getContent()))->filter('[x-data*="editing: true"]');
    expect($open)->toHaveCount(1)
        ->and($open->filter('#edit-content-'.$comment->id))->toHaveCount(1);
});
