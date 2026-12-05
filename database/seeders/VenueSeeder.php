<?php

namespace Database\Seeders;

use App\Models\University;
use App\Models\Venue;
use Illuminate\Database\Seeder;

class VenueSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $uniId = fn (string $shortName) => University::where('short_name', $shortName)->value('id');

        $venues = [
            // On-campus spots
            ['University of Nairobi — Main Campus', 'Chiromo, Nairobi', 'The main UoN campus — hostels, the great hall and open grounds that host most campus events.', 'UoN', 'uon.jpg', false],
            ['Kenyatta University — Kahawa Campus', 'Kahawa, Nairobi', 'KU\'s biggest campus — huge halls, sports fields and a buzzing student town next door.', 'KU', 'ku.jpg', false],
            ['JKUAT — Juja Main Campus', 'Juja, Kiambu', 'Jomo Kenyatta University\'s main campus — modern halls, the Innovation Hub and open fields.', 'JKUAT', 'jkuat.jpg', false],
            ['Strathmore University — Madaraka Campus', 'Madaraka, Nairobi', 'Strathmore\'s Madaraka Road campus — sleek lecture theatres and a lively student centre.', 'Strathmore', 'strathmore.jpg', false],
            ['Catholic University of Eastern Africa', 'Langata, Nairobi', 'CUEA\'s leafy Langata campus — chapel, gardens and quiet study spots.', 'CUEA', 'cuea.jpg', false],
            ['Technical University of Kenya', 'Nairobi CBD', 'TUK\'s city campus — industrial-design labs and a busy student population.', 'TUK', 'tuk.jpg', false],
            ['Moi University — Kesses Campus', 'Kesses, Uasin Gishu', 'Moi\'s main campus — vast grounds and one of the biggest student populations in the country.', 'Moi', 'moi.jpg', false],
            ['Multimedia University — Ongata Rongai', 'Ongata Rongai, Kajiado', 'MMU\'s Ongata Rongai campus — media labs, screening rooms and creative spaces.', 'MMU', 'mmu.jpg', false],

            // Off-campus spots
            ['Carnivore Grounds', 'Langata, Nairobi', 'Kenya\'s famous eat-all-you-can wildlife restaurant — giraffes, zebras and more roam the dining area.', null, 'carnivore.jpg', true],
            ['Two Rivers Mall', 'Limuru Road, Nairobi', 'East Africa\'s largest mall — dining, movies, bowling and a huge outdoor events space.', null, 'two-rivers.jpg', true],
            ['KICC Gardens', 'Harambee Avenue, Nairobi', 'Kenya\'s iconic convention centre — concerts, expos and public events in the heart of the city.', null, 'kicc.jpg', true],
            ['Westlands', 'Westlands, Nairobi', 'The city\'s nightlife and restaurant strip — rooftop bars, clubs and late-night eats.', null, 'westlands.png', false],
            ['Uhuru Park', 'City Centre, Nairobi', 'The people\'s park — free concerts, picnics and weekend gatherings in the CBD.', null, 'uhuru-park.jpg', false],
            ['Nairobi National Museum', 'Museum Hill, Nairobi', 'Culture, history and science exhibitions — great for low-budget educational outings.', null, 'museum.jpg', false],
            ['Giraffe Centre', 'Langata, Nairobi', 'Feed and learn about Rothschild giraffes up close — a classic student trip.', null, 'giraffe-centre.jpg', false],
            ['Nairobi National Park', 'Kikuyu, Nairobi', 'Wildlife safari minutes from the city — game drives, picnics and camping.', null, 'nairobi-national-park.jpg', false],
        ];

        foreach ($venues as [$name, $location, $description, $shortName, $image, $featured]) {
            Venue::updateOrCreate(
                ['name' => $name],
                [
                    'location' => $location,
                    'description' => $description,
                    'university_id' => $shortName ? $uniId($shortName) : null,
                    'image' => 'images/venues/'.$image,
                    'is_featured' => $featured,
                    'is_active' => true,
                ]
            );
        }
    }
}
