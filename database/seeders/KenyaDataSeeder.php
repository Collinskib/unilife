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
            // Public universities
            ['University of Nairobi', 'UoN', 'Nairobi', ['Main Campus (Harry Thuku Rd)', 'Chiromo', 'Lower Kabete', 'Upper Kabete', 'Kikuyu', 'Parklands', 'Kenya Science', 'Kenyatta National Hospital (KNH)', 'Kisumu', 'Mombasa']],
            ['Kenyatta University', 'KU', 'Nairobi', ['Main Campus (Kahawa)', 'Parklands', 'City Campus (CBD)', 'Ruiru', 'Kitui', 'Mombasa', 'Nakuru']],
            ['Jomo Kenyatta University of Agriculture and Technology', 'JKUAT', 'Kiambu', ['Main Campus (Juja)', 'Karen', 'Nairobi CBD', 'Mombasa']],
            ['Moi University', 'Moi', 'Uasin Gishu', ['Main Campus (Kesses)', 'Nairobi Campus', 'Mombasa Campus', 'Kericho Campus', 'Odera Akang\'o (Yala)']],
            ['Egerton University', 'Egerton', 'Nakuru', ['Main Campus (Njoro)', 'Nakuru Town Campus College']],
            ['Maseno University', 'Maseno', 'Kisumu', ['Main Campus', 'Kisumu City Campus']],
            ['Masinde Muliro University of Science and Technology', 'MMUST', 'Kakamega', ['Main Campus', 'Webuye Campus']],
            ['Technical University of Kenya', 'TUK', 'Nairobi', ['Main Campus']],
            ['Technical University of Mombasa', 'TUM', 'Mombasa', ['Main Campus']],
            ['Dedan Kimathi University of Technology', 'DeKUT', 'Nyeri', ['Main Campus']],
            ['Chuka University', 'Chuka', 'Tharaka-Nithi', ['Main Campus', 'Igembe Campus']],
            ['Kisii University', 'Kisii', 'Kisii', ['Main Campus', 'Eldoret Campus', 'Nairobi Campus', 'Kapenguria Campus', 'Kericho Campus']],
            ['Laikipia University', 'Laikipia', 'Laikipia', ['Main Campus (Nyahururu)', 'Nyahururu Town', 'Naivasha', 'Nakuru', 'Maralal']],
            ['South Eastern Kenya University', 'SEKU', 'Kitui', ['Main Campus (Kwa Vonza)', 'Kitui Town', 'Wote', 'Mtito Andei']],
            ['Meru University of Science and Technology', 'MUST', 'Meru', ['Main Campus (Nchiru)', 'Meru Town Campus']],
            ['Multimedia University of Kenya', 'MMU', 'Nairobi', ['Main Campus (Mbagathi)']],
            ['University of Kabianga', 'Kabianga', 'Kericho', ['Main Campus', 'Kapkatet', 'Kericho Town']],
            ['Karatina University', 'KarU', 'Nyeri', ['Main Campus (Kagochi)', 'Karatina Town', 'Itiati', 'Nanyuki', 'Riverbank']],
            ['Pwani University', 'Pwani', 'Kilifi', ['Main Campus (Kilifi)', 'Mombasa Campus']],
            ['Co-operative University of Kenya', 'CUK', 'Nairobi', ['Main Campus (Karen)', 'Nairobi Town (Ufundi Plaza)', 'Meru Campus', 'Mombasa Campus']],
            ['Jaramogi Oginga Odinga University of Science and Technology', 'JOOUST', 'Siaya', ['Main Campus (Bondo)']],
            ['Kirinyaga University', 'KyU', 'Kirinyaga', ['Main Campus']],
            ['Machakos University', 'Machakos', 'Machakos', ['Main Campus']],
            ['Murang\'a University of Technology', 'MUT', 'Murang\'a', ['Main Campus']],
            ['Maasai Mara University', 'MMarau', 'Narok', ['Main Campus']],
            ['University of Eldoret', 'UoE', 'Uasin Gishu', ['Main Campus']],
            ['University of Embu', 'UoEm', 'Embu', ['Main Campus']],
            ['Kibabii University', 'Kibabii', 'Bungoma', ['Main Campus']],
            ['Rongo University', 'Rongo', 'Migori', ['Main Campus']],
            ['Taita Taveta University', 'TTU', 'Taita-Taveta', ['Main Campus (Voi)']],
            ['Garissa University', 'Garissa', 'Garissa', ['Main Campus']],
            ['Alupe University', 'Alupe', 'Busia', ['Main Campus']],
            ['Bomet University', 'Bomet', 'Bomet', ['Main Campus']],
            ['Kaimosi Friends University', 'KAFU', 'Vihiga', ['Main Campus (Kaimosi)']],
            ['Tharaka University', 'Tharaka', 'Tharaka-Nithi', ['Main Campus (Marimanti)']],
            // Public constituent colleges
            ['Kabarnet University College', 'Kabarnet UC', 'Baringo', ['Main Campus']],
            ['Kerio Valley University College', 'KVUC', 'Elgeyo-Marakwet', ['Main Campus']],
            ['Koitaleel Samoei University College', 'KSUC', 'Nandi', ['Main Campus']],
            ['Makueni University College', 'Makueni UC', 'Makueni', ['Main Campus']],
            ['Mama Ngina University College', 'MNUC', 'Kiambu', ['Main Campus']],
            ['Nyandarua University College', 'Nyandarua UC', 'Nyandarua', ['Main Campus']],
            ['Tom Mboya University', 'Tom Mboya', 'Homa Bay', ['Main Campus']],
            ['Turkana University College', 'Turkana', 'Turkana', ['Main Campus (Lodwar)']],
            // Specialized public degree-awarding institutions
            ['Open University of Kenya', 'OUK', 'Machakos', ['Virtual Campus (Konza Technopolis)']],
            ['National Defence University-Kenya', 'NDU-K', 'Nakuru', ['Main Campus (Lanet)']],
            ['National Intelligence and Research University', 'NIRU', 'Nairobi', ['Main Campus']],
            // Private universities
            ['Mount Kenya University', 'MKU', 'Kiambu', ['Thika Main Campus', 'Nairobi Campus', 'Mombasa Campus', 'Nakuru Campus', 'Eldoret Campus', 'Kisumu Campus', 'Meru Campus', 'Kakamega Campus', 'Malindi Campus', 'Parklands Campus', 'Parklands Law Campus']],
            ['Strathmore University', 'Strathmore', 'Nairobi', ['Main Campus (Madaraka)']],
            ['United States International University-Africa', 'USIU-Africa', 'Nairobi', ['Main Campus (Kasarani)']],
            ['Catholic University of Eastern Africa', 'CUEA', 'Nairobi', ['Main Campus (Lang\'ata)', 'Gaba Campus (Eldoret)']],
            ['Daystar University', 'Daystar', 'Machakos', ['Athi River Campus', 'Valley Road Campus (Nairobi)']],
            ['Kabarak University', 'Kabarak', 'Nakuru', ['Main Campus', 'Nairobi City Campus']],
            ['KCA University', 'KCA', 'Nairobi', ['Main Campus (Ruaraka)', 'Nairobi CBD', 'Kitengela Campus', 'Kisumu Campus']],
            ['Kenya Methodist University', 'KeMU', 'Meru', ['Main Campus (Meru)', 'Nairobi Campus', 'Mombasa Campus']],
            ['Zetech University', 'Zetech', 'Kiambu', ['Ruiru Campus', 'Nairobi CBD (Mang\'u)', 'Mang\'u Campus']],
            ['St. Paul\'s University', 'SPU', 'Kiambu', ['Main Campus (Limuru)', 'Nairobi Campus', 'Nakuru Campus', 'Machakos Campus']],
            ['Africa Nazarene University', 'ANU', 'Kajiado', ['Main Campus (Ongata Rongai)', 'Nairobi CBD']],
            ['Kenya Highlands University', 'KHU', 'Kericho', ['Main Campus']],
            ['Great Lakes University of Kisumu', 'GLUK', 'Kisumu', ['Main Campus', 'Nairobi Campus']],
            ['Gretsa University', 'Gretsa', 'Kiambu', ['Main Campus (Thika)']],
            ['Kiriri Women\'s University of Science and Technology', 'KWUST', 'Nairobi', ['Main Campus (Kasarani)']],
            ['Lukenya University', 'Lukenya', 'Makueni', ['Main Campus (Mtito Andei)']],
            ['Amref International University', 'AMIU', 'Nairobi', ['Main Campus (Lang\'ata)']],
            ['Riara University', 'Riara', 'Nairobi', ['Main Campus (Mbagathi)']],
            ['University of Eastern Africa, Baraton', 'UEAB', 'Nandi', ['Main Campus (Baraton)', 'Eldoret Campus']],
            ['Adventist University of Africa', 'AUA', 'Kajiado', ['Main Campus (Ongata Rongai)']],
            ['Pan Africa Christian University', 'PACU', 'Nairobi', ['Main Campus (Roysambu)', 'Valley Road Campus']],
            ['Scott Christian University', 'Scott', 'Machakos', ['Main Campus']],
            ['Management University of Africa', 'MUA', 'Nairobi', ['Main Campus (South C)']],
            ['Umma University', 'Umma', 'Kajiado', ['Main Campus', 'Garissa Campus']],
            ['Aga Khan University', 'AKU', 'Nairobi', ['Main Campus (Parklands)']],
            ['International Leadership University', 'ILU', 'Nairobi', ['Main Campus (Kilimani)']],
            ['Presbyterian University of East Africa', 'PUEA', 'Kiambu', ['Main Campus (Kikuyu)', 'Nairobi CBD']],
            ['Tangaza University', 'Tangaza', 'Nairobi', ['Main Campus (Lang\'ata)']],
            ['Uzima University', 'Uzima', 'Kisumu', ['Main Campus']],
            ['Pioneer International University', 'PIU', 'Nairobi', ['Main Campus (Murang\'a Rd)']],
            ['Islamic University of Kenya', 'IUK', 'Kajiado', ['Main Campus (Kisaju)']],
            ['The East African University', 'TEAU', 'Kajiado', ['Main Campus (Kitengela)']],
            ['RAF International University', 'RAF', 'Kajiado', ['Main Campus']],
            // Private constituent colleges
            ['Hekima University College', 'Hekima', 'Nairobi', ['Main Campus']],
            ['Marist International University College', 'Marist', 'Nairobi', ['Main Campus (Lang\'ata)']],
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
