<?php

namespace App\Http\Controllers;

use App\Models\StudyGroup;
use App\Models\StudyQuestion;
use App\Models\University;
use App\Notifications\UniLifeNotification;
use Illuminate\Http\Request;

class StudyController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $tab = $request->query('tab', 'groups');
        $search = $request->query('q');
        $course = $request->query('course');
        $scope = $request->query('scope', 'campus');

        $groupsQuery = StudyGroup::with(['university', 'creator'])->withCount('members')->where('is_public', true);
        if ($scope === 'campus' && $user->university_id) { $groupsQuery->where('university_id', $user->university_id); }
        if ($search) { $groupsQuery->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%")); }
        if ($course) { $groupsQuery->where('course', 'like', "%{$course}%"); }
        $groups = $groupsQuery->orderByDesc('members_count')->paginate(9, ['*'], 'groups_page')->withQueryString();

        $questionsQuery = StudyQuestion::with('author.university')->withCount('answers')->latest();
        if ($search) { $questionsQuery->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('body', 'like', "%{$search}%")); }
        if ($course) { $questionsQuery->where('course', 'like', "%{$course}%"); }
        $questions = $questionsQuery->paginate(10, ['*'], 'questions_page')->withQueryString();

        $myGroups = $user->studyGroups()->withCount('members')->get();
        $myGroupIds = $myGroups->pluck('id')->flip();
        $myQuestions = StudyQuestion::where('user_id', $user->id)->withCount('answers')->latest()->limit(10)->get();

        // Study partners: same course, same university
        $partners = \App\Models\User::with('university')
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
            'course' => 'nullable|string|max:120',
            'subject' => 'nullable|string|max:120',
            'university_id' => 'required|exists:universities,id',
            'is_public' => 'nullable|boolean',
        ]);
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
        $question->load(['author.university', 'answers.author.university']);
        return view('study.question', ['question' => $question]);
    }

    public function storeAnswer(Request $request, StudyQuestion $question)
    {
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
}
