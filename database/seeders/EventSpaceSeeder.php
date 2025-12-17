<?php

namespace Database\Seeders;

use App\Models\EventSpace;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class EventSpaceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $eventSpaces = [
            [
                'name' => 'CASSIA',
                'slug' => 'cassia',
                'capacity' => 300,
                'size_sqft' => 5000,
                'description' => 'A spacious event space perfect for large conferences, seminars, and corporate events.',
                'full_description' => 'CASSIA is our premier event space, offering 5,000 square feet of versatile space that can accommodate up to 300 guests. With professional lighting, built-in stage, and multiple screens, it\'s ideal for conferences, seminars, corporate events, weddings, and large gatherings.',
                'amenities' => [
                    'Professional lighting system',
                    'Built-in stage',
                    'Multiple projection screens',
                    'High-speed WiFi',
                    'State-of-the-art sound system',
                    'Climate control',
                    'Catering facilities',
                    'Dedicated technical support',
                ],
                'ideal_for' => [
                    'Large conferences',
                    'Corporate events',
                    'Seminars and workshops',
                    'Wedding receptions',
                    'Product launches',
                    'Gala dinners',
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Mini CASSIA',
                'slug' => 'mini-cassia',
                'capacity' => 100,
                'size_sqft' => 800,
                'description' => 'An intimate event space designed for smaller meetings, workshops, and private events.',
                'full_description' => 'Mini CASSIA is our boutique event space, offering 800 square feet of flexible space perfect for up to 100 guests. Equipped with video conferencing capabilities and interactive whiteboard, it\'s designed for productive meetings, workshops, and intimate celebrations.',
                'amenities' => [
                    'Video conferencing equipment',
                    'Interactive whiteboard',
                    'High-speed WiFi',
                    'Projector and screen',
                    'Premium sound system',
                    'Climate control',
                    'Refreshment area',
                    'Flexible seating arrangements',
                ],
                'ideal_for' => [
                    'Business meetings',
                    'Small workshops',
                    'Training sessions',
                    'Birthday parties',
                    'Private dinners',
                    'Team building events',
                ],
                'is_active' => true,
            ],
        ];

        foreach ($eventSpaces as $space) {
            EventSpace::create($space);
        }
    }
}
