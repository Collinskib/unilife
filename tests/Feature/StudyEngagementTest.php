<?php

namespace Tests\Feature;

use App\Models\StudyAnswer;
use App\Models\StudyGroup;
use App\Models\StudyQuestion;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudyEngagementTest extends TestCase
{
    use RefreshDatabase;

    private function university(): University
    {
        return University::create(['name' => 'Test University', 'short_name' => 'TU']);
    }

    public function test_group_can_be_created_with_cover_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $university = $this->university();

        $response = $this->actingAs($user)->post('/study/groups', [
            'name' => 'Calc Crew',
            'university_id' => $university->id,
            'cover_image' => UploadedFile::fake()->image('cover.jpg'),
        ]);

        $response->assertRedirect();
        $group = StudyGroup::first();
        $this->assertNotNull($group->cover_image);
        Storage::disk('public')->assertExists($group->cover_image);
    }

    public function test_question_can_be_liked_and_unliked(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $question = StudyQuestion::create([
            'user_id' => $other->id, 'title' => 'Q', 'body' => 'Body',
        ]);

        $this->actingAs($user)->post(route('study.questions.like', $question));
        $this->assertSame(1, $question->fresh()->like_count);

        $this->actingAs($user)->post(route('study.questions.like', $question));
        $this->assertSame(0, $question->fresh()->like_count);
    }

    public function test_only_creator_can_close_question_and_closed_blocks_answers(): void
    {
        $creator = User::factory()->create();
        $other = User::factory()->create();
        $question = StudyQuestion::create([
            'user_id' => $creator->id, 'title' => 'Q', 'body' => 'Body',
        ]);

        $this->actingAs($other)->post(route('study.questions.close', $question))->assertForbidden();

        $this->actingAs($creator)->post(route('study.questions.close', $question));
        $this->assertTrue($question->fresh()->isClosed());

        $this->actingAs($other)->post(route('study.answers.store', $question), ['body' => 'Answer'])->assertForbidden();

        $this->actingAs($creator)->post(route('study.questions.close', $question));
        $this->assertFalse($question->fresh()->isClosed());
    }

    public function test_answer_can_be_upvoted_and_unvoted(): void
    {
        $user = User::factory()->create();
        $author = User::factory()->create();
        $question = StudyQuestion::create(['user_id' => $author->id, 'title' => 'Q', 'body' => 'Body']);
        $answer = StudyAnswer::create(['study_question_id' => $question->id, 'user_id' => $author->id, 'body' => 'A']);

        $this->actingAs($user)->post(route('study.answers.upvote', $answer));
        $this->assertSame(1, $answer->fresh()->upvote_count);

        $this->actingAs($user)->post(route('study.answers.upvote', $answer));
        $this->assertSame(0, $answer->fresh()->upvote_count);
    }

    public function test_api_group_create_question_flow_and_votes(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $groupRes = $this->postJson('/api/study-groups', [
            'name' => 'API Group',
            'cover_image' => UploadedFile::fake()->image('cover.png'),
        ]);
        $groupRes->assertCreated()->assertJsonPath('name', 'API Group');
        $this->assertNotNull($groupRes->json('cover'));

        $qRes = $this->postJson('/api/study/questions', ['title' => 'Help', 'body' => 'Details']);
        $qRes->assertCreated();
        $qid = $qRes->json('question.id');

        $show = $this->getJson("/api/study/questions/{$qid}");
        $show->assertOk()->assertJsonPath('question.title', 'Help');

        $this->postJson("/api/study/questions/{$qid}/like")->assertJson(['liked' => true, 'likes_count' => 1]);

        $aRes = $this->postJson("/api/study/questions/{$qid}/answers", ['body' => 'Try this']);
        $aid = $aRes->json('answer.id');
        $this->postJson("/api/study/answers/{$aid}/upvote")->assertJson(['upvoted' => true, 'upvotes_count' => 1]);

        // creator can close; others cannot
        $other = User::factory()->create();
        Sanctum::actingAs($other);
        $this->postJson("/api/study/questions/{$qid}/close")->assertForbidden();

        Sanctum::actingAs($user);
        $this->postJson("/api/study/questions/{$qid}/close")->assertJson(['closed' => true]);
        $this->postJson("/api/study/questions/{$qid}/answers", ['body' => 'Late'])->assertForbidden();
    }
}
