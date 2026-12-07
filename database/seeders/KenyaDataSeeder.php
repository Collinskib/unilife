<?php

namespace Database\Seeders;

use App\Models\Campus;
use App\Models\County;
use App\Models\Course;
use App\Models\University;
use Illuminate\Database\Seeder;

class KenyaDataSeeder extends Seeder
{
    public function run(): void
    {
        $counties = [
            'Mombasa', 'Kwale', 'Kilifi', 'Tana River', 'Lamu', 'Taita-Taveta', 'Garissa',
            'Wajir', 'Mandera', 'Marsabit', 'Isiolo', 'Meru', 'Tharaka-Nithi', 'Embu',
            'Kitui', 'Machakos', 'Makueni', 'Nyandarua', 'Nyeri', 'Kirinyaga', 'Murang\'a',
            'Kiambu', 'Turkana', 'West Pokot', 'Samburu', 'Trans-Nzoia', 'Uasin Gishu',
            'Elgeyo-Marakwet', 'Nandi', 'Baringo', 'Laikipia', 'Nakuru', 'Narok',
            'Kajiado', 'Kericho', 'Bomet', 'Kakamega', 'Vihiga', 'Bungoma', 'Busia',
            'Siaya', 'Kisumu', 'Homa Bay', 'Migori', 'Kisii', 'Nyamira', 'Nairobi',
        ];
        foreach ($counties as $i => $name) {
            County::firstOrCreate(['name' => $name], ['code' => $i + 1]);
        }
        $cid = fn ($n) => County::where('name', $n)->value('id');

        $universities = [
            ['University of Nairobi', 'UoN', 'Nairobi', ['Main Campus', 'Kikuyu Campus', 'Kenya Science Campus', 'Chiromo', 'Upper Kabete']],
            ['Kenyatta University', 'KU', 'Nairobi', ['Main Campus (Kahawa)', 'City Campus', 'Parklands']],
            ['Jomo Kenyatta University of Agriculture and Technology', 'JKUAT', 'Kiambu', ['Main Campus Juja', 'CBD Campus', 'Westlands']],
            ['Strathmore University', 'Strathmore', 'Nairobi', ['Main Campus (Madaraka)']],
            ['United States International University-Africa', 'USIU-Africa', 'Nairobi', ['Main Campus (Kasarani)']],
            ['Mount Kenya University', 'MKU', 'Kiambu', ['Thika Main Campus', 'Nairobi Campus', 'Mombasa Campus', 'Nakuru Campus', 'Eldoret Campus', 'Kisumu Campus']],
            ['Kenyatta University of Business and Technology', 'KUBT', 'Nairobi', ['Main']],
            ['Zetech University', 'Zetech', 'Kiambu', ['Ruiru Campus', 'Nairobi Campus']],
            ['Africa Nazarene University', 'ANU', 'Kajiado', ['Main Campus (Ongata Rongai)', 'Nairobi CBD']],
            ['KCA University', 'KCA', 'Nairobi', ['Main Campus (Ruaraka)']],
            ['Riara University', 'Riara', 'Nairobi', ['Main Campus (Mbagathi)']],
            ['Daystar University', 'Daystar', 'Machakos', ['Athi River Campus', 'Nairobi Campus']],
            ['Catholic University of Eastern Africa', 'CUEA', 'Nairobi', ['Main Campus (Langata)']],
            ['Technical University of Kenya', 'TUK', 'Nairobi', ['Main Campus']],
            ['Multimedia University of Kenya', 'MMU', 'Nairobi', ['Main Campus (Ongata Rongai)']],
            ['Maseno University', 'Maseno', 'Kisumu', ['Main Campus']],
            ['Masinde Muliro University of Science and Technology', 'MMUST', 'Kakamega', ['Main Campus']],
            ['Egerton University', 'Egerton', 'Nakuru', ['Main Campus (Njoro)', 'Nakuru Town Campus']],
            ['Moi University', 'Moi', 'Uasin Gishu', ['Main Campus (Kesses)', 'Eldoret Town Campus', 'Nairobi Campus']],
            ['University of Eldoret', 'UoE', 'Uasin Gishu', ['Main Campus']],
            ['Kabarak University', 'Kabarak', 'Nakuru', ['Main Campus']],
            ['Chuka University', 'Chuka', 'Tharaka-Nithi', ['Main Campus']],
            ['Meru University of Science and Technology', 'MUST', 'Meru', ['Main Campus']],
            ['Embu University', 'Embu', 'Embu', ['Main Campus']],
            ['Kirinyaga University', 'KyU', 'Kirinyaga', ['Main Campus']],
            ['Dedan Kimathi University of Technology', 'DeKUT', 'Nyeri', ['Main Campus']],
            ['Karatina University', 'KarU', 'Nyeri', ['Main Campus']],
            ['Laikipia University', 'Laikipia', 'Laikipia', ['Main Campus (Nyahururu)']],
            ['Pwani University', 'Pwani', 'Kilifi', ['Main Campus (Kilifi)']],
            ['Technical University of Mombasa', 'TUM', 'Mombasa', ['Main Campus']],
            ['Jaramogi Oginga Odinga University of Science and Technology', 'JOOUST', 'Siaya', ['Main Campus (Bondo)']],
            ['Maseno University Kisumu Campus', 'Maseno KSM', 'Kisumu', ['Kisumu']],
            ['Kisii University', 'Kisii', 'Kisii', ['Main Campus']],
            ['Rongo University', 'Rongo', 'Migori', ['Main Campus']],
            ['University of Kabianga', 'Kabianga', 'Kericho', ['Main Campus']],
            ['Maasai Mara University', 'MMarau', 'Narok', ['Main Campus']],
            ['South Eastern Kenya University', 'SEKU', 'Kitui', ['Main Campus']],
            ['Machakos University', 'Machakos', 'Machakos', ['Main Campus']],
            ['Co-operative University of Kenya', 'CUK', 'Nairobi', ['Main Campus (Karen)']],
            ['Kibabii University', 'Kibabii', 'Bungoma', ['Main Campus']],
            ['Alupe University', 'Alupe', 'Busia', ['Main Campus']],
            ['Tom Mboya University', 'Tom Mboya', 'Homa Bay', ['Main Campus']],
            ['Turkana University College', 'Turkana', 'Turkana', ['Main Campus']],
            ['Garissa University', 'Garissa', 'Garissa', ['Main Campus']],
            ['Taita Taveta University', 'TTU', 'Taita-Taveta', ['Main Campus (Voi)']],
            ['Murang\'a University of Technology', 'MUT', 'Murang\'a', ['Main Campus']],
        ];
        foreach ($universities as [$name, $short, $county, $campuses]) {
            $uni = University::firstOrCreate(
                ['name' => $name],
                ['short_name' => $short, 'county_id' => $cid($county)]
            );
            foreach ($campuses as $campus) {
                Campus::firstOrCreate(['university_id' => $uni->id, 'name' => $campus]);
            }
        }

        $courses = [
            'BSc Computer Science', 'BSc Information Technology', 'BCom Finance', 'BCom Accounting',
            'BA Business Management', 'BSc Civil Engineering', 'BSc Electrical Engineering',
            'BSc Mechanical Engineering', 'BEd Arts', 'BEd Science', 'LLB Law', 'MBChB Medicine',
            'BSc Nursing', 'BPharm Pharmacy', 'BA Journalism', 'BA Economics', 'BSc Statistics',
            'BSc Mathematics', 'BA Psychology', 'BSc Agriculture', 'BSc Actuarial Science',
            'BA Political Science', 'BSc Public Health', 'Diploma in ICT', 'Diploma in Business',
            'BSc Software Engineering', 'BA Sociology', 'BSc Biochemistry', 'BSc Biotechnology',
            'BSc Quantity Surveying', 'BA Communication Studies', 'BSc Environmental Science',
        ];
        foreach ($courses as $c) {
            Course::firstOrCreate(['name' => $c]);
        }
    }
}
