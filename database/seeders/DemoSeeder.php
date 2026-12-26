<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Listing;
use App\Models\StudyGroup;
use App\Models\StudyQuestion;
use App\Models\University;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $uon = University::where('short_name', 'UoN')->first();
        $ku = University::where('short_name', 'KU')->first();
        $jkuat = University::where('short_name', 'JKUAT')->first();
        $mmust = University::where('short_name', 'MMUST')->first();

        $admin = User::firstOrCreate(['email' => 'admin@unilife.app'], [
            'name' => 'UniLife Admin', 'username' => 'admin',
            'password' => Hash::make('Admin@UniLife2026'), 'role' => 'admin',
            'university_id' => $uon->id, 'is_verified' => true,
            'email_verified_at' => now(),
        ]);

        $students = [
            ['Wanjiku Mwangi', 'wanjiku', 'wanjiku@uni.test', $uon->id, 'BSc Computer Science', 2, 'Loves hackathons and good coffee.'],
            ['Brian Otieno', 'briano', 'brian@uni.test', $uon->id, 'BCom Finance', 3, 'Plays football and explores Kenyan towns.'],
            ['Grace Wambui', 'gracew', 'grace@uni.test', $ku->id, 'BA Business Management', 3, 'Looking for a study partner!'],
            ['Kevin Kiprop', 'kevk', 'kevin@uni.test', $jkuat->id, 'BSc Civil Engineering', 1, 'Never misses a football match.'],
            ['Faith Achieng', 'faitha', 'faith@uni.test', $uon->id, 'LLB Law', 4, 'Debate club president.'],
            ['Dennis Mutua', 'dennism', 'dennis@uni.test', $ku->id, 'BEd Science', 2, 'Math is life.'],
            ['Aisha Hassan', 'aishah', 'aisha@uni.test', $jkuat->id, 'BSc Nursing', 2, 'Foodie and photographer.'],
            ['Collins Kibowen', 'collins', 'collins@uni.test', $uon->id, 'BSc Computer Science', 3, 'Building UniLife.'],
        ];

        User::firstOrCreate(['email' => 'qa@uni.test'], [
            'name' => 'UniLife QA', 'username' => 'unilifeqa',
            'password' => Hash::make('UniLifeQa@2026'),
            'university_id' => $uon->id,
            'campus_id' => University::find($uon->id)->campuses()->first()?->id,
            'county_id' => $uon->county_id,
            'course' => 'BSc Computer Science', 'year_of_study' => 3,
            'gender' => 'prefer not to say', 'fun_fact' => 'Synthetic automated QA account.',
            'is_verified' => true,
            'email_verified_at' => now(),
        ]);

        $users = [];
        foreach ($students as [$name, $uname, $email, $uid, $course, $yr, $fun]) {
            $users[] = User::firstOrCreate(['email' => $email], [
                'name' => $name, 'username' => $uname,
                'password' => Hash::make('password'),
                'university_id' => $uid,
                'campus_id' => University::find($uid)->campuses()->first()?->id,
                'county_id' => University::find($uid)->county_id,
                'course' => $course, 'year_of_study' => $yr,
                'gender' => 'prefer not to say', 'fun_fact' => $fun,
                'is_verified' => true,
                'email_verified_at' => now(),
            ]);
        }

        // follows
        foreach ([[0, 7], [0, 1], [1, 7], [1, 0], [2, 7], [3, 7], [4, 0], [5, 3], [6, 7], [7, 0], [7, 2]] as [$a,$b]) {
            DB::table('follows')->insertOrIgnore(['follower_id' => $users[$a]->id, 'followed_id' => $users[$b]->id, 'created_at' => now(), 'updated_at' => now()]);
        }

        $events = [
            ['Campus Open Mic', 'Live music, poetry and comedy night. Bring your talent or just come vibe!', 'Parties & Entertainment', 'Student Centre', 2, $uon->id, $users[0]->id, 0],
            ['Intercampus Football Tournament', 'UoN vs KU vs JKUAT annual football clash. Come support your team!', 'Sports & Games', 'UoN Main Grounds', 3, $uon->id, $users[3]->id, 0],
            ['Tech Career Fair 2026', 'Meet recruiters from top Kenyan tech companies and startups. CV reviews on site.', 'Career & Networking', 'Main Hall', 5, $uon->id, $users[4]->id, 0],
            ['MMUST Tamasha Cultural Festival', 'Celebrating cultural heritage — music, dance, food and fashion from across Kenya.', 'Cultural Festivals', 'MMUST Main Campus', 4, $mmust->id, $users[2]->id, 0],
            ['Startup Weekend Nairobi', '54 hours to build a startup with fellow students. Mentors and prizes included.', 'Business & Innovation', 'Innovation Hub', 6, $uon->id, $users[7]->id, 0],
            ['Bible Study & Worship Evening', 'Weekly Christian union fellowship. All welcome.', 'Religious Activities', 'Chapel Hall', 1, $ku->id, $users[2]->id, 0],
            ['Naivasha Road Trip', 'Weekend getaway — Hell\'s Gate hiking and boat ride. Limited seats!', 'Trips & Adventures', 'Departure: Main Gate', 9, $uon->id, $users[1]->id, 1],
        ];
        $covers = [
            'Campus Open Mic' => 'images/events/open-mic.jpg',
            'Intercampus Football Tournament' => 'images/events/football.jpg',
            'Tech Career Fair 2026' => 'images/events/career-fair.jpg',
            'MMUST Tamasha Cultural Festival' => 'images/events/tamasha.jpg',
            'Startup Weekend Nairobi' => 'images/events/startup.jpg',
            'Bible Study & Worship Evening' => 'images/events/worship.jpg',
            'Naivasha Road Trip' => 'images/events/naivasha.jpg',
        ];
        foreach ($events as [$title, $desc, $cat, $venue, $days, $uid, $oid, $paid]) {
            $e = Event::firstOrCreate(['title' => $title], [
                'user_id' => $oid, 'university_id' => $uid, 'description' => $desc,
                'category' => $cat, 'venue' => $venue, 'location' => 'Main campus',
                'starts_at' => now()->addDays($days)->setTime(14, 0),
                'is_paid' => (bool) $paid, 'price' => $paid ? 500 : null,
                'status' => 'active',
            ]);
            if (! $e->cover_image && isset($covers[$title])) {
                $e->update(['cover_image' => $covers[$title]]);
            }
            foreach (array_slice($users, 0, rand(2, 5)) as $u) {
                DB::table('event_user')->insertOrIgnore(['event_id' => $e->id, 'user_id' => $u->id, 'type' => 'going', 'created_at' => now(), 'updated_at' => now()]);
            }
            DB::table('event_user')->insertOrIgnore(['event_id' => $e->id, 'user_id' => $users[7]->id, 'type' => 'interested', 'created_at' => now(), 'updated_at' => now()]);
        }

        $seedImage = fn (string $name) => ['images' => ["images/listings/{$name}.jpg"]];
        $products = [
            ['Used textbooks — Economics set', 'Microeconomics, Statistics for Business, Principles of Management. Good condition, minimal highlighting.', 800, 'Books', 'used', $uon->id, $users[0]->id, 'books'],
            ['Desk lamp', 'Adjustable LED desk lamp, perfect for late-night study. Barely used.', 650, 'Furniture', 'used', $uon->id, $users[1]->id, 'lamp'],
            ['Scientific calculator fx-991', 'Casio fx-991ES Plus, works perfectly. Selling because I graduated.', 1200, 'Electronics', 'used', $jkuat->id, $users[3]->id, 'calculator'],
            ['Handmade beaded handbags', 'Custom Maasai beadwork bags. Made to order, any colors.', 1500, 'Fashion', 'new', $ku->id, $users[2]->id, 'handbag'],
            ['Samosa Tuesdays', 'Fresh samosas every Tuesday — beef, chicken or veggie. Delivery around campus.', 50, 'Food', 'new', $uon->id, $users[6]->id, 'food'],
            ['HP laptop i5 8GB/256GB', 'HP EliteBook, clean, battery 4hrs. Comes with charger and bag.', 28000, 'Electronics', 'used', $uon->id, $users[7]->id, 'laptop'],
        ];
        $services = [
            ['Math & Statistics tutoring', 'Step-by-step tutoring for first and second year math, stats and economics. Online or at the library. First session free to meet.', 600, 'session', 'Tutoring & Lessons', $uon->id, $users[0]->id, 'books'],
            ['Phone & laptop screen repair', 'Cracked screens, batteries and charging ports fixed same day. Genuine parts, 3-month warranty.', 1500, 'fixed', 'Repairs & Maintenance', $uon->id, $users[1]->id, 'laptop'],
            ['Hair braiding & natural hair care', 'Box braids, knotless, twists and silk presses. House calls around hostels and apartments.', 800, 'session', 'Hair & Beauty', $ku->id, $users[5]->id, 'beauty'],
            ['Laundry & dry-cleaning pickup', 'Washed, ironed and delivered back to your hostel or apartment. Weekly plans available.', 300, 'fixed', 'Laundry', $uon->id, $users[6]->id, 'laundry'],
            ['Moving & errand runs', 'Help moving hostels, shops runs, printing, boarding pass printing — anything around campus.', 500, 'fixed', 'Moving & Delivery', $jkuat->id, $users[2]->id, 'food'],
        ];
        $housing = [
            ['Single room — Kilimani', 'Clean self-contained single room, 5 min walk to a matatu stage. Private bathroom, prepaid meter, 24/7 security.', 8000, 'month', 'Single room', $uon->id, $users[4]->id, 'bedroom'],
            ['Bed-sitter near Kahawa West', 'Furnished bed-sitter with kitchenette and bathroom. Water included, ample parking. Perfect for couples or one student.', 12000, 'month', 'Bed-sitter', $uon->id, $users[1]->id, 'apartment'],
            ['Shared room — 2 students only', 'One bedroom shared by two. Bills shared, fast WiFi, 10 min to campus gate. Female preferred.', 4500, 'month', 'Shared room', $ku->id, $users[5]->id, 'accommodation'],
            ['One bedroom apartment — South B', 'Self-contained one bedroom with balcony, fitted kitchen and borehole water. Suitable for 1–2 students.', 15000, 'month', 'One bedroom', $uon->id, $users[3]->id, 'apartment2'],
            ['Hostel bed space — near campus', 'Single bed space in a mixed hostel 5 min walk from gate. Shared kitchen, DSTV, backup generator.', 3000, 'month', 'Hostel bed space', $uon->id, $users[6]->id, 'laundry'],
        ];
        foreach ($products as [$t, $d, $p, $cat, $cond, $uid, $sid, $img]) {
            Listing::firstOrCreate(['title' => $t], [
                'user_id' => $sid, 'university_id' => $uid, 'description' => $d,
                'price' => $p, 'category' => $cat, 'condition' => $cond,
                'type' => 'product', 'price_unit' => null,
                ...$seedImage($img),
                'negotiable' => in_array($cat, ['Electronics', 'Furniture']),
                'pickup_location' => 'Campus main gate', 'status' => 'active',
            ]);
        }
        foreach ($services as [$t, $d, $p, $unit, $cat, $uid, $sid, $img]) {
            Listing::firstOrCreate(['title' => $t], [
                'user_id' => $sid, 'university_id' => $uid, 'description' => $d,
                'price' => $p, 'category' => $cat, 'type' => 'service', 'price_unit' => $unit,
                ...$seedImage($img), 'pickup_location' => 'Campus main gate', 'status' => 'active',
            ]);
        }
        foreach ($housing as [$t, $d, $p, $unit, $cat, $uid, $sid, $img]) {
            Listing::firstOrCreate(['title' => $t], [
                'user_id' => $sid, 'university_id' => $uid, 'description' => $d,
                'price' => $p, 'category' => $cat, 'type' => 'housing', 'price_unit' => $unit,
                ...$seedImage($img),
                'negotiable' => in_array($cat, ['One bedroom', 'Bed-sitter', 'Whole house / apartment']),
                'pickup_location' => 'Off-campus', 'status' => 'active',
            ]);
        }

        $groups = [
            ['CS Year 2 Study Circle', 'Data structures, algorithms and DB revision group. Meets Tue/Thu evenings.', 'BSc Computer Science', $uon->id, $users[0]->id],
            ['BCom Finance Wizards', 'Corporate finance and accounting problem-solving sessions.', 'BCom Finance', $uon->id, $users[1]->id],
            ['Bar Prep Alliance', 'Contract law, torts and constitutional law discussions + past papers.', 'LLB Law', $uon->id, $users[4]->id],
            ['JKUAT Engineering Hub', 'Structures, thermo and design coursework help for engineering students.', 'BSc Civil Engineering', $jkuat->id, $users[3]->id],
        ];
        foreach ($groups as [$n, $d, $c, $uid, $oid]) {
            $g = StudyGroup::firstOrCreate(['name' => $n], [
                'description' => $d, 'course' => $c, 'university_id' => $uid,
                'is_public' => true, 'created_by' => $oid,
            ]);
            $g->members()->syncWithoutDetaching([$oid => ['role' => 'admin']]);
            foreach (array_slice($users, 1, rand(2, 4)) as $u) {
                $g->members()->syncWithoutDetaching([$u->id => ['role' => 'member']]);
            }
        }

        StudyQuestion::firstOrCreate(['title' => 'How do I approach dynamic programming problems?'], [
            'user_id' => $users[1]->id, 'course' => 'BSc Computer Science', 'subject' => 'Algorithms',
            'body' => 'I understand recursion but DP keeps tripping me up in CATs. What\'s the best way to build intuition?',
        ]);
        StudyQuestion::firstOrCreate(['title' => 'Anyone with notes for Financial Accounting II?'], [
            'user_id' => $users[2]->id, 'course' => 'BCom Finance', 'subject' => 'Accounting',
            'body' => 'Missed the last two weeks of lectures. Willing to trade my statistics notes.',
        ]);
        StudyQuestion::firstOrCreate(['title' => 'Best resources for Constitutional Law CAT prep?'], [
            'user_id' => $users[4]->id, 'course' => 'LLB Law', 'subject' => 'Constitutional Law',
            'body' => 'The CAT is next week. Any recommended summary notes or YouTube channels?',
        ]);
    }
}
