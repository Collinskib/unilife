<?php

namespace App\Http\Controllers;

use App\Models\StudyAnswer;
use App\Models\StudyGroup;
use App\Models\StudyQuestion;
use App\Models\University;
use App\Models\User;
use App\Notifications\UniLifeNotification;
use App\Support\ImageUploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudyController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $tab = $request->query('tab', 'groups');
        $search = $request->query('q');
        $course = $request->query('course');
        $scope = $request->query('scope', 'campus');

        $groupsQuery = StudyGroup::with(['university', 'creator'])
            ->withCount('members')
            ->with(['members' => fn ($q) => $q->where('users.id', $user->id)])
            ->where('is_public', true);
        if ($scope === 'campus' && $user->university_id) {
            $groupsQuery->where('university_id', $user->university_id);
        }
        if ($search) {
            $groupsQuery->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%"));
        }
        if ($course) {
            $groupsQuery->where('course', 'like', "%{$course}%");
        }
        $groups = $groupsQuery->orderByDesc('members_count')->paginate(9, ['*'], 'groups_page')->withQueryString();

        $questionsQuery = StudyQuestion::with('author.university')->withCount('answers')->latest();
        if ($search) {
            $questionsQuery->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('body', 'like', "%{$search}%"));
        }
        if ($course) {
            $questionsQuery->where('course', 'like', "%{$course}%");
        }
        $questions = $questionsQuery->paginate(10, ['*'], 'questions_page')->withQueryString();

        $myGroups = $user->studyGroups()->withCount('members')->get();
        $myGroupIds = $myGroups->pluck('id')->flip();
        $myQuestions = StudyQuestion::where('user_id', $user->id)->withCount('answers')->latest()->limit(10)->get();

        // Study partners: same course, same university
        $partners = User::with('university')
            ->where('id', '!=', $user->id)
            ->when($user->university_id, fn ($q) => $q->where('university_id', $user->university_id))
            ->when($user->course, fn ($q) => $q->where('course', $user->course))
            ->limit(6)->get();

        return view('study.index', [
            'tab' => $tab, 'groups' => $groups, 'questions' => $questions,
            'myGroups' => $myGroups, 'myGroupIds' => $myGroupIds,
            'myQuestions' => $myQuestions, 'partners' => $partners,
            'universities' => University::orderBy('name')->get(),
            'filters' => compact('search', 'course', 'scope'),
        ]);
    }

    public function storeGroup(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:2000',
            'cover_image' => 'nullable|image|max:8192',
            'course' => 'nullable|string|max:120',
            'subject' => 'nullable|string|max:120',
            'university_id' => 'required|exists:universities,id',
            'is_public' => 'nullable|boolean',
            'next_meeting_at' => 'nullable|date',
        ]);
        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = ImageUploads::normalizeAndCompress($request->file('cover_image'))->store('study-groups', 'public');
        }
        $data['created_by'] = $request->user()->id;
        $data['is_public'] = $request->boolean('is_public', true);
        $group = StudyGroup::create($data);
        $group->members()->attach($request->user()->id, ['role' => 'admin']);

        return back()->with('status', 'Study group created!');
    }

    public function join(StudyGroup $group)
    {
        $user = auth()->user();
        abort_unless($group->is_public || $group->members()->where('users.id', $user->id)->exists(), 403);
        $group->members()->syncWithoutDetaching([$user->id => ['role' => 'member']]);

        return back()->with('status', "You joined {$group->name}.");
    }

    public function leave(StudyGroup $group)
    {
        auth()->user() && $group->members()->detach(auth()->id());

        return back();
    }

    public function updateMeetingTime(Request $request, StudyGroup $group)
    {
        $user = $request->user();
        abort_unless($group->created_by === $user->id || $group->members()->wherePivot('role', 'admin')->where('users.id', $user->id)->exists(), 403);

        $data = $request->validate([
            'next_meeting_at' => 'nullable|date',
        ]);

        $group->update(['next_meeting_at' => $data['next_meeting_at'] ?? null]);

        return back()->with('status', 'Meeting time updated!');
    }

    public function storeQuestion(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:160',
            'body' => 'required|string|max:4000',
            'course' => 'nullable|string|max:120',
            'subject' => 'nullable|string|max:120',
        ]);
        $q = StudyQuestion::create(array_merge($data, ['user_id' => $request->user()->id]));

        return redirect()->route('study.questions.show', $q)->with('status', 'Question posted!');
    }

    public function showQuestion(StudyQuestion $question)
    {
        $question->load(['author.university', 'answers.author.university', 'answers.votes', 'likes']);

        return view('study.question', ['question' => $question]);
    }

    public function storeAnswer(Request $request, StudyQuestion $question)
    {
        abort_if($question->isClosed(), 403, 'This question is closed.');
        $data = $request->validate(['body' => 'required|string|max:4000']);
        $question->answers()->create(array_merge($data, ['user_id' => $request->user()->id]));
        if ($question->user_id !== $request->user()->id) {
            $question->author->notify(new UniLifeNotification(
                'New answer', "{$request->user()->name} answered: {$question->title}",
                route('study.questions.show', $question), 'book'
            ));
        }

        return back();
    }

    public function toggleLike(Request $request, StudyQuestion $question)
    {
        $user = $request->user();
        $liked = $question->likes()->where('users.id', $user->id)->exists();
        $liked ? $question->likes()->detach($user->id) : $question->likes()->attach($user->id);
        $question->update(['like_count' => $question->likes()->count()]);

        return back();
    }

    public function toggleClose(Request $request, StudyQuestion $question)
    {
        abort_unless($question->user_id === $request->user()->id, 403);
        $question->update(['closed_at' => $question->isClosed() ? null : now()]);

        return back();
    }

    public function toggleUpvote(Request $request, StudyAnswer $answer)
    {
        return $this->toggleVote($request, $answer, 1);
    }

    public function toggleDownvote(Request $request, StudyAnswer $answer)
    {
        return $this->toggleVote($request, $answer, -1);
    }

    private function toggleVote(Request $request, StudyAnswer $answer, int $direction)
    {
        $user = $request->user();
        $existing = DB::table('study_answer_votes')
            ->where(['study_answer_id' => $answer->id, 'user_id' => $user->id])->first();

        if ($existing) {
            (int) $existing->direction === $direction
                ? DB::table('study_answer_votes')->where('id', $existing->id)->delete()
                : DB::table('study_answer_votes')->where('id', $existing->id)->update(['direction' => $direction]);
        } else {
            DB::table('study_answer_votes')->insert([
                'study_answer_id' => $answer->id, 'user_id' => $user->id,
                'direction' => $direction, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $answer->update([
            'upvote_count' => DB::table('study_answer_votes')->where(['study_answer_id' => $answer->id, 'direction' => 1])->count(),
            'downvote_count' => DB::table('study_answer_votes')->where(['study_answer_id' => $answer->id, 'direction' => -1])->count(),
        ]);

        return back();
    }
}
